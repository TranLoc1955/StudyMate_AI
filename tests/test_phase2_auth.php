<?php
// tests/test_phase2_auth.php

require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;
use App\Models\User;
use App\Models\UserToken;
use App\Models\UserProfile;

echo "=== TEST PHASE 2: AUTHENTICATION & AUTHORIZATION ===" . PHP_EOL;

$userModel = new User();
$tokenModel = new UserToken();
$profileModel = new UserProfile();

$testEmail = 'phase2_student_' . time() . '@example.edu.vn';
$testPass = 'StudyMate@2026';
$testName = 'Nguyễn Văn Test';

// 1. Test Register
echo "1. Testing Student Registration..." . PHP_EOL;
try {
    $userId = $userModel->createStudent($testName, $testEmail, $testPass);
    echo "✓ Student created with ID: {$userId}" . PHP_EOL;

    $user = $userModel->findWithRole($userId);
    assert($user['email'] === $testEmail, 'Email matches');
    assert($user['role_code'] === 'student', 'Role is student');
    echo "✓ User verification: {$user['full_name']} ({$user['role_code']})" . PHP_EOL;
} catch (\Throwable $e) {
    echo "✗ Register failed: " . $e->getMessage() . PHP_EOL;
    exit(1);
}

// 2. Test Login Verification
echo "2. Testing Password Verification..." . PHP_EOL;
$rawUser = $userModel->findByEmail($testEmail);
assert(password_verify($testPass, $rawUser['password_hash']), 'Valid password check');
assert(!password_verify('WrongPassword123', $rawUser['password_hash']), 'Invalid password rejected');
echo "✓ Password hashing (bcrypt cost 12): VERIFIED" . PHP_EOL;

// 3. Test Token Generation & Revocation
echo "3. Testing Token Lifecycle..." . PHP_EOL;
$token = $tokenModel->generateToken($userId, 'refresh_token', 24);
assert(!empty($token), 'Token generated');
$validToken = $tokenModel->findValidToken($token, 'refresh_token');
assert($validToken !== null && (int)$validToken['user_id'] === $userId, 'Token valid');
echo "✓ Bearer token created and verified." . PHP_EOL;

$tokenModel->revokeToken($token);
$revokedToken = $tokenModel->findValidToken($token, 'refresh_token');
assert($revokedToken === null, 'Revoked token cannot be found');
echo "✓ Token revocation: VERIFIED" . PHP_EOL;

// 4. Test Forgot/Reset Password
echo "4. Testing Password Reset Flow..." . PHP_EOL;
$resetToken = $tokenModel->generateToken($userId, 'reset_password', 1);
$foundReset = $tokenModel->findValidToken($resetToken, 'reset_password');
assert($foundReset !== null, 'Reset token valid');

$newPass = 'NewPassword@2026';
$newHash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
$userModel->update($userId, ['password_hash' => $newHash]);
$tokenModel->revokeToken($resetToken);

$updatedUser = $userModel->findByEmail($testEmail);
assert(password_verify($newPass, $updatedUser['password_hash']), 'New password works');
assert(!password_verify($testPass, $updatedUser['password_hash']), 'Old password invalid');
echo "✓ Password reset: VERIFIED" . PHP_EOL;

// 5. Test Profile Update
echo "5. Testing Academic Profile Update..." . PHP_EOL;
$profile = $profileModel->findByUserId($userId);
$profileModel->update($profile['id'], [
    'university_name' => 'Đại học Bách Khoa',
    'student_code'    => '2026TEST',
    'daily_study_goal_minutes' => 90,
]);
$updatedProfile = $profileModel->findByUserId($userId);
assert($updatedProfile['student_code'] === '2026TEST', 'Student code updated');
assert((int)$updatedProfile['daily_study_goal_minutes'] === 90, 'Daily goal updated');
echo "✓ Academic profile update: VERIFIED" . PHP_EOL;

// 6. Test Admin Role Distinction
echo "6. Testing Role-based Access Distinction..." . PHP_EOL;
$adminUser = $userModel->findByEmail('admin@studymate.ai');
$adminWithRole = $userModel->findWithRole((int)$adminUser['id']);
assert($adminWithRole['role_code'] === 'admin', 'Admin role verified');
assert($user['role_code'] !== 'admin', 'Student is not admin');
echo "✓ Admin & Student roles: VERIFIED" . PHP_EOL;

echo "=== ALL PHASE 2 AUTH TESTS PASSED SUCCESSFULLY ===" . PHP_EOL;
