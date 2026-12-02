-- =====================================================================
-- PATCH 2026-12-02: lịch đặt cố định hàng tuần, đóng tiền theo tháng
--
-- Quyết định của người dùng (phương án C):
--   - Mỗi THÁNG của một lịch cố định là MỘT đơn đặt sân bình thường (don_dat_san), dùng lại
--     luồng giữ chỗ / thanh toán (cọc 50%) / hủy / hoàn tiền / doanh thu đã có.
--   - 7 ngày trước khi hết tháng, hệ thống tự tạo đơn tháng sau ở trạng thái GIU_CHO,
--     hạn đóng tiền = hết ngày cuối tháng hiện tại. Không đóng => đơn HET_HAN, sân trả lại.
--
-- 1) lich_dat_co_dinh: một dòng chỉ lưu được MỘT thứ (thu_trong_tuan) -> đổi sang
--    cac_thu SET('1'..'7') để lưu nhiều thứ (vd '1,3,5' = Thứ Hai, Tư, Sáu). Bảng đang trống.
-- 2) don_dat_san: ma_lich_co_dinh + ky_lich_co_dinh (ngày 1 của tháng). Mỗi lịch chỉ có
--    1 đơn cho mỗi tháng (UNIQUE) => lệnh tự gia hạn không bao giờ tạo trùng.
--
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel.
-- =====================================================================
USE quan_ly_san_cau_long;

ALTER TABLE lich_dat_co_dinh DROP CHECK ck_lich_co_dinh_thu;

ALTER TABLE lich_dat_co_dinh
    DROP INDEX idx_lich_co_dinh_tra_cuu,
    DROP COLUMN thu_trong_tuan,
    ADD COLUMN cac_thu SET('1','2','3','4','5','6','7') NOT NULL AFTER ma_san,
    ADD INDEX idx_lich_co_dinh_tra_cuu (ma_san, trang_thai, tu_ngay, den_ngay);

ALTER TABLE don_dat_san
    ADD COLUMN ma_lich_co_dinh BIGINT UNSIGNED NULL AFTER ma_khuyen_mai,
    ADD COLUMN ky_lich_co_dinh DATE NULL AFTER ma_lich_co_dinh,
    ADD CONSTRAINT fk_don_dat_lich_co_dinh
        FOREIGN KEY (ma_lich_co_dinh)
        REFERENCES lich_dat_co_dinh(ma_lich_co_dinh)
        ON DELETE SET NULL,
    ADD CONSTRAINT uq_don_dat_lich_ky UNIQUE (ma_lich_co_dinh, ky_lich_co_dinh);
