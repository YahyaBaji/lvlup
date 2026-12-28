-- Milestone 1: Seed blocked terms list
-- Language codes: '*' = all languages, 'en' = English, 'fr' = French, 'ar' = Arabic, 'dy' = Darija

-- Contact details patterns (cross-language)
INSERT IGNORE INTO blocked_terms (term, language_code) VALUES
('phone', '*'),
('email', '*'),
('whatsapp', '*'),
('discord', '*'),
('instagram', '*'),
('facebook', '*'),
('snapchat', '*'),
('telegram', '*'),
('skype', '*'),
('kik', '*'),
('wechat', '*'),
('line', '*'),
('viber', '*');

-- English blocked terms
INSERT IGNORE INTO blocked_terms (term, language_code) VALUES
('spam', 'en'),
('scam', 'en'),
('cheat', 'en'),
('hack', 'en'),
('toxic', 'en');

-- French blocked terms
INSERT IGNORE INTO blocked_terms (term, language_code) VALUES
('spam', 'fr'),
('arnaque', 'fr'),
('triche', 'fr'),
('pirate', 'fr'),
('toxique', 'fr');

-- Arabic blocked terms
INSERT IGNORE INTO blocked_terms (term, language_code) VALUES
('محتال', 'ar'),
('غشاش', 'ar'),
('سم', 'ar');

-- Darija blocked terms (Latin-script Darija with digits)
INSERT IGNORE INTO blocked_terms (term, language_code) VALUES
('7soul', 'dy'),
('b7al', 'dy'),
('khoya', 'dy');
