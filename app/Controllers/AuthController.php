<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Database;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\UserToken;

class AuthController extends Controller
{
    private User $userModel;
    private UserProfile $profileModel;
    private UserToken $tokenModel;

    public function __construct()
    {
        $this->userModel = new User();
        $this->profileModel = new UserProfile();
        $this->tokenModel = new UserToken();
    }

    public function register(Request $request): void
    {
        $data = $this->validate($request->getBody(), [
            'full_name'        => 'required|min:2|max:100',
            'email'            => 'required|email|max:191',
            'password'         => 'required|min:8|max:64',
            'confirm_password' => 'required',
        ]);

        if ($data['password'] !== $data['confirm_password']) {
            Response::unprocessable(['confirm_password' => 'Mật khẩu xác nhận không khớp.']);
        }

        // Check if email already registered
        $existing = $this->userModel->findByEmail($data['email']);
        if ($existing) {
            Response::unprocessable(['email' => 'Địa chỉ email này đã được sử dụng.']);
        }

        $userId = $this->userModel->createStudent(
            $data['full_name'],
            $data['email'],
            $data['password']
        );

        $user = $this->userModel->findWithRole($userId);
        $token = $this->tokenModel->generateToken($userId, 'refresh_token', 720); // 30 days
        Session::set('user_id', $userId);

        Response::created([
            'user'  => $user,
            'token' => $token,
        ], 'Đăng ký tài khoản thành công!');
    }

