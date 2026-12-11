-- Capsa Banting PostgreSQL Schema (for cPanel PostgreSQL hosting)

-- Run this inside your cPanel PostgreSQL database

CREATE TABLE IF NOT EXISTS rooms (
    id VARCHAR(36) PRIMARY KEY,
    host_name VARCHAR(100) NOT NULL,
    status VARCHAR(20) DEFAULT 'waiting' CHECK (status IN ('waiting', 'playing', 'finished')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS players (
    id SERIAL PRIMARY KEY,
    room_id VARCHAR(36) NOT NULL REFERENCES rooms(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,
    seat_index INT NOT NULL,
    hand_cards TEXT DEFAULT NULL,
    score INT DEFAULT 0,
    is_ready INT DEFAULT 0,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS game_state (
    room_id VARCHAR(36) PRIMARY KEY REFERENCES rooms(id) ON DELETE CASCADE,
    current_turn_player_id INT DEFAULT NULL,
    current_play TEXT DEFAULT NULL,
    last_player_id INT DEFAULT NULL,
    pass_count INT DEFAULT 0
);
