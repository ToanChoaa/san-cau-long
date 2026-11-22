-- =====================================================================
-- PATCH 2026-11-22: khuyến mãi theo cơ sở
--
-- Thêm khuyen_mai.ma_co_so:
--   - NULL     : khuyến mãi TOÀN HỆ THỐNG (chỉ ADMIN tạo/sửa/tắt).
--   - có giá trị: khuyến mãi RIÊNG của cơ sở đó (OWNER cơ sở đó sửa được).
--
-- ON DELETE RESTRICT (mặc định) - cố ý KHÔNG dùng SET NULL:
--   nếu xóa cơ sở mà SET NULL thì khuyến mãi riêng sẽ "biến" thành
--   khuyến mãi toàn hệ thống, áp dụng cho mọi cơ sở. (Thực tế cơ sở không
--   bị xóa cứng, chỉ tắt dang_hoat_dong.)
--
-- Mã code: trước đây UNIQUE(ma_code). Giờ hai cơ sở được dùng cùng tên mã
-- => UNIQUE(ma_co_so, ma_code). MySQL coi các NULL là khác nhau nên UNIQUE
-- này KHÔNG chặn 2 mã toàn hệ thống trùng nhau, và cũng không chặn "mã
-- toàn hệ thống trùng mã của cơ sở". Hai việc đó do ứng dụng kiểm tra
-- (FormRequest + kiểm tra lại trong transaction).
-- Giữ thêm INDEX thường trên ma_code để tra mã nhanh khi khách nhập mã.
--
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel. 3 khuyến mãi đang có giữ nguyên NULL.
-- =====================================================================
USE quan_ly_san_cau_long;

ALTER TABLE khuyen_mai
    ADD COLUMN ma_co_so BIGINT UNSIGNED NULL AFTER ma_code,
    DROP INDEX ma_code,
    ADD UNIQUE KEY uq_khuyen_mai_co_so_code (ma_co_so, ma_code),
    ADD INDEX idx_khuyen_mai_ma_code (ma_code),
    ADD CONSTRAINT fk_khuyen_mai_co_so
        FOREIGN KEY (ma_co_so)
        REFERENCES co_so_san(ma_co_so);
