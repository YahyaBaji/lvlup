<?php
// backend/src/models/LanguageModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class LanguageModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function listAll(): array
    {
        $stmt = $this->db->prepare('SELECT code, name, is_interface, is_matching FROM languages ORDER BY name');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findByCode(string $code): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM languages WHERE code = :code');
        $stmt->execute([':code' => $code]);
        return $stmt->fetch() ?: null;
    }

    public function getUserLanguages(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT l.code, l.name, ul.is_primary
            FROM user_languages ul
            JOIN languages l ON l.code = ul.language_code
            WHERE ul.user_id = :user_id
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function setUserLanguages(int $userId, array $languageCodes): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM user_languages WHERE user_id = :user_id');
            $stmt->execute([':user_id' => $userId]);

            $stmt = $this->db->prepare("
                INSERT INTO user_languages (user_id, language_code, is_primary, created_at)
                VALUES (:user_id, :language_code, :is_primary, NOW())
            ");

            foreach ($languageCodes as $index => $code) {
                $stmt->execute([
                    ':user_id' => $userId,
                    ':language_code' => $code,
                    ':is_primary' => $index === 0 ? 1 : 0,
                ]);
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }
}