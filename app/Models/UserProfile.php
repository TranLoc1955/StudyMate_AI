<?php
namespace App\Models;

use App\Core\Model;

class UserProfile extends Model
{
    protected string $table = 'user_profiles';

    public function findByUserId(int $userId): ?array
    {
        return $this->findBy('user_id', $userId);
    }
}
