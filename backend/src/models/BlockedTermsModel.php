<?php
// backend/src/models/BlockedTermsModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class BlockedTermsModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function listAll(?string $languageCode = null): array
    {
        if ($languageCode) {
            $stmt = $this->db->prepare("SELECT * FROM blocked_terms WHERE language_code = :lang OR language_code = '*' ORDER BY term");
            $stmt->execute([':lang' => $languageCode]);
        } else {
            $stmt = $this->db->prepare('SELECT * FROM blocked_terms ORDER BY language_code, term');
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }

    public function add(string $term, string $languageCode): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO blocked_terms (term, language_code, created_at)
            VALUES (:term, :language_code, NOW())
        ");
        return $stmt->execute([':term' => $term, ':language_code' => $languageCode]);
    }

    public function exists(string $term, string $languageCode): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM blocked_terms WHERE term = :term AND language_code = :language_code LIMIT 1');
        $stmt->execute([':term' => $term, ':language_code' => $languageCode]);
        return (bool) $stmt->fetch();
    }

    public function remove(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM blocked_terms WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function checkText(string $text, ?string $languageCode = null): array
    {
        // Returns ['blocked' => bool, 'matched_term' => string|null]
        $terms = $this->listAll($languageCode);
        $textLower = mb_strtolower($text);

        foreach ($terms as $termRow) {
            $term = trim((string) $termRow['term']);
            if ($term === '') {
                continue;
            }
            // Word-boundary match so terms like "line" don't block "online"/"deadline"
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($term, '/') . '(?![\p{L}\p{N}])/iu';
            if (preg_match($pattern, $text) === 1) {
                return ['blocked' => true, 'matched_term' => $termRow['term']];
            }
        }

        return ['blocked' => false, 'matched_term' => null];
    }
}