-- Milestone 1: Seed rank bands for competitive games
-- Placeholder values owner to confirm

INSERT IGNORE INTO rank_bands (game_id, tier, rank_min, rank_max, label) VALUES
((SELECT id FROM games WHERE slug = 'valorant'), 1, 'Iron', 'Bronze', 'Iron - Bronze'),
((SELECT id FROM games WHERE slug = 'valorant'), 2, 'Silver', 'Gold', 'Silver - Gold'),
((SELECT id FROM games WHERE slug = 'valorant'), 3, 'Platinum', 'Diamond', 'Platinum - Diamond'),
((SELECT id FROM games WHERE slug = 'valorant'), 4, 'Ascendant', 'Radiant', 'Ascendant - Radiant'),
((SELECT id FROM games WHERE slug = 'fortnite'), 1, 'Bronze', 'Silver', 'Bronze - Silver'),
((SELECT id FROM games WHERE slug = 'fortnite'), 2, 'Gold', 'Platinum', 'Gold - Platinum'),
((SELECT id FROM games WHERE slug = 'fortnite'), 3, 'Diamond', 'Elite', 'Diamond - Elite'),
((SELECT id FROM games WHERE slug = 'fortnite'), 4, 'Champion', 'Unreal', 'Champion - Unreal'),
((SELECT id FROM games WHERE slug = 'pubg'), 1, 'Bronze', 'Silver', 'Bronze - Silver'),
((SELECT id FROM games WHERE slug = 'pubg'), 2, 'Gold', 'Platinum', 'Gold - Platinum'),
((SELECT id FROM games WHERE slug = 'pubg'), 3, 'Diamond', 'Diamond', 'Diamond'),
((SELECT id FROM games WHERE slug = 'pubg'), 4, 'Ace', 'Ace', 'Ace');
