<?php
namespace App\Middlewares;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Database;

class AuthMiddleware
{
    public function handle(Request $request): void
    {
        $userId = Session::get('user_id');

        // If not in session, check Authorization Bearer Token
        if (!$userId) {
            $bearerToken = $request->getBearerToken();
            if ($bearerToken) {
                $tokenHash = hash('sha256', $bearerToken);
                $sqlToken = "SELECT user_id FROM user_tokens 
                             WHERE token_hash = :hash 
                               AND token_type = 'refresh_token' 
                               AND is_revoked = 0 
                               AND expires_at > NOW() 
                             LIMIT 1";
                $tokenRow = Database::queryOne($sqlToken, ['hash' => $tokenHash]);
                if ($tokenRow) {
                    $userId = $tokenRow['user_id'];
                }
            }
        }

        if (!$userId) {
            Response::unauthorized("Vui lòng đăng nhập để tiếp tục.");
            return;
        }

        // Fetch User and Role
        $sqlUser = "SELECT u.id, u.role_id, u.email, u.full_name, u.avatar_url, u.status,
                           r.code AS role_code, r.name AS role_name
                    FROM users u
                    JOIN roles r ON u.role_id = r.id
                    WHERE u.id = :id AND u.deleted_at IS NULL
                    LIMIT 1";
        $user = Database::queryOne($sqlUser, ['id' => $userId]);

        if (!$user || $user['status'] !== 'active') {
            Session::destroy();
            Response::unauthorized("Tài khoản không hợp lệ hoặc đã bị vô hiệu hóa.");
            return;
        }

        $request->setUser($user);
    }
}
