-- MySQL 8.0.16+ / 8.4, InnoDB. Chỉ nạp một lần trên schema trống đã chọn.
-- Lược đồ gốc từ CNM/Shop_Xe_Dap_MySQL.sql, giữ nguyên các ràng buộc.
-- Bản BE không đổi schema và không xóa dữ liệu. Dừng nếu bảng đã tồn tại.
SET NAMES utf8mb4;

-- Bảng 01. nguoi_dung
CREATE TABLE nguoi_dung (
    ma_nguoi_dung BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ho_ten VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL,
    mat_khau VARCHAR(255) NULL DEFAULT NULL,
    so_dien_thoai VARCHAR(20) NULL DEFAULT NULL,
    anh_dai_dien VARCHAR(500) NULL DEFAULT NULL,
    vai_tro VARCHAR(20) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'user',
    trang_thai_hoat_dong BOOLEAN NOT NULL DEFAULT TRUE,
    thoi_gian_xac_thuc_email TIMESTAMP NULL DEFAULT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_nguoi_dung),
    UNIQUE KEY uq_nguoi_dung_email (email),
    CONSTRAINT ck_nguoi_dung_vai_tro
        CHECK (vai_tro IN ('admin', 'user')),
    CONSTRAINT ck_nguoi_dung_hoat_dong
        CHECK (trang_thai_hoat_dong IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 02. tai_khoan_mang_xa_hoi
CREATE TABLE tai_khoan_mang_xa_hoi (
    ma_tai_khoan_mxh BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung BIGINT UNSIGNED NOT NULL,
    nha_cung_cap VARCHAR(30) COLLATE utf8mb4_0900_as_cs NOT NULL,
    ma_nguoi_dung_nha_cung_cap VARCHAR(255) COLLATE utf8mb4_bin NOT NULL,
    ngay_lien_ket TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_tai_khoan_mxh),
    UNIQUE KEY uq_tai_khoan_mang_xa_hoi_cap_1 (nha_cung_cap, ma_nguoi_dung_nha_cung_cap),
    UNIQUE KEY uq_tai_khoan_mang_xa_hoi_cap_2 (ma_nguoi_dung, nha_cung_cap),
    CONSTRAINT fk_tai_khoan_mang_xa_hoi_1 FOREIGN KEY (ma_nguoi_dung)
        REFERENCES nguoi_dung (ma_nguoi_dung)
        ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT ck_tai_khoan_mang_xa_hoi_nha_cung_cap
        CHECK (nha_cung_cap IN ('google', 'facebook'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 03. dia_chi_nguoi_dung
-- Cột sinh tự động + UNIQUE bảo đảm tối đa một địa chỉ mặc định mỗi người dùng.
CREATE TABLE dia_chi_nguoi_dung (
    ma_dia_chi BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung BIGINT UNSIGNED NOT NULL,
    ten_nguoi_nhan VARCHAR(150) NOT NULL,
    so_dien_thoai_nhan VARCHAR(20) NOT NULL,
    tinh_thanh VARCHAR(100) NOT NULL,
    quan_huyen VARCHAR(100) NULL DEFAULT NULL,
    phuong_xa VARCHAR(100) NOT NULL,
    dia_chi_chi_tiet VARCHAR(255) NOT NULL,
    la_dia_chi_mac_dinh BOOLEAN NOT NULL DEFAULT FALSE,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ma_nguoi_dung_mac_dinh BIGINT UNSIGNED GENERATED ALWAYS AS (
            CASE WHEN la_dia_chi_mac_dinh = 1 THEN ma_nguoi_dung ELSE NULL END
        ) STORED,
    PRIMARY KEY (ma_dia_chi),
    UNIQUE KEY uq_dia_chi_nguoi_dung_ma_nguoi_dung_mac_dinh (ma_nguoi_dung_mac_dinh),
    CONSTRAINT fk_dia_chi_nguoi_dung_1 FOREIGN KEY (ma_nguoi_dung)
        REFERENCES nguoi_dung (ma_nguoi_dung)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_dia_chi_nguoi_dung_mac_dinh
        CHECK (la_dia_chi_mac_dinh IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 04. thuong_hieu
CREATE TABLE thuong_hieu (
    ma_thuong_hieu BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ten_thuong_hieu VARCHAR(100) NOT NULL,
    duong_dan_tinh VARCHAR(120) NOT NULL,
    quoc_gia VARCHAR(100) NULL DEFAULT NULL,
    logo_url VARCHAR(500) NULL DEFAULT NULL,
    trang_thai_hien_thi BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (ma_thuong_hieu),
    UNIQUE KEY uq_thuong_hieu_ten_thuong_hieu (ten_thuong_hieu),
    UNIQUE KEY uq_thuong_hieu_duong_dan_tinh (duong_dan_tinh),
    CONSTRAINT ck_thuong_hieu_hien_thi
        CHECK (trang_thai_hien_thi IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 05. danh_muc
-- FK tự tham chiếu; chu trình danh mục được kiểm soát ở tầng nghiệp vụ.
CREATE TABLE danh_muc (
    ma_danh_muc BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_danh_muc_cha BIGINT UNSIGNED NULL DEFAULT NULL,
    ten_danh_muc VARCHAR(150) NOT NULL,
    duong_dan_tinh VARCHAR(180) NOT NULL,
    mo_ta TEXT NULL,
    trang_thai_hien_thi BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (ma_danh_muc),
    UNIQUE KEY uq_danh_muc_duong_dan_tinh (duong_dan_tinh),
    CONSTRAINT fk_danh_muc_1 FOREIGN KEY (ma_danh_muc_cha)
        REFERENCES danh_muc (ma_danh_muc)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_danh_muc_hien_thi
        CHECK (trang_thai_hien_thi IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 06. san_pham
CREATE TABLE san_pham (
    ma_san_pham BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_danh_muc BIGINT UNSIGNED NOT NULL,
    ma_thuong_hieu BIGINT UNSIGNED NOT NULL,
    ten_san_pham VARCHAR(255) NOT NULL,
    duong_dan_tinh VARCHAR(280) NOT NULL,
    mo_ta_chi_tiet TEXT NULL,
    thong_so_ky_thuat JSON NULL,
    gia_co_ban DECIMAL(14,0) NOT NULL,
    trang_thai_ban BOOLEAN NOT NULL DEFAULT TRUE,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_san_pham),
    UNIQUE KEY uq_san_pham_duong_dan_tinh (duong_dan_tinh),
    KEY idx_san_pham_1 (ma_danh_muc, trang_thai_ban),
    KEY idx_san_pham_2 (ma_thuong_hieu, trang_thai_ban),
    CONSTRAINT fk_san_pham_1 FOREIGN KEY (ma_danh_muc)
        REFERENCES danh_muc (ma_danh_muc)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_san_pham_2 FOREIGN KEY (ma_thuong_hieu)
        REFERENCES thuong_hieu (ma_thuong_hieu)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_san_pham_gia
        CHECK (gia_co_ban >= 0),
    CONSTRAINT ck_san_pham_trang_thai
        CHECK (trang_thai_ban IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 07. bien_the_san_pham
-- Khóa kết hợp thứ hai cung cấp khóa đích cho FK kép ở hinh_anh_san_pham.
CREATE TABLE bien_the_san_pham (
    ma_bien_the BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_san_pham BIGINT UNSIGNED NOT NULL,
    ma_sku VARCHAR(80) COLLATE utf8mb4_bin NOT NULL,
    mau_sac VARCHAR(60) NOT NULL,
    kich_thuoc_khung VARCHAR(30) NOT NULL DEFAULT 'khong_ap_dung',
    kich_thuoc_banh VARCHAR(30) NOT NULL DEFAULT 'khong_ap_dung',
    gia_ban DECIMAL(14,0) NOT NULL,
    so_luong_ton INT NOT NULL DEFAULT 0,
    trang_thai_ban BOOLEAN NOT NULL DEFAULT TRUE,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_bien_the),
    UNIQUE KEY uq_bien_the_san_pham_ma_sku (ma_sku),
    UNIQUE KEY uq_bien_the_san_pham_cap_2 (ma_san_pham, mau_sac, kich_thuoc_khung, kich_thuoc_banh),
    UNIQUE KEY uq_bien_the_san_pham_cap_3 (ma_san_pham, ma_bien_the),
    KEY idx_bien_the_san_pham_1 (ma_san_pham, gia_ban),
    KEY idx_bien_the_san_pham_2 (gia_ban, trang_thai_ban),
    CONSTRAINT fk_bien_the_san_pham_1 FOREIGN KEY (ma_san_pham)
        REFERENCES san_pham (ma_san_pham)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_bien_the_san_pham_gia
        CHECK (gia_ban >= 0),
    CONSTRAINT ck_bien_the_san_pham_ton
        CHECK (so_luong_ton >= 0),
    CONSTRAINT ck_bien_the_san_pham_trang_thai
        CHECK (trang_thai_ban IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 08. hinh_anh_san_pham
-- FK kép bảo đảm biến thể thuộc đúng sản phẩm; NULL là ảnh chung của sản phẩm.
CREATE TABLE hinh_anh_san_pham (
    ma_hinh_anh BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_san_pham BIGINT UNSIGNED NOT NULL,
    ma_bien_the BIGINT UNSIGNED NULL DEFAULT NULL,
    duong_dan_anh VARCHAR(500) NOT NULL,
    la_anh_chinh BOOLEAN NOT NULL DEFAULT FALSE,
    thu_tu_hien_thi INT NOT NULL DEFAULT 0,
    khoa_anh_chinh VARCHAR(64) GENERATED ALWAYS AS (
            CASE WHEN la_anh_chinh = 1
                 THEN CONCAT(ma_san_pham, ':', COALESCE(ma_bien_the, 0))
                 ELSE NULL END
        ) STORED,
    PRIMARY KEY (ma_hinh_anh),
    UNIQUE KEY uq_hinh_anh_san_pham_khoa_anh_chinh (khoa_anh_chinh),
    KEY idx_hinh_anh_san_pham_1 (ma_san_pham, ma_bien_the, thu_tu_hien_thi),
    CONSTRAINT fk_hinh_anh_san_pham_1 FOREIGN KEY (ma_san_pham)
        REFERENCES san_pham (ma_san_pham)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_hinh_anh_san_pham_2 FOREIGN KEY (ma_san_pham, ma_bien_the)
        REFERENCES bien_the_san_pham (ma_san_pham, ma_bien_the)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_hinh_anh_san_pham_anh_chinh
        CHECK (la_anh_chinh IN (0, 1)),
    CONSTRAINT ck_hinh_anh_san_pham_thu_tu
        CHECK (thu_tu_hien_thi >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 10. gio_hang
CREATE TABLE gio_hang (
    ma_gio_hang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung BIGINT UNSIGNED NOT NULL,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_gio_hang),
    UNIQUE KEY uq_gio_hang_ma_nguoi_dung (ma_nguoi_dung),
    CONSTRAINT fk_gio_hang_1 FOREIGN KEY (ma_nguoi_dung)
        REFERENCES nguoi_dung (ma_nguoi_dung)
        ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 11. chi_tiet_gio_hang
CREATE TABLE chi_tiet_gio_hang (
    ma_chi_tiet_gio_hang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_gio_hang BIGINT UNSIGNED NOT NULL,
    ma_bien_the BIGINT UNSIGNED NOT NULL,
    so_luong INT NOT NULL DEFAULT 1,
    ngay_them TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_chi_tiet_gio_hang),
    UNIQUE KEY uq_chi_tiet_gio_hang_cap_1 (ma_gio_hang, ma_bien_the),
    CONSTRAINT fk_chi_tiet_gio_hang_1 FOREIGN KEY (ma_gio_hang)
        REFERENCES gio_hang (ma_gio_hang)
        ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_chi_tiet_gio_hang_2 FOREIGN KEY (ma_bien_the)
        REFERENCES bien_the_san_pham (ma_bien_the)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_chi_tiet_gio_hang_so_luong
        CHECK (so_luong > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 12. don_hang
-- Lưu snapshot địa chỉ, khóa chống đặt lặp và tổng tiền nguyên VND.
CREATE TABLE don_hang (
    ma_don_hang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_hien_thi_don_hang VARCHAR(40) NOT NULL,
    ma_nguoi_dung BIGINT UNSIGNED NOT NULL,
    khoa_yeu_cau_dat_hang VARCHAR(100) COLLATE utf8mb4_bin NOT NULL,
    ten_nguoi_nhan VARCHAR(150) NOT NULL,
    so_dien_thoai_nhan VARCHAR(20) NOT NULL,
    dia_chi_giao_hang TEXT NOT NULL,
    tam_tinh DECIMAL(14,0) NOT NULL,
    phi_van_chuyen DECIMAL(14,0) NOT NULL DEFAULT 0,
    tong_tien DECIMAL(14,0) NOT NULL,
    don_vi_tien_te CHAR(3) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'VND',
    trang_thai_don_hang VARCHAR(30) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'cho_thanh_toan',
    ghi_chu TEXT NULL,
    ngay_dat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    han_thanh_toan TIMESTAMP NOT NULL,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    ngay_xac_nhan TIMESTAMP NULL DEFAULT NULL,
    ngay_giao_hang TIMESTAMP NULL DEFAULT NULL,
    ngay_huy TIMESTAMP NULL DEFAULT NULL,
    ly_do_huy VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (ma_don_hang),
    UNIQUE KEY uq_don_hang_ma_hien_thi_don_hang (ma_hien_thi_don_hang),
    UNIQUE KEY uq_don_hang_cap_2 (ma_nguoi_dung, khoa_yeu_cau_dat_hang),
    KEY idx_don_hang_1 (ma_nguoi_dung, ngay_dat),
    KEY idx_don_hang_2 (trang_thai_don_hang, ngay_dat),
    KEY idx_don_hang_3 (trang_thai_don_hang, han_thanh_toan),
    CONSTRAINT fk_don_hang_1 FOREIGN KEY (ma_nguoi_dung)
        REFERENCES nguoi_dung (ma_nguoi_dung)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_don_hang_so_tien
        CHECK (tam_tinh >= 0 AND phi_van_chuyen >= 0
        AND tong_tien > 0 AND tong_tien = tam_tinh + phi_van_chuyen),
    CONSTRAINT ck_don_hang_tien_te
        CHECK (don_vi_tien_te = 'VND'),
    CONSTRAINT ck_don_hang_trang_thai
        CHECK (trang_thai_don_hang IN ('cho_thanh_toan', 'cho_xac_nhan', 'da_xac_nhan', 'dang_giao', 'da_giao', 'da_huy')),
    CONSTRAINT ck_don_hang_han_thanh_toan
        CHECK (han_thanh_toan > ngay_dat),
    CONSTRAINT ck_don_hang_huy
        CHECK (trang_thai_don_hang <> 'da_huy'
        OR (ngay_huy IS NOT NULL AND ly_do_huy IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 13. chi_tiet_don_hang
CREATE TABLE chi_tiet_don_hang (
    ma_chi_tiet_don_hang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_don_hang BIGINT UNSIGNED NOT NULL,
    ma_bien_the BIGINT UNSIGNED NOT NULL,
    ma_sku_luc_mua VARCHAR(80) NOT NULL,
    ten_san_pham_luc_mua VARCHAR(255) NOT NULL,
    thong_tin_bien_the_luc_mua VARCHAR(150) NOT NULL,
    so_luong INT NOT NULL,
    don_gia_luc_mua DECIMAL(14,0) NOT NULL,
    thanh_tien DECIMAL(14,0) NOT NULL,
    PRIMARY KEY (ma_chi_tiet_don_hang),
    UNIQUE KEY uq_chi_tiet_don_hang_cap_1 (ma_don_hang, ma_bien_the),
    KEY idx_chi_tiet_don_hang_1 (ma_bien_the, ma_don_hang),
    CONSTRAINT fk_chi_tiet_don_hang_1 FOREIGN KEY (ma_don_hang)
        REFERENCES don_hang (ma_don_hang)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_chi_tiet_don_hang_2 FOREIGN KEY (ma_bien_the)
        REFERENCES bien_the_san_pham (ma_bien_the)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_chi_tiet_don_hang_so_luong
        CHECK (so_luong > 0),
    CONSTRAINT ck_chi_tiet_don_hang_don_gia
        CHECK (don_gia_luc_mua >= 0),
    CONSTRAINT ck_chi_tiet_don_hang_thanh_tien
        CHECK (thanh_tien = so_luong * don_gia_luc_mua)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 09. danh_gia
-- UNIQUE theo dòng mua hàng; kiểm tra chủ đơn và trạng thái đã giao ở tầng nghiệp vụ.
CREATE TABLE danh_gia (
    ma_danh_gia BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_chi_tiet_don_hang BIGINT UNSIGNED NOT NULL,
    so_sao SMALLINT NOT NULL,
    noi_dung_danh_gia TEXT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_danh_gia),
    UNIQUE KEY uq_danh_gia_ma_chi_tiet_don_hang (ma_chi_tiet_don_hang),
    CONSTRAINT fk_danh_gia_1 FOREIGN KEY (ma_chi_tiet_don_hang)
        REFERENCES chi_tiet_don_hang (ma_chi_tiet_don_hang)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_danh_gia_so_sao
        CHECK (so_sao BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 14. thanh_toan
-- Hai cột sinh tự động bảo đảm tối đa một lần thử đang mở và một giao dịch chốt cho mỗi đơn.
CREATE TABLE thanh_toan (
    ma_thanh_toan BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_don_hang BIGINT UNSIGNED NOT NULL,
    phuong_thuc_thanh_toan VARCHAR(30) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'stripe',
    ma_phien_stripe VARCHAR(255) COLLATE utf8mb4_bin NULL DEFAULT NULL,
    ma_payment_intent_stripe VARCHAR(255) COLLATE utf8mb4_bin NULL DEFAULT NULL,
    ma_charge_stripe VARCHAR(255) COLLATE utf8mb4_bin NULL DEFAULT NULL,
    so_tien DECIMAL(14,0) NOT NULL,
    don_vi_tien_te CHAR(3) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'VND',
    trang_thai_thanh_toan VARCHAR(30) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'chua_thanh_toan',
    khoa_yeu_cau VARCHAR(100) COLLATE utf8mb4_bin NOT NULL,
    thoi_gian_thanh_toan TIMESTAMP NULL DEFAULT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    la_giao_dich_chot BOOLEAN NOT NULL DEFAULT FALSE,
    ma_don_hang_dang_mo BIGINT UNSIGNED GENERATED ALWAYS AS (
            CASE WHEN trang_thai_thanh_toan IN ('chua_thanh_toan', 'dang_xu_ly')
                 THEN ma_don_hang ELSE NULL END
        ) STORED,
    ma_don_hang_chot BIGINT UNSIGNED GENERATED ALWAYS AS (
            CASE WHEN la_giao_dich_chot = 1 THEN ma_don_hang ELSE NULL END
        ) STORED,
    thong_bao_loi TEXT NULL,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_thanh_toan),
    UNIQUE KEY uq_thanh_toan_ma_phien_stripe (ma_phien_stripe),
    UNIQUE KEY uq_thanh_toan_ma_payment_intent_stripe (ma_payment_intent_stripe),
    UNIQUE KEY uq_thanh_toan_ma_charge_stripe (ma_charge_stripe),
    UNIQUE KEY uq_thanh_toan_khoa_yeu_cau (khoa_yeu_cau),
    UNIQUE KEY uq_thanh_toan_ma_don_hang_dang_mo (ma_don_hang_dang_mo),
    UNIQUE KEY uq_thanh_toan_ma_don_hang_chot (ma_don_hang_chot),
    KEY idx_thanh_toan_1 (ma_don_hang, ngay_tao),
    CONSTRAINT fk_thanh_toan_1 FOREIGN KEY (ma_don_hang)
        REFERENCES don_hang (ma_don_hang)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_thanh_toan_phuong_thuc
        CHECK (phuong_thuc_thanh_toan = 'stripe'),
    CONSTRAINT ck_thanh_toan_tien_te
        CHECK (don_vi_tien_te = 'VND'),
    CONSTRAINT ck_thanh_toan_so_tien
        CHECK (so_tien > 0),
    CONSTRAINT ck_thanh_toan_trang_thai
        CHECK (trang_thai_thanh_toan IN ('chua_thanh_toan', 'dang_xu_ly', 'da_thanh_toan', 'that_bai', 'het_han', 'hoan_tien')),
    CONSTRAINT ck_thanh_toan_giao_dich_chot
        CHECK (la_giao_dich_chot IN (0, 1)
        AND (la_giao_dich_chot = 0
             OR trang_thai_thanh_toan IN ('da_thanh_toan', 'hoan_tien')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 15. ma_xac_thuc
-- Chỉ lưu hash token, không lưu token gốc.
CREATE TABLE ma_xac_thuc (
    ma_ban_ghi BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung BIGINT UNSIGNED NOT NULL,
    ma_token_bam CHAR(64) COLLATE utf8mb4_bin NOT NULL,
    loai_xac_thuc VARCHAR(30) COLLATE utf8mb4_0900_as_cs NOT NULL,
    thoi_gian_het_han TIMESTAMP NOT NULL,
    thoi_gian_su_dung TIMESTAMP NULL DEFAULT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_ban_ghi),
    UNIQUE KEY uq_ma_xac_thuc_ma_token_bam (ma_token_bam),
    KEY idx_ma_xac_thuc_1 (ma_nguoi_dung, loai_xac_thuc, thoi_gian_het_han),
    CONSTRAINT fk_ma_xac_thuc_1 FOREIGN KEY (ma_nguoi_dung)
        REFERENCES nguoi_dung (ma_nguoi_dung)
        ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT ck_ma_xac_thuc_loai
        CHECK (loai_xac_thuc IN ('xac_thuc_email', 'dat_lai_mat_khau')),
    CONSTRAINT ck_ma_xac_thuc_het_han
        CHECK (thoi_gian_het_han > ngay_tao),
    CONSTRAINT ck_ma_xac_thuc_su_dung
        CHECK (thoi_gian_su_dung IS NULL OR (thoi_gian_su_dung >= ngay_tao
        AND thoi_gian_su_dung <= thoi_gian_het_han))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 16. lich_su_gui_mail
CREATE TABLE lich_su_gui_mail (
    ma_lich_su_mail BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung BIGINT UNSIGNED NULL DEFAULT NULL,
    ma_don_hang BIGINT UNSIGNED NULL DEFAULT NULL,
    email_nguoi_nhan VARCHAR(255) NOT NULL,
    tieu_de VARCHAR(255) NOT NULL,
    loai_mau_mail VARCHAR(50) NOT NULL,
    trang_thai_gui VARCHAR(20) COLLATE utf8mb4_0900_as_cs NOT NULL,
    thong_bao_loi TEXT NULL,
    thoi_gian_gui TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_lich_su_mail),
    KEY idx_lich_su_gui_mail_1 (ma_don_hang, thoi_gian_gui),
    CONSTRAINT fk_lich_su_gui_mail_1 FOREIGN KEY (ma_nguoi_dung)
        REFERENCES nguoi_dung (ma_nguoi_dung)
        ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT fk_lich_su_gui_mail_2 FOREIGN KEY (ma_don_hang)
        REFERENCES don_hang (ma_don_hang)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_lich_su_gui_mail_trang_thai
        CHECK (trang_thai_gui IN ('thanh_cong', 'that_bai'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 17. phien_chat
-- FK mặc định RESTRICT; CHECK yêu cầu đúng một loại chủ sở hữu.
CREATE TABLE phien_chat (
    ma_phien_chat BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_nguoi_dung BIGINT UNSIGNED NULL DEFAULT NULL,
    ma_khach_vang_lai VARCHAR(100) COLLATE utf8mb4_bin NULL DEFAULT NULL,
    tieu_de_phien VARCHAR(200) NULL DEFAULT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_phien_chat),
    CONSTRAINT fk_phien_chat_1 FOREIGN KEY (ma_nguoi_dung)
        REFERENCES nguoi_dung (ma_nguoi_dung),
    CONSTRAINT ck_phien_chat_chu_so_huu
        CHECK ((ma_nguoi_dung IS NULL) <> (ma_khach_vang_lai IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 18. tin_nhan_chat
CREATE TABLE tin_nhan_chat (
    ma_tin_nhan BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_phien_chat BIGINT UNSIGNED NOT NULL,
    nguoi_gui VARCHAR(20) COLLATE utf8mb4_0900_as_cs NOT NULL,
    noi_dung TEXT NOT NULL,
    du_lieu_goi_y JSON NULL,
    thoi_gian_gui TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_tin_nhan),
    KEY idx_tin_nhan_chat_1 (ma_phien_chat, thoi_gian_gui, ma_tin_nhan),
    CONSTRAINT fk_tin_nhan_chat_1 FOREIGN KEY (ma_phien_chat)
        REFERENCES phien_chat (ma_phien_chat)
        ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT ck_tin_nhan_chat_nguoi_gui
        CHECK (nguoi_gui IN ('nguoi_dung', 'bot', 'quan_tri_vien')),
    CONSTRAINT ck_tin_nhan_chat_goi_y
        CHECK (du_lieu_goi_y IS NULL OR JSON_TYPE(du_lieu_goi_y) = 'ARRAY')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 19. su_kien_webhook_stripe
CREATE TABLE su_kien_webhook_stripe (
    ma_su_kien BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_su_kien_stripe VARCHAR(255) COLLATE utf8mb4_bin NOT NULL,
    ma_thanh_toan BIGINT UNSIGNED NULL DEFAULT NULL,
    loai_su_kien VARCHAR(100) NOT NULL,
    du_lieu_su_kien JSON NULL,
    trang_thai_xu_ly VARCHAR(30) COLLATE utf8mb4_0900_as_cs NOT NULL DEFAULT 'cho_xu_ly',
    so_lan_xu_ly INT NOT NULL DEFAULT 0,
    thong_bao_loi TEXT NULL,
    ngay_nhan TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_xu_ly TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (ma_su_kien),
    UNIQUE KEY uq_su_kien_webhook_stripe_ma_su_kien_stripe (ma_su_kien_stripe),
    KEY idx_su_kien_webhook_stripe_1 (trang_thai_xu_ly, ngay_nhan),
    CONSTRAINT fk_su_kien_webhook_stripe_1 FOREIGN KEY (ma_thanh_toan)
        REFERENCES thanh_toan (ma_thanh_toan)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_su_kien_webhook_stripe_trang_thai
        CHECK (trang_thai_xu_ly IN ('cho_xu_ly', 'da_xu_ly', 'that_bai')),
    CONSTRAINT ck_su_kien_webhook_stripe_so_lan
        CHECK (so_lan_xu_ly >= 0),
    CONSTRAINT ck_su_kien_webhook_stripe_ngay_xu_ly
        CHECK (trang_thai_xu_ly <> 'da_xu_ly' OR ngay_xu_ly IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 20. lich_su_trang_thai_don_hang
CREATE TABLE lich_su_trang_thai_don_hang (
    ma_lich_su BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_don_hang BIGINT UNSIGNED NOT NULL,
    ma_nguoi_thuc_hien BIGINT UNSIGNED NULL DEFAULT NULL,
    trang_thai_cu VARCHAR(30) COLLATE utf8mb4_0900_as_cs NULL DEFAULT NULL,
    trang_thai_moi VARCHAR(30) COLLATE utf8mb4_0900_as_cs NOT NULL,
    ghi_chu TEXT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_lich_su),
    KEY idx_lich_su_trang_thai_don_hang_1 (ma_don_hang, ngay_tao, ma_lich_su),
    CONSTRAINT fk_lich_su_trang_thai_don_hang_1 FOREIGN KEY (ma_don_hang)
        REFERENCES don_hang (ma_don_hang)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_lich_su_trang_thai_don_hang_2 FOREIGN KEY (ma_nguoi_thuc_hien)
        REFERENCES nguoi_dung (ma_nguoi_dung)
        ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT ck_lich_su_trang_thai_don_hang_trang_thai_cu
        CHECK (trang_thai_cu IS NULL OR trang_thai_cu IN ('cho_thanh_toan', 'cho_xac_nhan', 'da_xac_nhan', 'dang_giao', 'da_giao', 'da_huy')),
    CONSTRAINT ck_lich_su_trang_thai_don_hang_trang_thai_moi
        CHECK (trang_thai_moi IN ('cho_thanh_toan', 'cho_xac_nhan', 'da_xac_nhan', 'dang_giao', 'da_giao', 'da_huy')),
    CONSTRAINT ck_lich_su_trang_thai_don_hang_thay_doi
        CHECK (trang_thai_cu IS NULL OR trang_thai_cu <> trang_thai_moi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bảng 21. lich_su_ton_kho
-- FK đơn hàng dùng hành vi RESTRICT mặc định; UNIQUE ngăn ghi giữ/trả tồn lặp cho cùng đơn và biến thể.
CREATE TABLE lich_su_ton_kho (
    ma_lich_su_ton_kho BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_bien_the BIGINT UNSIGNED NOT NULL,
    ma_don_hang BIGINT UNSIGNED NULL DEFAULT NULL,
    ma_nguoi_thuc_hien BIGINT UNSIGNED NULL DEFAULT NULL,
    loai_bien_dong VARCHAR(30) COLLATE utf8mb4_0900_as_cs NOT NULL,
    so_luong_thay_doi INT NOT NULL,
    so_luong_truoc INT NOT NULL,
    so_luong_sau INT NOT NULL,
    ghi_chu TEXT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_lich_su_ton_kho),
    UNIQUE KEY uq_lich_su_ton_kho_cap_1 (ma_don_hang, ma_bien_the, loai_bien_dong),
    KEY idx_lich_su_ton_kho_1 (ma_bien_the, ngay_tao, ma_lich_su_ton_kho),
    CONSTRAINT fk_lich_su_ton_kho_1 FOREIGN KEY (ma_bien_the)
        REFERENCES bien_the_san_pham (ma_bien_the)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_lich_su_ton_kho_2 FOREIGN KEY (ma_don_hang)
        REFERENCES don_hang (ma_don_hang),
    CONSTRAINT fk_lich_su_ton_kho_3 FOREIGN KEY (ma_nguoi_thuc_hien)
        REFERENCES nguoi_dung (ma_nguoi_dung)
        ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT ck_lich_su_ton_kho_loai
        CHECK (loai_bien_dong IN ('nhap_hang', 'giu_hang', 'tra_hang', 'dieu_chinh')),
    CONSTRAINT ck_lich_su_ton_kho_so_luong
        CHECK (so_luong_truoc >= 0 AND so_luong_sau >= 0
        AND so_luong_thay_doi <> 0
        AND so_luong_sau = so_luong_truoc + so_luong_thay_doi),
    CONSTRAINT ck_lich_su_ton_kho_nghiep_vu
        CHECK ((loai_bien_dong = 'giu_hang' AND ma_don_hang IS NOT NULL AND so_luong_thay_doi < 0)
        OR (loai_bien_dong = 'tra_hang' AND ma_don_hang IS NOT NULL AND so_luong_thay_doi > 0)
        OR (loai_bien_dong = 'nhap_hang' AND ma_don_hang IS NULL AND so_luong_thay_doi > 0)
        OR (loai_bien_dong = 'dieu_chinh' AND ma_don_hang IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Kết thúc: 21 bảng, 27 ràng buộc FOREIGN KEY.
-- Các điều kiện liên bảng (tổng chi tiết đơn, trạng thái đơn,
-- quyền đánh giá, giữ/trả tồn, chống xử lý Webhook trùng, v.v.)
-- cần được triển khai bằng transaction ở tầng nghiệp vụ.
-- =============================================================
-- 3. BỔ SUNG RÀNG BUỘC (CONSTRAINTS)
-- Phần này chỉ THÊM ràng buộc, không sửa/xóa cột, khóa hay
-- ràng buộc nào ở phần 1-2. Chạy ngay sau khi tạo bảng (bảng rỗng).
-- Quy ước:
--   * "không rỗng" = CHAR_LENGTH(TRIM(cot)) > 0 (chặn chuỗi '' hoặc toàn dấu cách).
--   * REGEXP_LIKE(..., 'c') = so khớp phân biệt hoa/thường.
-- Lưu ý MySQL: CHECK không được dùng cột AUTO_INCREMENT và không
-- được dùng cột có FK ON DELETE CASCADE / SET NULL. Vì vậy các cột
-- như gio_hang.ma_nguoi_dung, lich_su_gui_mail.ma_nguoi_dung,
-- ma_nguoi_thuc_hien... không có CHECK riêng.
-- =============================================================

-- Bảng 01. nguoi_dung
ALTER TABLE nguoi_dung
    ADD CONSTRAINT ck_nguoi_dung_ho_ten
        CHECK (CHAR_LENGTH(TRIM(ho_ten)) > 0),
    ADD CONSTRAINT ck_nguoi_dung_email
        CHECK (REGEXP_LIKE(email, '^[^@[:space:]]+@[^@[:space:]]+[.][^@[:space:]]+$')),
    ADD CONSTRAINT ck_nguoi_dung_mat_khau
        CHECK (mat_khau IS NULL OR CHAR_LENGTH(TRIM(mat_khau)) > 0),
    ADD CONSTRAINT ck_nguoi_dung_so_dien_thoai
        CHECK (so_dien_thoai IS NULL OR REGEXP_LIKE(so_dien_thoai, '^[+]?[0-9]{9,15}$')),
    ADD CONSTRAINT ck_nguoi_dung_anh_dai_dien
        CHECK (anh_dai_dien IS NULL OR CHAR_LENGTH(TRIM(anh_dai_dien)) > 0),
    ADD CONSTRAINT ck_nguoi_dung_xac_thuc_email
        CHECK (thoi_gian_xac_thuc_email IS NULL OR thoi_gian_xac_thuc_email >= ngay_tao),
    ADD CONSTRAINT ck_nguoi_dung_ngay_cap_nhat
        CHECK (ngay_cap_nhat >= ngay_tao);

-- Bảng 02. tai_khoan_mang_xa_hoi
ALTER TABLE tai_khoan_mang_xa_hoi
    ADD CONSTRAINT ck_tai_khoan_mang_xa_hoi_ma_ncc
        CHECK (CHAR_LENGTH(TRIM(ma_nguoi_dung_nha_cung_cap)) > 0);

-- Bảng 03. dia_chi_nguoi_dung
ALTER TABLE dia_chi_nguoi_dung
    ADD CONSTRAINT ck_dia_chi_nguoi_dung_ten_nguoi_nhan
        CHECK (CHAR_LENGTH(TRIM(ten_nguoi_nhan)) > 0),
    ADD CONSTRAINT ck_dia_chi_nguoi_dung_so_dien_thoai
        CHECK (REGEXP_LIKE(so_dien_thoai_nhan, '^[+]?[0-9]{9,15}$')),
    ADD CONSTRAINT ck_dia_chi_nguoi_dung_dia_gioi
        CHECK (CHAR_LENGTH(TRIM(tinh_thanh)) > 0
        AND CHAR_LENGTH(TRIM(phuong_xa)) > 0
        AND (quan_huyen IS NULL OR CHAR_LENGTH(TRIM(quan_huyen)) > 0)),
    ADD CONSTRAINT ck_dia_chi_nguoi_dung_chi_tiet
        CHECK (CHAR_LENGTH(TRIM(dia_chi_chi_tiet)) > 0);

-- Bảng 04. thuong_hieu
ALTER TABLE thuong_hieu
    ADD CONSTRAINT ck_thuong_hieu_ten
        CHECK (CHAR_LENGTH(TRIM(ten_thuong_hieu)) > 0),
    ADD CONSTRAINT ck_thuong_hieu_duong_dan_tinh
        CHECK (REGEXP_LIKE(duong_dan_tinh, '^[a-z0-9]+(-[a-z0-9]+)*$', 'c')),
    ADD CONSTRAINT ck_thuong_hieu_quoc_gia
        CHECK (quoc_gia IS NULL OR CHAR_LENGTH(TRIM(quoc_gia)) > 0),
    ADD CONSTRAINT ck_thuong_hieu_logo
        CHECK (logo_url IS NULL OR CHAR_LENGTH(TRIM(logo_url)) > 0);

-- Bảng 05. danh_muc
-- Tên danh mục không trùng trong cùng một danh mục cha.
ALTER TABLE danh_muc
    ADD CONSTRAINT uq_danh_muc_cap_2
        UNIQUE (ma_danh_muc_cha, ten_danh_muc),
    ADD CONSTRAINT ck_danh_muc_ten
        CHECK (CHAR_LENGTH(TRIM(ten_danh_muc)) > 0),
    ADD CONSTRAINT ck_danh_muc_duong_dan_tinh
        CHECK (REGEXP_LIKE(duong_dan_tinh, '^[a-z0-9]+(-[a-z0-9]+)*$', 'c')),
    ADD CONSTRAINT ck_danh_muc_mo_ta
        CHECK (mo_ta IS NULL OR CHAR_LENGTH(TRIM(mo_ta)) > 0);

-- Bảng 06. san_pham
ALTER TABLE san_pham
    ADD CONSTRAINT ck_san_pham_ten
        CHECK (CHAR_LENGTH(TRIM(ten_san_pham)) > 0),
    ADD CONSTRAINT ck_san_pham_duong_dan_tinh
        CHECK (REGEXP_LIKE(duong_dan_tinh, '^[a-z0-9]+(-[a-z0-9]+)*$', 'c')),
    ADD CONSTRAINT ck_san_pham_mo_ta
        CHECK (mo_ta_chi_tiet IS NULL OR CHAR_LENGTH(TRIM(mo_ta_chi_tiet)) > 0),
    ADD CONSTRAINT ck_san_pham_thong_so
        CHECK (thong_so_ky_thuat IS NULL OR JSON_TYPE(thong_so_ky_thuat) = 'OBJECT'),
    ADD CONSTRAINT ck_san_pham_ngay_cap_nhat
        CHECK (ngay_cap_nhat >= ngay_tao);

-- Bảng 07. bien_the_san_pham
ALTER TABLE bien_the_san_pham
    ADD CONSTRAINT ck_bien_the_san_pham_sku
        CHECK (REGEXP_LIKE(ma_sku, '^[A-Za-z0-9][A-Za-z0-9._-]*$', 'c')),
    ADD CONSTRAINT ck_bien_the_san_pham_thuoc_tinh
        CHECK (CHAR_LENGTH(TRIM(mau_sac)) > 0
        AND CHAR_LENGTH(TRIM(kich_thuoc_khung)) > 0
        AND CHAR_LENGTH(TRIM(kich_thuoc_banh)) > 0),
    ADD CONSTRAINT ck_bien_the_san_pham_ngay_cap_nhat
        CHECK (ngay_cap_nhat >= ngay_tao);

-- Bảng 08. hinh_anh_san_pham
ALTER TABLE hinh_anh_san_pham
    ADD CONSTRAINT ck_hinh_anh_san_pham_duong_dan
        CHECK (CHAR_LENGTH(TRIM(duong_dan_anh)) > 0);

-- Bảng 11. chi_tiet_gio_hang: đã đủ ràng buộc (UNIQUE, FK, CHECK so_luong).
-- Bảng 10. gio_hang: đã đủ ràng buộc (UNIQUE ma_nguoi_dung, FK).

-- Bảng 12. don_hang
-- Ràng buộc mốc thời gian phải khớp với trạng thái đơn.
ALTER TABLE don_hang
    ADD CONSTRAINT ck_don_hang_ma_hien_thi
        CHECK (REGEXP_LIKE(ma_hien_thi_don_hang, '^[A-Za-z0-9_-]+$', 'c')),
    ADD CONSTRAINT ck_don_hang_khoa_yeu_cau
        CHECK (REGEXP_LIKE(khoa_yeu_cau_dat_hang, '^[^[:space:]]+$', 'c')),
    ADD CONSTRAINT ck_don_hang_ten_nguoi_nhan
        CHECK (CHAR_LENGTH(TRIM(ten_nguoi_nhan)) > 0),
    ADD CONSTRAINT ck_don_hang_so_dien_thoai
        CHECK (REGEXP_LIKE(so_dien_thoai_nhan, '^[+]?[0-9]{9,15}$')),
    ADD CONSTRAINT ck_don_hang_dia_chi
        CHECK (CHAR_LENGTH(TRIM(dia_chi_giao_hang)) > 0),
    ADD CONSTRAINT ck_don_hang_ghi_chu
        CHECK (ghi_chu IS NULL OR CHAR_LENGTH(TRIM(ghi_chu)) > 0),
    ADD CONSTRAINT ck_don_hang_ngay_cap_nhat
        CHECK (ngay_cap_nhat >= ngay_dat),
    ADD CONSTRAINT ck_don_hang_ngay_xac_nhan
        CHECK ((ngay_xac_nhan IS NULL OR ngay_xac_nhan >= ngay_dat)
        AND (trang_thai_don_hang NOT IN ('da_xac_nhan', 'dang_giao', 'da_giao')
             OR ngay_xac_nhan IS NOT NULL)
        AND (trang_thai_don_hang NOT IN ('cho_thanh_toan', 'cho_xac_nhan')
             OR ngay_xac_nhan IS NULL)),
    ADD CONSTRAINT ck_don_hang_ngay_giao_hang
        CHECK ((ngay_giao_hang IS NULL
                OR (ngay_xac_nhan IS NOT NULL AND ngay_giao_hang >= ngay_xac_nhan))
        AND (trang_thai_don_hang <> 'da_giao' OR ngay_giao_hang IS NOT NULL)
        AND (trang_thai_don_hang NOT IN ('cho_thanh_toan', 'cho_xac_nhan', 'da_xac_nhan')
             OR ngay_giao_hang IS NULL)),
    ADD CONSTRAINT ck_don_hang_thong_tin_huy
        CHECK ((ngay_huy IS NULL OR ngay_huy >= ngay_dat)
        AND (ly_do_huy IS NULL OR CHAR_LENGTH(TRIM(ly_do_huy)) > 0)
        AND (trang_thai_don_hang = 'da_huy'
             OR (ngay_huy IS NULL AND ly_do_huy IS NULL)));

-- Bảng 13. chi_tiet_don_hang
ALTER TABLE chi_tiet_don_hang
    ADD CONSTRAINT ck_chi_tiet_don_hang_snapshot
        CHECK (CHAR_LENGTH(TRIM(ma_sku_luc_mua)) > 0
        AND CHAR_LENGTH(TRIM(ten_san_pham_luc_mua)) > 0
        AND CHAR_LENGTH(TRIM(thong_tin_bien_the_luc_mua)) > 0);

-- Bảng 09. danh_gia
ALTER TABLE danh_gia
    ADD CONSTRAINT ck_danh_gia_noi_dung
        CHECK (noi_dung_danh_gia IS NULL OR CHAR_LENGTH(TRIM(noi_dung_danh_gia)) > 0);

-- Bảng 14. thanh_toan
-- Mã Stripe đúng tiền tố; giao dịch đã trả/hoàn tiền phải có thời điểm
-- thanh toán và PaymentIntent; trạng thái khác thì chưa có thời điểm thanh toán.
ALTER TABLE thanh_toan
    ADD CONSTRAINT ck_thanh_toan_khoa_yeu_cau
        CHECK (REGEXP_LIKE(khoa_yeu_cau, '^[^[:space:]]+$', 'c')),
    ADD CONSTRAINT ck_thanh_toan_ma_stripe
        CHECK ((ma_phien_stripe IS NULL
                OR REGEXP_LIKE(ma_phien_stripe, '^cs_[A-Za-z0-9_]+$', 'c'))
        AND (ma_payment_intent_stripe IS NULL
                OR REGEXP_LIKE(ma_payment_intent_stripe, '^pi_[A-Za-z0-9_]+$', 'c'))
        AND (ma_charge_stripe IS NULL
                OR REGEXP_LIKE(ma_charge_stripe, '^(ch|py)_[A-Za-z0-9_]+$', 'c'))),
    ADD CONSTRAINT ck_thanh_toan_thoi_gian_thanh_toan
        CHECK ((thoi_gian_thanh_toan IS NULL OR thoi_gian_thanh_toan >= ngay_tao)
        AND ((trang_thai_thanh_toan IN ('da_thanh_toan', 'hoan_tien'))
             = (thoi_gian_thanh_toan IS NOT NULL))),
    ADD CONSTRAINT ck_thanh_toan_da_thanh_toan
        CHECK (trang_thai_thanh_toan NOT IN ('da_thanh_toan', 'hoan_tien')
        OR ma_payment_intent_stripe IS NOT NULL),
    ADD CONSTRAINT ck_thanh_toan_thong_bao_loi
        CHECK (thong_bao_loi IS NULL OR CHAR_LENGTH(TRIM(thong_bao_loi)) > 0),
    ADD CONSTRAINT ck_thanh_toan_ngay_cap_nhat
        CHECK (ngay_cap_nhat >= ngay_tao);

-- Bảng 15. ma_xac_thuc
-- Hash SHA-256 dạng hex: đúng 64 ký tự 0-9, a-f.
ALTER TABLE ma_xac_thuc
    ADD CONSTRAINT ck_ma_xac_thuc_token_bam
        CHECK (REGEXP_LIKE(ma_token_bam, '^[0-9a-fA-F]{64}$', 'c'));

-- Bảng 16. lich_su_gui_mail
ALTER TABLE lich_su_gui_mail
    ADD CONSTRAINT ck_lich_su_gui_mail_email
        CHECK (REGEXP_LIKE(email_nguoi_nhan, '^[^@[:space:]]+@[^@[:space:]]+[.][^@[:space:]]+$')),
    ADD CONSTRAINT ck_lich_su_gui_mail_tieu_de
        CHECK (CHAR_LENGTH(TRIM(tieu_de)) > 0),
    ADD CONSTRAINT ck_lich_su_gui_mail_loai_mau
        CHECK (CHAR_LENGTH(TRIM(loai_mau_mail)) > 0),
    ADD CONSTRAINT ck_lich_su_gui_mail_loi
        CHECK ((trang_thai_gui = 'that_bai')
        = (thong_bao_loi IS NOT NULL AND CHAR_LENGTH(TRIM(thong_bao_loi)) > 0));

-- Bảng 17. phien_chat
ALTER TABLE phien_chat
    ADD CONSTRAINT ck_phien_chat_khach_vang_lai
        CHECK (ma_khach_vang_lai IS NULL OR CHAR_LENGTH(TRIM(ma_khach_vang_lai)) > 0),
    ADD CONSTRAINT ck_phien_chat_tieu_de
        CHECK (tieu_de_phien IS NULL OR CHAR_LENGTH(TRIM(tieu_de_phien)) > 0),
    ADD CONSTRAINT ck_phien_chat_ngay_cap_nhat
        CHECK (ngay_cap_nhat >= ngay_tao);

-- Bảng 18. tin_nhan_chat
ALTER TABLE tin_nhan_chat
    ADD CONSTRAINT ck_tin_nhan_chat_noi_dung
        CHECK (CHAR_LENGTH(TRIM(noi_dung)) > 0);

-- Bảng 19. su_kien_webhook_stripe
ALTER TABLE su_kien_webhook_stripe
    ADD CONSTRAINT ck_su_kien_webhook_stripe_ma_su_kien
        CHECK (REGEXP_LIKE(ma_su_kien_stripe, '^evt_[A-Za-z0-9_]+$', 'c')),
    ADD CONSTRAINT ck_su_kien_webhook_stripe_loai
        CHECK (REGEXP_LIKE(loai_su_kien, '^[a-z_]+([.][a-z_]+)+$', 'c')),
    ADD CONSTRAINT ck_su_kien_webhook_stripe_du_lieu
        CHECK (du_lieu_su_kien IS NULL OR JSON_TYPE(du_lieu_su_kien) = 'OBJECT'),
    ADD CONSTRAINT ck_su_kien_webhook_stripe_thoi_gian
        CHECK (ngay_xu_ly IS NULL OR ngay_xu_ly >= ngay_nhan),
    ADD CONSTRAINT ck_su_kien_webhook_stripe_ket_qua
        CHECK ((trang_thai_xu_ly <> 'da_xu_ly' OR so_lan_xu_ly >= 1)
        AND (trang_thai_xu_ly <> 'that_bai'
             OR (so_lan_xu_ly >= 1 AND thong_bao_loi IS NOT NULL
                 AND CHAR_LENGTH(TRIM(thong_bao_loi)) > 0)));

-- Bảng 20. lich_su_trang_thai_don_hang
-- Chỉ cho phép các bước chuyển trạng thái hợp lệ:
--   (tạo đơn) -> cho_thanh_toan -> cho_xac_nhan -> da_xac_nhan -> dang_giao -> da_giao
--   và hủy (da_huy) từ mọi trạng thái trước da_giao.
ALTER TABLE lich_su_trang_thai_don_hang
    ADD CONSTRAINT ck_lich_su_trang_thai_don_hang_buoc_chuyen
        CHECK ((trang_thai_cu IS NULL AND trang_thai_moi = 'cho_thanh_toan')
        OR (COALESCE(trang_thai_cu, '') = 'cho_thanh_toan' AND trang_thai_moi IN ('cho_xac_nhan', 'da_huy'))
        OR (COALESCE(trang_thai_cu, '') = 'cho_xac_nhan' AND trang_thai_moi IN ('da_xac_nhan', 'da_huy'))
        OR (COALESCE(trang_thai_cu, '') = 'da_xac_nhan' AND trang_thai_moi IN ('dang_giao', 'da_huy'))
        OR (COALESCE(trang_thai_cu, '') = 'dang_giao' AND trang_thai_moi IN ('da_giao', 'da_huy'))),
    ADD CONSTRAINT ck_lich_su_trang_thai_don_hang_ghi_chu
        CHECK (ghi_chu IS NULL OR CHAR_LENGTH(TRIM(ghi_chu)) > 0);

-- Bảng 21. lich_su_ton_kho
-- Điều chỉnh tồn thủ công bắt buộc ghi lý do.
ALTER TABLE lich_su_ton_kho
    ADD CONSTRAINT ck_lich_su_ton_kho_ghi_chu
        CHECK ((ghi_chu IS NULL OR CHAR_LENGTH(TRIM(ghi_chu)) > 0)
        AND (loai_bien_dong <> 'dieu_chinh' OR ghi_chu IS NOT NULL));

-- Kết thúc phần 3: bổ sung 1 UNIQUE và 63 CHECK; không thêm FOREIGN KEY
-- (27 FK ở phần 2 đã đủ cho mọi quan hệ giữa 21 bảng).
