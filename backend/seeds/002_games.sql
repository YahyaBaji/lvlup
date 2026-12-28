-- Milestone 1: Seed the five launch games
INSERT IGNORE INTO games (name, slug, is_ranked) VALUES
('Valorant', 'valorant', 1),
('Fortnite', 'fortnite', 1),
('PUBG', 'pubg', 1),
('Minecraft', 'minecraft', 0),
('FiveM', 'fivem', 0);