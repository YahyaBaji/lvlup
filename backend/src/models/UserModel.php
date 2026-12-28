<?php
// backend/src/models/UserModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, email, role, status, age_pool, interface_language, email_verified, onboarding_completed, birth_date, discord_username, discord_reveal_enabled, created_at FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO users (email, password_hash, birth_date, age_pool, role, status, interface_language, email_verified, email_verification_token, email_verification_expires, password_reset_token, password_reset_expires, created_at, updated_at)
            VALUES (:email, :password_hash, :birth_date, :age_pool, :role, :status, :interface_language, 0, :verification_token, :verification_expires, NULL, NULL, NOW(), NOW())
        ");
        $stmt->execute([
            ':email' => $data['email'],
            ':password_hash' => $data['password_hash'],
            ':birth_date' => $data['birth_date'],
            ':age_pool' => $data['age_pool'],
            ':role' => $data['role'] ?? 'player',
            ':status' => 'active',
            ':interface_language' => $data['interface_language'] ?? 'en',
            ':verification_token' => $data['verification_token'],
            ':verification_expires' => $data['verification_expires'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [':id' => $id];

        // status/role must never be changed via generic profile updates (moderation actions only)
        $allowed = ['email', 'interface_language', 'discord_username', 'discord_reveal_enabled', 'onboarding_completed'];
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
        $stmt = $this->db->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id');
        return $stmt->execute($params);
    }

    public function verifyEmail(string $token): bool
    {
        $stmt = $this->db->prepare("
            UPDATE users
            SET email_verified = 1, email_verification_token = NULL, email_verification_expires = NULL, updated_at = NOW()
            WHERE email_verification_token = :token AND email_verification_expires > NOW()
        ");
        $result = $stmt->execute([':token' => $token]);
        return $result && $stmt->rowCount() > 0;
    }

    public function setVerificationToken(int $userId, string $token, string $expires): bool
    {
        $stmt = $this->db->prepare("
            UPDATE users SET email_verification_token = :token, email_verification_expires = :expires, updated_at = NOW() WHERE id = :id
        ");
        return $stmt->execute([':token' => $token, ':expires' => $expires, ':id' => $userId]);
    }

    public function setPasswordResetToken(int $userId, string $token, string $expires): bool
    {
        $stmt = $this->db->prepare("
            UPDATE users SET password_reset_token = :token, password_reset_expires = :expires WHERE id = :id
        ");
        return $stmt->execute([':token' => $token, ':expires' => $expires, ':id' => $userId]);
    }

    public function findByResetToken(string $token): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM users
            WHERE password_reset_token = :token AND password_reset_expires > NOW()
        ");
        $stmt->execute([':token' => $token]);
        return $stmt->fetch() ?: null;
    }

    public function resetPassword(int $userId, string $passwordHash): bool
    {
        $stmt = $this->db->prepare("
            UPDATE users SET password_hash = :hash, password_reset_token = NULL, password_reset_expires = NULL, updated_at = NOW() WHERE id = :id
        ");
        return $stmt->execute([':hash' => $passwordHash, ':id' => $userId]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function findByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("
            SELECT u.id, p.username, u.email, u.role, u.status, u.age_pool, u.interface_language, p.avatar_type, u.created_at
            FROM users u
            LEFT JOIN profiles p ON p.user_id = u.id
            WHERE u.id IN ($placeholders)
        ");
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    public function countByAgePool(string $agePool): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE age_pool = :age_pool');
        $stmt->execute([':age_pool' => $agePool]);
        return (int) $stmt->fetchColumn();
    }

    public function suspend(int $id, string $reason, int $moderatorId): bool
    {
        $this->db->beginTransaction();
        try {
            $exists = $this->db->prepare('SELECT id FROM users WHERE id = :id');
            $exists->execute([':id' => $id]);
            if (!$exists->fetch()) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare("UPDATE users SET status = 'suspended', updated_at = NOW() WHERE id = :id");
            $stmt->execute([':id' => $id]);

            $stmt = $this->db->prepare("UPDATE sessions SET revoked_at = NOW() WHERE user_id = :id AND revoked_at IS NULL");
            $stmt->execute([':id' => $id]);

            $stmt = $this->db->prepare("UPDATE reports SET status = 'actioned' WHERE reported_id = :id AND status = 'pending'");
            $stmt->execute([':id' => $id]);

            $stmt = $this->db->prepare("
                INSERT INTO moderation_actions (moderator_id, target_user_id, action, reason, created_at)
                VALUES (:moderator_id, :target_user_id, 'suspend', :reason, NOW())
            ");
            $stmt->execute([
                ':moderator_id' => $moderatorId,
                ':target_user_id' => $id,
                ':reason' => $reason,
            ]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function ban(int $id, string $reason, int $moderatorId): bool
    {
        $this->db->beginTransaction();
        try {
            $exists = $this->db->prepare('SELECT id FROM users WHERE id = :id');
            $exists->execute([':id' => $id]);
            if (!$exists->fetch()) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare("UPDATE users SET status = 'banned', updated_at = NOW() WHERE id = :id");
            $stmt->execute([':id' => $id]);

            $stmt = $this->db->prepare("UPDATE sessions SET revoked_at = NOW() WHERE user_id = :id AND revoked_at IS NULL");
            $stmt->execute([':id' => $id]);

            $stmt = $this->db->prepare("UPDATE reports SET status = 'actioned' WHERE reported_id = :id AND status = 'pending'");
            $stmt->execute([':id' => $id]);

            $stmt = $this->db->prepare("
                INSERT INTO moderation_actions (moderator_id, target_user_id, action, reason, created_at)
                VALUES (:moderator_id, :target_user_id, 'ban', :reason, NOW())
            ");
            $stmt->execute([
                ':moderator_id' => $moderatorId,
                ':target_user_id' => $id,
                ':reason' => $reason,
            ]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }
}