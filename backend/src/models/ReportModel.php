<?php
// backend/src/models/ReportModel.php

declare(strict_types=1);

namespace App\Models;

use PDO;

class ReportModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = \getDatabase();
    }

    public function create(int $reporterId, int $reportedId, string $reason, ?string $description, int $chatMessageId = null): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO reports (reporter_id, reported_id, reason, description, chat_message_id, status, created_at)
            VALUES (:reporter_id, :reported_id, :reason, :description, :chat_message_id, 'pending', NOW())
        ");
        $stmt->execute([
            ':reporter_id' => $reporterId,
            ':reported_id' => $reportedId,
            ':reason' => $reason,
            ':description' => $description,
            ':chat_message_id' => $chatMessageId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function listPending(): array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, p_reporter.username AS reporter_username, p_reported.username AS reported_username
            FROM reports r
            JOIN users u_reporter ON u_reporter.id = r.reporter_id
            JOIN users u_reported ON u_reported.id = r.reported_id
            LEFT JOIN profiles p_reporter ON p_reporter.user_id = r.reporter_id
            LEFT JOIN profiles p_reported ON p_reported.user_id = r.reported_id
            WHERE r.status = 'pending'
            ORDER BY r.created_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countReportsByTargetInWindow(int $reportedId, int $days): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT reporter_id) FROM reports
            WHERE reported_id = :reported_id AND created_at > DATE_SUB(NOW(), INTERVAL :days DAY)
        ");
        $stmt->bindValue(':reported_id', $reportedId, PDO::PARAM_INT);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function getMessagesBetween(int $user1Id, int $user2Id, int $limit = 20): array
    {
        $stmt = $this->db->prepare("
            SELECT m.*, mt.user1_id, mt.user2_id
            FROM messages m
            JOIN matches mt ON mt.id = m.match_id
            WHERE (mt.user1_id = :u1a AND mt.user2_id = :u2a) OR (mt.user1_id = :u2b AND mt.user2_id = :u1b)
            ORDER BY m.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':u1a', $user1Id, PDO::PARAM_INT);
        $stmt->bindValue(':u2a', $user2Id, PDO::PARAM_INT);
        $stmt->bindValue(':u2b', $user2Id, PDO::PARAM_INT);
        $stmt->bindValue(':u1b', $user1Id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}