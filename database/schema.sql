CREATE TABLE games (
    id VARCHAR(36) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    holes INT NOT NULL CHECK (holes IN (9, 18)),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    status ENUM('waiting', 'active', 'completed') DEFAULT 'waiting'
);

CREATE TABLE players (
    id INT AUTO_INCREMENT PRIMARY KEY,
    game_id VARCHAR(36) NOT NULL,
    name VARCHAR(255) NOT NULL,
    position INT NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    UNIQUE KEY unique_game_position (game_id, position)
);

CREATE TABLE scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    game_id VARCHAR(36) NOT NULL,
    player_id INT NOT NULL,
    hole_number INT NOT NULL,
    strokes INT NOT NULL DEFAULT 0,
    is_completed BOOLEAN DEFAULT FALSE,
    recorded_by INT,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES players(id) ON DELETE SET NULL,
    UNIQUE KEY unique_player_hole (game_id, player_id, hole_number)
);

CREATE INDEX idx_games_id ON games(id);
CREATE INDEX idx_players_game ON players(game_id);
CREATE INDEX idx_scores_game ON scores(game_id);
CREATE INDEX idx_scores_player ON scores(player_id);