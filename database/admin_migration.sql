-- Run this file with db_ppdb selected. It only adds columns and tables.
-- Existing pendaftaran rows and columns are preserved.

SET @status_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'pendaftaran'
      AND COLUMN_NAME = 'status'
);
SET @migration_sql = IF(
    @status_exists = 0,
    "ALTER TABLE pendaftaran ADD COLUMN status VARCHAR(32) NOT NULL DEFAULT 'Menunggu Verifikasi' AFTER jurusan",
    'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @note_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'pendaftaran'
      AND COLUMN_NAME = 'catatan_verifikasi'
);
SET @migration_sql = IF(
    @note_exists = 0,
    'ALTER TABLE pendaftaran ADD COLUMN catatan_verifikasi TEXT NULL AFTER status',
    'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @status_index_exists = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'pendaftaran'
      AND INDEX_NAME = 'idx_pendaftaran_status'
);
SET @migration_sql = IF(
    @status_index_exists = 0,
    'CREATE INDEX idx_pendaftaran_status ON pendaftaran (status)',
    'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @date_index_exists = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'pendaftaran'
      AND INDEX_NAME = 'idx_pendaftaran_date_major'
);
SET @migration_sql = IF(
    @date_index_exists = 0,
    'CREATE INDEX idx_pendaftaran_date_major ON pendaftaran (tanggal_daftar, jurusan)',
    'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

CREATE TABLE IF NOT EXISTS admin (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('superadmin', 'admin') NOT NULL DEFAULT 'admin',
    status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_admin_username (username),
    KEY idx_admin_status_role (status, role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_login_attempts (
    username_norm VARCHAR(50) NOT NULL,
    ip_hash CHAR(64) NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME NOT NULL,
    locked_until DATETIME NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (username_norm, ip_hash),
    KEY idx_admin_login_locked_until (locked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pendaftaran_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pendaftaran_id INT NOT NULL,
    admin_id INT UNSIGNED NULL,
    status VARCHAR(32) NOT NULL,
    catatan TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_status_history_pendaftar (pendaftaran_id, created_at),
    KEY idx_status_history_admin (admin_id),
    CONSTRAINT fk_status_history_pendaftar
        FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_status_history_admin
        FOREIGN KEY (admin_id) REFERENCES admin (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id INT UNSIGNED NULL,
    activity VARCHAR(60) NOT NULL,
    description VARCHAR(255) NOT NULL,
    ip_hash CHAR(64) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_admin_activity_date (created_at),
    KEY idx_admin_activity_user (admin_id, created_at),
    CONSTRAINT fk_admin_activity_user
        FOREIGN KEY (admin_id) REFERENCES admin (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
