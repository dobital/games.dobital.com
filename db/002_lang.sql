-- Account language for emails that don't come from the player's own page view (newsletter)
ALTER TABLE users ADD COLUMN lang CHAR(2) CHARACTER SET ascii NOT NULL DEFAULT 'de' AFTER newsletter
