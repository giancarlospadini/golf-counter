-- Aggiungi campi per foto e informazioni extra

ALTER TABLE golf_courses
ADD COLUMN photo_url VARCHAR(500) NULL,
ADD COLUMN logo_url VARCHAR(500) NULL,
ADD COLUMN description TEXT NULL,
ADD COLUMN facilities TEXT NULL COMMENT 'JSON array di facilities',
ADD COLUMN rating DECIMAL(3,2) NULL COMMENT 'Rating da 0 a 5',
ADD COLUMN green_fee_min DECIMAL(10,2) NULL COMMENT 'Prezzo minimo green fee',
ADD COLUMN green_fee_max DECIMAL(10,2) NULL COMMENT 'Prezzo massimo green fee',
ADD COLUMN opening_hours VARCHAR(255) NULL,
ADD COLUMN email VARCHAR(255) NULL;

-- Crea tabella per galleria foto
CREATE TABLE IF NOT EXISTS course_photos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    photo_url VARCHAR(500) NOT NULL,
    caption VARCHAR(255) NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES golf_courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Crea tabella per recensioni
CREATE TABLE IF NOT EXISTS course_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    user_name VARCHAR(100) NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES golf_courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Indici per performance
CREATE INDEX idx_course_rating ON golf_courses(rating);
CREATE INDEX idx_photos_course ON course_photos(course_id);
CREATE INDEX idx_reviews_course ON course_reviews(course_id);
