USE khotwa_final;

CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    professional_id INT NOT NULL,
    date_rdv DATE NOT NULL,
    heure TIME NOT NULL,
    motif TEXT,

    mode ENUM('presentiel', 'en_ligne')
        NOT NULL DEFAULT 'presentiel',

    statut ENUM(
        'en_attente',
        'confirme',
        'refuse',
        'annule',
        'termine'
    ) NOT NULL DEFAULT 'en_attente',

    meeting_url VARCHAR(500) DEFAULT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_creneau (professional_id, date_rdv, heure),

    FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE,

    FOREIGN KEY (professional_id)
        REFERENCES users(id) ON DELETE CASCADE

) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS consultations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL UNIQUE,
    motif VARCHAR(255) NOT NULL,
    symptomes TEXT NOT NULL,
    diagnostic TEXT NOT NULL,
    traitement TEXT NOT NULL,
    date_consultation DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_consultation_appointment
        FOREIGN KEY (appointment_id) REFERENCES appointments(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
