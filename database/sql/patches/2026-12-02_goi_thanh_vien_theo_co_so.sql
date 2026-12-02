-- =====================================================================
-- PATCH 2026-12-02: gói thành viên theo cơ sở
--
-- Quyết định của người dùng: mỗi cơ sở có gói thành viên riêng, mua tối thiểu 1 tháng,
-- và chỉ được giá thành viên khi đặt sân trước giờ chơi ít nhất 8 tiếng.
--
-- 1) goi_thanh_vien.ma_co_so (bắt buộc, FK co_so_san, ON DELETE RESTRICT).
--    Gói đang có được gán cho cơ sở có mã nhỏ nhất.
-- 2) so_ngay_dat_truoc_toi_thieu (ngày) -> so_gio_dat_truoc_toi_thieu (giờ, mặc định 8).
-- 3) Mã gói chỉ cần duy nhất trong từng cơ sở: UNIQUE(ma_code) -> UNIQUE(ma_co_so, ma_code).
--
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel.
-- =====================================================================
USE quan_ly_san_cau_long;

ALTER TABLE goi_thanh_vien
    ADD COLUMN ma_co_so BIGINT UNSIGNED NULL AFTER ma_goi,
    ADD COLUMN so_gio_dat_truoc_toi_thieu INT UNSIGNED NOT NULL DEFAULT 8 AFTER phi_hang_thang;

UPDATE goi_thanh_vien
SET ma_co_so = (SELECT MIN(ma_co_so) FROM co_so_san)
WHERE ma_co_so IS NULL;

ALTER TABLE goi_thanh_vien
    MODIFY ma_co_so BIGINT UNSIGNED NOT NULL,
    DROP COLUMN so_ngay_dat_truoc_toi_thieu,
    DROP INDEX ma_code,
    ADD UNIQUE KEY uq_goi_thanh_vien_co_so_code (ma_co_so, ma_code),
    ADD CONSTRAINT fk_goi_thanh_vien_co_so
        FOREIGN KEY (ma_co_so)
        REFERENCES co_so_san(ma_co_so);
