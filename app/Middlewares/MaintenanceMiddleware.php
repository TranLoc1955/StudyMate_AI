<?php
namespace App\Middlewares;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Database;
use App\Core\Settings;

class MaintenanceMiddleware
{
    public function handle(Request $request): void
    {
        if (Settings::get('site_maintenance_mode', '0') !== '1') {
            return;
        }

        $path = $request->getPath();
        $allowedPublicPaths = [
            '/',
            '/index.html',
            '/health',
            '/api/health',
            '/api/v1/health',
            '/api/ai/health',
            '/api/v1/auth/login',
            '/api/v1/auth/logout',
            '/api/v1/auth/me',
        ];
        if (in_array($path, $allowedPublicPaths, true)) {
            return;
        }

        // Allow Administrators to continue managing the platform during maintenance
        if ($this->isAdminRequest($request)) {
            return;
        }

        Response::error('Hệ thống đang tạm bảo trì để nâng cấp. Vui lòng quay lại sau!', 503);
    }

    private function isAdminRequest(Request $request): bool
    {
        $userId = Session::get('user_id');
        if (!$userId) {
            $bearer = $request->getBearerToken();
            if ($bearer) {
                $hash = hash('sha256', $bearer);
                $row = Database::queryOne(
                    "SELECT user_id FROM user_tokens
                     WHERE token_hash = :h AND token_type = 'refresh_token'
                       AND is_revoked = 0 AND expires_at > NOW()
                     LIMIT 1",
                    ['h' => $hash]
                );
                if ($row) {
                    $userId = (int)$row['user_id'];
                }
            }
        }

        if (!$userId) {
            return false;
        }

        $user = Database::queryOne(
            "SELECT r.code AS role_code
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE u.id = :id AND u.status = 'active' AND u.deleted_at IS NULL
             LIMIT 1",
            ['id' => (int)$userId]
        );

        return ($user['role_code'] ?? '') === 'admin';
    }
}
