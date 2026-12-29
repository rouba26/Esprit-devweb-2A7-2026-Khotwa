-- Run once on an existing Khotwa database.
ALTER TABLE quizzes ADD COLUMN game_type ENUM('questions','chess','memory','connect4') NOT NULL DEFAULT 'questions' AFTER questions;
