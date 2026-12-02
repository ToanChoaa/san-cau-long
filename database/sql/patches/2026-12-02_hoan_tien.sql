-- =====================================================================
-- PATCH 2026-12-02: bảng hoan_tien (ghi nhận hoàn tiền cho khách)
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel.
-- =====================================================================
USE quan_ly_san_cau_long;

-- =====================================================================
-- 19. HOÀN TIỀN (thêm 2026-12-02)
--
-- Chính sách: đơn bị HỦY hoặc HẾT HẠN thì toàn bộ tiền khách đã trả
-- (kể cả tiền cọc, kể cả tiền khách chuyển khoản sau khi đơn đã hết hạn)
-- phải được hoàn lại cho khách. Mỗi lần hoàn là 1 dòng ở đây.
--   Tiền phải hoàn = SUM(thanh_toan DA_THANH_TOAN) - SUM(hoan_tien) của đơn.
-- Doanh thu không tính tiền của đơn DA_HUY / HET_HAN.
-- =====================================================================
CREATE TABLE hoan_tien (
    ma_hoan_tien BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    ma_don_dat BIGINT UNSIGNED NOT NULL,

    so_tien DECIMAL(12,2) NOT NULL,
    phuong_thuc ENUM('TIEN_MAT','CHUYEN_KHOAN') NOT NULL,

    ma_giao_dich VARCHAR(100) NULL,

    -- Tài khoản / người nhận tiền hoàn (khách chưa lưu số tài khoản trong hệ thống).
    tai_khoan_nhan VARCHAR(255) NULL,
    ghi_chu VARCHAR(500) NULL,

    ma_nguoi_thuc_hien BIGINT UNSIGNED NULL,
    thoi_gian_hoan DATETIME NOT NULL,

    ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_hoan_tien_don
        FOREIGN KEY (ma_don_dat)
        REFERENCES don_dat_san(ma_don_dat)
        ON DELETE CASCADE,

    CONSTRAINT fk_hoan_tien_nguoi_thuc_hien
        FOREIGN KEY (ma_nguoi_thuc_hien)
        REFERENCES nguoi_dung(ma_nguoi_dung)
        ON DELETE SET NULL,

    CONSTRAINT ck_hoan_tien_so_tien
        CHECK (so_tien > 0),

    INDEX idx_hoan_tien_don (ma_don_dat),
    INDEX idx_hoan_tien_thoi_gian (thoi_gian_hoan)
) ENGINE=InnoDB;
