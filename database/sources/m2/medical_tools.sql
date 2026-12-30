USE khotwa_final;
CREATE TABLE IF NOT EXISTS professional_locations (
    professional_id INT PRIMARY KEY,
    latitude DECIMAL(9,6) NOT NULL,
    longitude DECIMAL(9,6) NOT NULL,
    FOREIGN KEY (professional_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
