-- Roles: player (default), test-player (also sees games that are not published yet), admin (everything;
-- the admin area only with two-factor login). Addresses from admin_emails in the configuration count as admin.
ALTER TABLE users ADD COLUMN role ENUM('player','test-player','admin') NOT NULL DEFAULT 'player' AFTER status;
-- 1: played while the game was not published yet. Such results never appear in a public leaderboard.
ALTER TABLE scores ADD COLUMN test TINYINT NOT NULL DEFAULT 0
