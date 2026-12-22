-- Highest level each player has completed per game; it decides where a new game may start.
-- Filled when a level is reported, here once from the existing high scores.
CREATE TABLE IF NOT EXISTS progress (
  user_id INT UNSIGNED NOT NULL,
  game VARCHAR(40) NOT NULL,
  level_done SMALLINT NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, game),
  CONSTRAINT progress_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO progress (user_id, game, level_done, updated_at)
  SELECT user_id, game, MAX(IF(victory = 1, level, level - 1)), MAX(created_at) FROM scores
  WHERE user_id IS NOT NULL GROUP BY user_id, game HAVING MAX(IF(victory = 1, level, level - 1)) > 0;
-- first_level > 1: the game started later (save point or level choice) and counts in the separate list
ALTER TABLE scores ADD COLUMN first_level SMALLINT NOT NULL DEFAULT 1 AFTER continues;
UPDATE scores s JOIN runs r ON r.id = s.run_id SET s.first_level = r.first_level
