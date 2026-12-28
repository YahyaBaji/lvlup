<?php
// backend/src/models/QuizModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class QuizModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function getQuestions(string $languageCode = 'en'): array
    {
        $stmt = $this->db->prepare("
            SELECT q.id, q.question_text, q.order_index,
                   o.id AS option_id, o.option_text, o.score_value, o.order_index AS option_order
            FROM quiz_questions q
            JOIN quiz_options o ON o.question_id = q.id
            WHERE q.language_code = :q_lang AND o.language_code = :o_lang
            ORDER BY q.order_index, o.order_index
        ");
        $stmt->execute([':q_lang' => $languageCode, ':o_lang' => $languageCode]);
        $rows = $stmt->fetchAll();

        $questions = [];
        foreach ($rows as $row) {
            $qid = $row['id'];
            if (!isset($questions[$qid])) {
                $questions[$qid] = [
                    'id' => $qid,
                    'question_text' => $row['question_text'],
                    'order_index' => $row['order_index'],
                    'options' => [],
                ];
            }
            $questions[$qid]['options'][] = [
                'id' => $row['option_id'],
                'option_text' => $row['option_text'],
                'score_value' => (int) $row['score_value'],
                'order_index' => (int) $row['option_order'],
            ];
        }

        usort($questions, fn($a, $b) => $a['order_index'] <=> $b['order_index']);

        return array_values($questions);
    }

    public function saveAnswers(int $userId, array $answers): bool
    {
        // answers: [question_id => option_id]
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM quiz_answers WHERE user_id = :user_id');
            $stmt->execute([':user_id' => $userId]);

            $stmt = $this->db->prepare("
                INSERT INTO quiz_answers (user_id, question_id, option_id, created_at)
                VALUES (:user_id, :question_id, :option_id, NOW())
            ");

            // Validate that each option actually belongs to the given question
            $checkStmt = $this->db->prepare('SELECT COUNT(*) FROM quiz_options WHERE id = :option_id AND question_id = :question_id');

            foreach ($answers as $questionId => $optionId) {
                if (!is_numeric($questionId) || !is_numeric($optionId)) {
                    $this->db->rollBack();
                    return false;
                }
                $checkStmt->execute([':option_id' => (int) $optionId, ':question_id' => (int) $questionId]);
                if ((int) $checkStmt->fetchColumn() === 0) {
                    $this->db->rollBack();
                    return false;
                }
                $stmt->execute([
                    ':user_id' => $userId,
                    ':question_id' => (int) $questionId,
                    ':option_id' => (int) $optionId,
                ]);
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function getTemperamentScore(int $userId): ?int
    {
        // Internal only — never exposed in user-facing API
        $stmt = $this->db->prepare("
            SELECT SUM(o.score_value) AS total
            FROM quiz_answers qa
            JOIN quiz_options o ON o.id = qa.option_id
            WHERE qa.user_id = :user_id
        ");
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();
        if (!$row || $row['total'] === null) {
            return null;
        }
        return (int) $row['total'];
    }

    public function getTemperamentSimilarity(int $userId1, int $userId2): float
    {
        $score1 = $this->getTemperamentScore($userId1);
        $score2 = $this->getTemperamentScore($userId2);

        if ($score1 === null || $score2 === null) {
            return 50.0; // neutral default
        }

        // Six questions with scores 25-100 each: totals range 150-600, so normalize per ~5 points
        $diff = abs($score1 - $score2);
        return max(0.0, min(100.0, 100 - ($diff / 5)));
    }
}