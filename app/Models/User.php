<?php
namespace App\Models;

use App\Core\Model;
use App\Core\Database;

class User extends Model
{
    protected string $table = 'users';

    public function findByEmail(string $email): ?array
    {
        return $this->findBy('email', $email);
    }

    public function findWithRole(int $id): ?array
    {
        $sql = "SELECT u.id, u.role_id, u.email, u.full_name, u.avatar_url, u.auth_provider, u.status, u.created_at,
                       r.code AS role_code, r.name AS role_name,
                       p.university_name, p.major_id, p.student_code, p.academic_year, p.bio, p.daily_study_goal_minutes, p.preferred_learning_mode,
                       m.name AS major_name, m.code AS major_code
                FROM users u
                JOIN roles r ON u.role_id = r.id
                LEFT JOIN user_profiles p ON u.id = p.user_id
                LEFT JOIN academic_majors m ON p.major_id = m.id
                WHERE u.id = :id AND u.deleted_at IS NULL
                LIMIT 1";
        return Database::queryOne($sql, ['id' => $id]);
    }

    public function createStudent(string $fullName, string $email, string $password): int
    {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        Database::beginTransaction();
        try {
            // Get student role id
            $role = Database::queryOne("SELECT id FROM roles WHERE code = 'student' LIMIT 1");
            $roleId = $role ? (int)$role['id'] : 2;

            $userId = (int)$this->create([
                'role_id'           => $roleId,
                'email'             => $email,
                'password_hash'     => $passwordHash,
                'full_name'         => $fullName,
                'auth_provider'     => 'local',
                'status'            => 'active', // default active for seamless student experience
                'email_verified_at' => date('Y-m-d H:i:s'),
            ]);

            // Create Profile
            $profileModel = new UserProfile();
            $profileModel->create([
                'user_id'                  => $userId,
                'daily_study_goal_minutes' => 60,
                'preferred_learning_mode'  => 'document',
            ]);

            // Create Notification Preferences
            Database::execute(
                "INSERT INTO notification_preferences (user_id, web_enabled, email_enabled, telegram_enabled) 
                 VALUES (:uid, 1, 1, 0)",
                ['uid' => $userId]
            );

            // Log registration in system_logs
            Database::execute(
                "INSERT INTO system_logs (user_id, action, ip_address, details) 
                 VALUES (:uid, 'REGISTER_SUCCESS', :ip, :details)",
                [
                    'uid'     => $userId,
                    'ip'      => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                    'details' => json_encode(['email' => $email, 'full_name' => $fullName]),
                ]
            );

            Database::commit();
            return $userId;
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}
