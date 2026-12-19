-- Nạp sau 01-shop.sql. Kho tư liệu công khai của trợ lý xe đạp.
SET NAMES utf8mb4;

CREATE TABLE nguon_tri_thuc (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguon VARCHAR(100) COLLATE utf8mb4_bin NOT NULL,
    phien_ban INT UNSIGNED NOT NULL,
    loai VARCHAR(24) COLLATE utf8mb4_bin NOT NULL,
    ma_san_pham BIGINT UNSIGNED NULL,
    tieu_de VARCHAR(255) NOT NULL,
    duong_dan VARCHAR(500) NOT NULL,
    dau_noi_dung VARCHAR(128) COLLATE utf8mb4_bin NOT NULL,
    du_lieu_co JSON NULL,
    cong_khai BOOLEAN NOT NULL DEFAULT FALSE,
    dang_dung BOOLEAN NOT NULL DEFAULT FALSE,
    nguoi_duyet BIGINT UNSIGNED NULL,
    ngay_duyet DATETIME(6) NULL,
    het_hieu_luc DATETIME(6) NULL,
    ma_hien_hanh VARCHAR(100) COLLATE utf8mb4_bin GENERATED ALWAYS AS
        (CASE WHEN dang_dung = 1 THEN ma_nguon ELSE NULL END) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nguon_phien_ban (ma_nguon, phien_ban),
    UNIQUE KEY uq_nguon_hien_hanh (ma_hien_hanh),
    KEY ix_nguon_mau (ma_san_pham, loai, dang_dung),
    CONSTRAINT fk_nguon_san_pham FOREIGN KEY (ma_san_pham) REFERENCES san_pham (ma_san_pham),
    CONSTRAINT fk_nguon_nguoi_duyet FOREIGN KEY (nguoi_duyet) REFERENCES nguoi_dung (ma_nguoi_dung),
    CONSTRAINT ck_nguon_phien_ban CHECK (phien_ban > 0),
    CONSTRAINT ck_nguon_loai CHECK (loai IN ('faq','huong_dan','bang_co','san_pham')),
    CONSTRAINT ck_nguon_mau CHECK (loai NOT IN ('bang_co','san_pham') OR ma_san_pham IS NOT NULL),
    CONSTRAINT ck_nguon_co CHECK (du_lieu_co IS NULL OR JSON_TYPE(du_lieu_co) = 'OBJECT'),
    CONSTRAINT ck_nguon_duyet CHECK (
        cong_khai IN (0,1) AND dang_dung IN (0,1) AND
        (dang_dung = 0 OR (cong_khai = 1 AND ngay_duyet IS NOT NULL AND nguoi_duyet IS NOT NULL))
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE doan_tri_thuc (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nguon_id BIGINT UNSIGNED NOT NULL,
    thu_tu INT UNSIGNED NOT NULL,
    noi_dung TEXT NOT NULL,
    van_ban_tim TEXT NOT NULL,
    mo_hinh VARCHAR(100) COLLATE utf8mb4_bin NOT NULL,
    vec JSON NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_doan_nguon (nguon_id, thu_tu, mo_hinh),
    FULLTEXT KEY ft_doan_tu_khoa (van_ban_tim),
    CONSTRAINT fk_doan_nguon FOREIGN KEY (nguon_id) REFERENCES nguon_tri_thuc (id),
    CONSTRAINT ck_doan_noi_dung CHECK (CHAR_LENGTH(TRIM(noi_dung)) > 0),
    CONSTRAINT ck_doan_vector CHECK (JSON_TYPE(vec) = 'ARRAY' AND JSON_LENGTH(vec) = 1536)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
