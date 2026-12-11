<?php
namespace App\Middlewares;

use App\Core\Request;
use App\Core\Response;

class RoleMiddleware
{
    private string $requiredRole;

    public function __construct(string $requiredRole = 'admin')
    {
        $this->requiredRole = $requiredRole;
    }

    public function handle(Request $request): void
    {
        $user = $request->getUser();

        if (!$user) {
            Response::unauthorized("Yêu cầu đăng nhập.");
            return;
        }

        if (($user['role_code'] ?? '') !== $this->requiredRole) {
            Response::forbidden("Chỉ tài khoản [{$this->requiredRole}] mới có quyền truy cập khu vực này.");
            return;
        }
    }
}
