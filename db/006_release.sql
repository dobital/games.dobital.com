-- Who sees a game, and from when. Admins always see every game; test_at: from then also test players,
-- public_at: from then everyone (guests too). NULL: not planned. The row is created when the portal first
-- sees a game, with the stage from 'release' in games/<slug>/game.php; after that the admin area decides.
CREATE TABLE IF NOT EXISTS game_release (
  game VARCHAR(40) NOT NULL PRIMARY KEY,
  test_at DATETIME NULL,
  public_at DATETIME NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
