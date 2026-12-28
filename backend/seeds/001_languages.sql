-- Milestone 1: Seed languages
-- Interface languages: en, fr, ar
-- Matching-only language: Darija (code 'dy' — not ISO standard but used internally)
INSERT IGNORE INTO languages (code, name, is_interface, is_matching) VALUES
('en', 'English', 1, 1),
('fr', 'French', 1, 1),
('ar', 'Arabic', 1, 1),
('dy', 'Darija', 0, 1);