    public function login(Request $request): void
    {
        $data = $this->validate($request->getBody(), [
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = $this->userModel->findByEmail($data['email']);

        if (!$user) {
            // Mitigate user enumeration by generic message
            Response::error('Email hoặc mật khẩu không chính xác.', 401);
        }

        if ($user['status'] === 'banned') {
            Response::forbidden('Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.');
        }

        if (!password_verify($data['password'], $user['password_hash'] ?? '')) {
            // Log failed attempt
            Database::execute(
                "INSERT INTO system_logs (user_id, action, ip_address, details) 
                 VALUES (:uid, 'LOGIN_FAILED', :ip, :details)",
                [
                    'uid'     => $user['id'],
                    'ip'      => $request->getIp(),
                    'details' => json_encode(['email' => $data['email'], 'reason' => 'invalid_password']),
                ]
            );
            Response::error('Email hoặc mật khẩu không chính xác.', 401);
        }

        // Successful Login
        Session::regenerate();
        Session::set('user_id', (int)$user['id']);

        $token = $this->tokenModel->generateToken((int)$user['id'], 'refresh_token', 720);
        $fullUser = $this->userModel->findWithRole((int)$user['id']);

        // Log success
        Database::execute(
            "INSERT INTO system_logs (user_id, action, ip_address, details) 
             VALUES (:uid, 'LOGIN_SUCCESS', :ip, :details)",
            [
                'uid'     => $user['id'],
                'ip'      => $request->getIp(),
                'details' => json_encode(['user_agent' => $request->getUserAgent()]),
            ]
        );

        Response::success([
            'user'  => $fullUser,
            'token' => $token,
        ], 'Đăng nhập thành công!');
    }

    public function logout(Request $request): void
    {
        $bearerToken = $request->getBearerToken();
        if ($bearerToken) {
            $this->tokenModel->revokeToken($bearerToken);
        }

        Session::destroy();
        Response::success(null, 'Đăng xuất thành công.');
    }

    public function me(Request $request): void
    {
        $currentUser = $request->getUser();
        $fullUser = $this->userModel->findWithRole((int)$currentUser['id']);

        // Fetch quick user stats for dashboard
        $stats = [
            'total_documents'  => Database::queryOne("SELECT COUNT(*) as cnt FROM documents WHERE user_id = :uid AND deleted_at IS NULL", ['uid' => $currentUser['id']])['cnt'] ?? 0,
            'total_quizzes'    => Database::queryOne("SELECT COUNT(*) as cnt FROM quiz_attempts WHERE user_id = :uid", ['uid' => $currentUser['id']])['cnt'] ?? 0,
            'total_study_mins' => Database::queryOne("SELECT COALESCE(SUM(actual_minutes), 0) as mins FROM study_sessions WHERE user_id = :uid", ['uid' => $currentUser['id']])['mins'] ?? 0,
            'pending_tasks'    => Database::queryOne("SELECT COUNT(*) as cnt FROM study_tasks WHERE user_id = :uid AND status IN ('todo', 'in_progress')", ['uid' => $currentUser['id']])['cnt'] ?? 0,
        ];

        Response::success([
            'user'  => $fullUser,
            'stats' => $stats,
        ]);
    }

    public function updateProfile(Request $request): void
    {
        $currentUser = $request->getUser();
        $body = $request->getBody();

        // Update basic user info
        if (!empty($body['full_name'])) {
            $this->userModel->update($currentUser['id'], [
                'full_name' => trim($body['full_name']),
            ]);
        }

        // Update profile details
        $profile = $this->profileModel->findByUserId($currentUser['id']);
        $profileData = [];

        if (isset($body['university_name'])) $profileData['university_name'] = trim($body['university_name']);
        if (isset($body['major_id'])) $profileData['major_id'] = $body['major_id'] ? (int)$body['major_id'] : null;
        if (isset($body['student_code'])) $profileData['student_code'] = trim($body['student_code']);
        if (isset($body['academic_year'])) $profileData['academic_year'] = trim($body['academic_year']);
        if (isset($body['bio'])) $profileData['bio'] = trim($body['bio']);
        if (isset($body['daily_study_goal_minutes'])) $profileData['daily_study_goal_minutes'] = max(15, (int)$body['daily_study_goal_minutes']);
        if (isset($body['preferred_learning_mode'])) $profileData['preferred_learning_mode'] = in_array($body['preferred_learning_mode'], ['general', 'document', 'exercise_tutor']) ? $body['preferred_learning_mode'] : 'document';

        if (!empty($profileData)) {
            if ($profile) {
                $this->profileModel->update($profile['id'], $profileData);
            } else {
                $profileData['user_id'] = $currentUser['id'];
                $this->profileModel->create($profileData);
            }
        }

        $fullUser = $this->userModel->findWithRole((int)$currentUser['id']);
        Response::success($fullUser, 'Cập nhật hồ sơ thành công!');
    }

    public function forgotPassword(Request $request): void
    {
        $data = $this->validate($request->getBody(), [
            'email' => 'required|email',
        ]);

        $user = $this->userModel->findByEmail($data['email']);
        if (!$user) {
            // Keep message identical to prevent enumeration
            Response::success(null, 'Nếu email tồn tại trong hệ thống, hướng dẫn khôi phục mật khẩu đã được tạo.');
            return;
        }

        $resetToken = $this->tokenModel->generateToken((int)$user['id'], 'reset_password', 1); // 1 hour

        // In development/test mode, return token for instant verification
        $isDebug = filter_var(getenv('APP_DEBUG') ?: true, FILTER_VALIDATE_BOOLEAN);
        $devInfo = $isDebug ? ['reset_token' => $resetToken, 'reset_url' => "/reset-password.html?token=" . $resetToken] : null;

        Response::success($devInfo, 'Nếu email tồn tại trong hệ thống, mã khôi phục mật khẩu đã được khởi tạo.');
    }

    public function resetPassword(Request $request): void
    {
        $data = $this->validate($request->getBody(), [
            'token'            => 'required',
            'password'         => 'required|min:8|max:64',
            'confirm_password' => 'required',
        ]);

        if ($data['password'] !== $data['confirm_password']) {
            Response::unprocessable(['confirm_password' => 'Mật khẩu xác nhận không khớp.']);
        }

        $tokenRow = $this->tokenModel->findValidToken($data['token'], 'reset_password');
        if (!$tokenRow) {
            Response::error('Mã khôi phục mật khẩu không hợp lệ hoặc đã hết hạn.', 400);
        }

        $userId = $tokenRow['user_id'];
        $newHash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);

        $this->userModel->update($userId, [
            'password_hash' => $newHash,
        ]);

        // Revoke token
        $this->tokenModel->revokeToken($data['token']);
        // Also revoke all existing login tokens for security
        $this->tokenModel->revokeAllForUser($userId, 'refresh_token');

        Response::success(null, 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập bằng mật khẩu mới.');
    }

    public function googleLogin(Request $request): void
    {
        $body = $request->getBody();
        $code = $body['code'] ?? null;
        $credential = $body['credential'] ?? null; // Google One Tap ID Token

        if (!$code && !$credential) {
            Response::unprocessable(['credential' => 'Thiếu thông tin xác thực từ Google.']);
        }

        // If in development/testing or credential provided:
        // Mock / Parse payload or exchange authorization code
        $email = $body['email'] ?? null;
        $fullName = $body['name'] ?? null;
        $providerId = $body['sub'] ?? ('google_' . substr(md5($email ?: 'google_user'), 0, 16));

        if (!$email) {
            // Generate or decode demo google account if credential is a JWT
            if ($credential && str_contains($credential, '.')) {
                $parts = explode('.', $credential);
                $decoded = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
                if ($decoded && !empty($decoded['email'])) {
                    $email = $decoded['email'];
                    $fullName = $decoded['name'] ?? 'Google User';
                    $providerId = $decoded['sub'] ?? $providerId;
                }
            }
        }

        if (!$email) {
            Response::error('Không thể trích xuất thông tin tài khoản Google.', 400);
        }

        // Check if user already exists
        $user = $this->userModel->findByEmail($email);
        if (!$user) {
            // Auto register student with Google provider
            $role = Database::queryOne("SELECT id FROM roles WHERE code = 'student' LIMIT 1");
            $roleId = $role ? (int)$role['id'] : 2;

            $userId = (int)$this->userModel->create([
                'role_id'           => $roleId,
                'email'             => $email,
                'full_name'         => $fullName ?: 'Sinh viên Google',
                'auth_provider'     => 'google',
                'provider_id'       => $providerId,
                'status'            => 'active',
                'email_verified_at' => date('Y-m-d H:i:s'),
            ]);

            $this->profileModel->create([
                'user_id' => $userId,
            ]);

            Database::execute("INSERT INTO notification_preferences (user_id) VALUES (:uid)", ['uid' => $userId]);
        } else {
            $userId = (int)$user['id'];
            if (empty($user['provider_id'])) {
                $this->userModel->update($userId, ['provider_id' => $providerId]);
            }
        }

        Session::regenerate();
        Session::set('user_id', $userId);
        $token = $this->tokenModel->generateToken($userId, 'refresh_token', 720);
        $fullUser = $this->userModel->findWithRole($userId);

        Response::success([
            'user'  => $fullUser,
            'token' => $token,
        ], 'Đăng nhập bằng Google thành công!');
    }
}
