-- Milestone 1: Rank bands table
CREATE TABLE IF NOT EXISTS rank_bands (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    game_id INT UNSIGNED NOT NULL,
    tier INT UNSIGNED NOT NULL,
    rank_min VARCHAR(32) NOT NULL,
    rank_max VARCHAR(32) NOT NULL,
    label VARCHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    INDEX idx_game_tier (game_id, tier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;