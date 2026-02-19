-- Migrazione: aggiunge colonne per tracking dati e qualità
-- Queste colonne potrebbero già esistere nel DB live (aggiunte durante import OSM)
-- Usare procedure per ignorare errori se le colonne esistono già

-- Procedura helper per aggiungere colonne in modo sicuro
DELIMITER //

DROP PROCEDURE IF EXISTS add_column_if_not_exists//

CREATE PROCEDURE add_column_if_not_exists(
    IN table_name VARCHAR(64),
    IN column_name VARCHAR(64),
    IN column_definition VARCHAR(255)
)
BEGIN
    SET @col_exists = (
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = table_name
          AND COLUMN_NAME = column_name
    );

    IF @col_exists = 0 THEN
        SET @ddl = CONCAT('ALTER TABLE ', table_name, ' ADD COLUMN ', column_name, ' ', column_definition);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END//

DELIMITER ;

-- Colonne per tracking sorgente dati
CALL add_column_if_not_exists('golf_courses', 'total_holes', 'INT NULL');
CALL add_column_if_not_exists('golf_courses', 'data_source', 'VARCHAR(50) NULL');
CALL add_column_if_not_exists('golf_courses', 'data_quality_score', 'INT NULL');
CALL add_column_if_not_exists('golf_courses', 'osm_id', 'VARCHAR(100) NULL');

-- Indici per performance (CREATE INDEX IF NOT EXISTS supportato da MySQL 8+)
-- Per versioni precedenti, usiamo la stessa tecnica
DELIMITER //

DROP PROCEDURE IF EXISTS add_index_if_not_exists//

CREATE PROCEDURE add_index_if_not_exists(
    IN table_name VARCHAR(64),
    IN index_name VARCHAR(64),
    IN index_columns VARCHAR(255)
)
BEGIN
    SET @idx_exists = (
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = table_name
          AND INDEX_NAME = index_name
    );

    IF @idx_exists = 0 THEN
        SET @ddl = CONCAT('ALTER TABLE ', table_name, ' ADD INDEX ', index_name, ' (', index_columns, ')');
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END//

DELIMITER ;

CALL add_index_if_not_exists('golf_courses', 'idx_data_source', 'data_source');
CALL add_index_if_not_exists('golf_courses', 'idx_osm_id', 'osm_id');
CALL add_index_if_not_exists('golf_courses', 'idx_quality_score', 'data_quality_score');

-- Pulizia procedure helper
DROP PROCEDURE IF EXISTS add_column_if_not_exists;
DROP PROCEDURE IF EXISTS add_index_if_not_exists;
