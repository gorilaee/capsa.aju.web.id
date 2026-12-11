-- Capsa Banting MySQL Schema (for local testing or MySQL cPanel hosting)

CREATE DATABASE IF NOT EXISTS capsa_online CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE capsa_online;

CREATE TABLE IF NOT EXISTS rooms (
    id VARCHAR(36) PRIMARY KEY,
    host_name VARCHAR(100) NOT NULL,
    status ENUM('waiting', 'playing', 'finished') DEFAULT 'waiting',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS players (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id VARCHAR(36) NOT NULL,
    name VARCHAR(100) NOT NULL,
    seat_index INT NOT NULL,
    hand_cards TEXT DEFAULT NULL,
    score INT DEFAULT 0,
    is_ready INT DEFAULT 0,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS game_state (
    room_id VARCHAR(36) PRIMARY KEY,
    current_turn_player_id INT DEFAULT NULL,
    current_play TEXT DEFAULT NULL,
    last_player_id INT DEFAULT NULL,
    pass_count INT DEFAULT 0,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
