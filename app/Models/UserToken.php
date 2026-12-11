<?php
namespace App\Models;

use App\Core\Model;
use App\Core\Database;

class UserToken extends Model
{
    protected string $table = 'user_tokens';

    public function generateToken(int $userId, string $type = 'refresh_token', int $lifetimeHours = 720): string
    {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$lifetimeHours} hours"));

        $this->create([
            'user_id'    => $userId,
            'token_type' => $type,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'is_revoked' => 0,
        ]);

        return $rawToken;
    }

    public function findValidToken(string $rawToken, string $type): ?array
    {
        $tokenHash = hash('sha256', $rawToken);
        $sql = "SELECT * FROM user_tokens 
                WHERE token_hash = :hash 
                  AND token_type = :type 
                  AND is_revoked = 0 
                  AND expires_at > NOW() 
                LIMIT 1";
        return Database::queryOne($sql, ['hash' => $tokenHash, 'type' => $type]);
    }

    public function revokeToken(string $rawToken): void
    {
        $tokenHash = hash('sha256', $rawToken);
        Database::execute(
            "UPDATE user_tokens SET is_revoked = 1 WHERE token_hash = :hash",
            ['hash' => $tokenHash]
        );
    }

    public function revokeAllForUser(int $userId, ?string $type = null): void
    {
        if ($type) {
            Database::execute(
                "UPDATE user_tokens SET is_revoked = 1 WHERE user_id = :uid AND token_type = :type",
                ['uid' => $userId, 'type' => $type]
            );
        } else {
            Database::execute(
                "UPDATE user_tokens SET is_revoked = 1 WHERE user_id = :uid",
                ['uid' => $userId]
            );
        }
    }
}
