-- Optional M2 support table only. No waitlist or notification tables.
USE khotwa_final;
CREATE TABLE IF NOT EXISTS medical_days_off (
  professional_id INT NOT NULL,
  day_off DATE NOT NULL,
  PRIMARY KEY (professional_id, day_off),
  CONSTRAINT fk_medical_days_off_user
    FOREIGN KEY (professional_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
