-- =====================================================================
-- PATCH 2026-11-22: gắn nhân viên (STAFF) với cơ sở sân
--
-- Thêm nguoi_dung.ma_co_so:
--   - NULL  : không gắn cơ sở nào (ADMIN, OWNER, CUSTOMER, hoặc STAFF chưa được phân).
--   - có giá trị: STAFF làm việc tại cơ sở đó.
--
-- ON DELETE SET NULL: nếu một cơ sở bị xóa thì tài khoản nhân viên VẪN CÒN
-- (chỉ mất liên kết chi nhánh), không xóa lây tài khoản người dùng.
-- (Thực tế cơ sở không bị xóa cứng, chỉ tắt dang_hoat_dong.)
--
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel.
-- =====================================================================
USE quan_ly_san_cau_long;

ALTER TABLE nguoi_dung
    ADD COLUMN ma_co_so BIGINT UNSIGNED NULL AFTER ma_nguoi_tao,
    ADD INDEX idx_nguoi_dung_co_so (ma_co_so),
    ADD CONSTRAINT fk_nguoi_dung_co_so
        FOREIGN KEY (ma_co_so)
        REFERENCES co_so_san(ma_co_so)
        ON DELETE SET NULL;
