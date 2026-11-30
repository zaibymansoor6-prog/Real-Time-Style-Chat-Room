CREATE DATABASE IF NOT EXISTS chat_room_db
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE chat_room_db;

CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(150) NOT NULL
);

CREATE TABLE IF NOT EXISTS messages (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    username VARCHAR(20) NOT NULL,
    message VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_messages_room FOREIGN KEY (room_id)
        REFERENCES rooms(id) ON DELETE CASCADE,
    INDEX idx_room_message (room_id, id)
);

CREATE TABLE IF NOT EXISTS presence (
    session_id VARCHAR(128) PRIMARY KEY,
    username VARCHAR(20) NOT NULL,
    room_id INT NULL,
    last_seen DATETIME NOT NULL,
    INDEX idx_presence_room_seen (room_id, last_seen),
    CONSTRAINT fk_presence_room FOREIGN KEY (room_id)
        REFERENCES rooms(id) ON DELETE SET NULL
);

INSERT IGNORE INTO rooms (id, name, description) VALUES
(1, 'General Chat', 'A place for everyday conversations'),
(2, 'Technology', 'Talk about computers and technology'),
(3, 'Education', 'Discuss studies, classes and learning'),
(4, 'Entertainment', 'Movies, shows, games and more');
