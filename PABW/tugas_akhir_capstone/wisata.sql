CREATE TABLE IF NOT EXISTS pemesanan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    paket VARCHAR(100) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    nama_pemesan VARCHAR(100) NOT NULL,
    no_whatsapp VARCHAR(20) NOT NULL,
    pengalaman VARCHAR(50) NOT NULL,
    jumlah_peserta TINYINT UNSIGNED NOT NULL DEFAULT 1,
    jumlah_porter TINYINT UNSIGNED NOT NULL DEFAULT 0,
    total_harga DECIMAL(12,2) NOT NULL DEFAULT 0,
    catatan VARCHAR(1000) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'menunggu',
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS peserta_pemesanan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pemesanan_id INT UNSIGNED NOT NULL,
    nama_peserta VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    INDEX idx_peserta_pemesanan (pemesanan_id),
    CONSTRAINT fk_peserta_pemesanan
        FOREIGN KEY (pemesanan_id)
        REFERENCES pemesanan (id)
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
