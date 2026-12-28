<?php
// backend/src/models/ProfileModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class ProfileModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, u.email, u.age_pool, u.interface_language, u.email_verified
            FROM profiles p
            JOIN users u ON u.id = p.user_id
            WHERE p.user_id = :user_id
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch() ?: null;
    }

    public function findPublicByUserId(int $userId): ?array
    {
        // Only return permitted public profile data
        $stmt = $this->db->prepare("
            SELECT p.user_id, p.username, p.avatar_type, u.age_pool, u.onboarding_completed,
                   u.interface_language
            FROM profiles p
            JOIN users u ON u.id = p.user_id
            WHERE p.user_id = :user_id AND u.status = 'active'
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $userId, array $data): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO profiles (user_id, username, avatar_type, onboarding_completed, created_at, updated_at)
            VALUES (:user_id, :username, :avatar_type, 0, NOW(), NOW())
        ");
        return $stmt->execute([
            ':user_id' => $userId,
            ':username' => $data['username'],
            ':avatar_type' => $data['avatar_type'],
        ]);
    }

    public function update(int $userId, array $data): bool
    {
        $fields = [];
        $params = [':user_id' => $userId];

        $allowed = ['username', 'avatar_type'];
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[':' . $field] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = 'updated_at = NOW()';
        $stmt = $this->db->prepare('UPDATE profiles SET ' . implode(', ', $fields) . ' WHERE user_id = :user_id');
        return $stmt->execute($params);
    }

    public function completeOnboarding(int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE profiles SET onboarding_completed = 1, updated_at = NOW() WHERE user_id = :user_id
        ");
        return $stmt->execute([':user_id' => $userId]);
    }
}