-- Aggiunge tabelle per i campi da golf

CREATE TABLE golf_courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    external_id VARCHAR(255) UNIQUE,
    name VARCHAR(255) NOT NULL,
    country VARCHAR(100),
    state VARCHAR(100),
    city VARCHAR(100),
    address TEXT,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    phone VARCHAR(50),
    website VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_country (country),
    INDEX idx_state (state),
    INDEX idx_city (city),
    INDEX idx_location (latitude, longitude),
    INDEX idx_external_id (external_id)
);

CREATE TABLE course_holes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    hole_number INT NOT NULL,
    par INT NOT NULL,
    yards INT,
    meters INT,
    handicap_index INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES golf_courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_course_hole (course_id, hole_number),
    INDEX idx_course_hole (course_id, hole_number)
);

-- Modifica tabella games per includere riferimento al campo
ALTER TABLE games ADD COLUMN course_id INT NULL;
ALTER TABLE games ADD COLUMN course_name VARCHAR(255) NULL;
ALTER TABLE games ADD FOREIGN KEY (course_id) REFERENCES golf_courses(id) ON DELETE SET NULL;

-- Modifica tabella scores per includere par della buca
ALTER TABLE scores ADD COLUMN hole_par INT NULL;
ALTER TABLE scores ADD COLUMN hole_yards INT NULL;