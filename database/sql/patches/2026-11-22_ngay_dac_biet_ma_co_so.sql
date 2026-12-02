-- =====================================================================
-- PATCH 2026-11-22: ngày đặc biệt theo cơ sở
--
-- 1) Bảng ngay_dac_biet:
--    - Khóa chính cũ là cột `ngay` (mỗi ngày chỉ 1 dòng cho cả hệ thống) -> đổi sang
--      khóa thay thế ma_ngay_dac_biet (tự tăng).
--    - Thêm ma_co_so (NULL = ngày chung cho mọi cơ sở, chỉ ADMIN sửa;
--      có giá trị = ngày riêng của cơ sở đó).
--    - UNIQUE(ma_co_so, ngay): một cơ sở không khai báo trùng ngày. MySQL coi NULL là
--      khác nhau nên ngày CHUNG trùng nhau do ứng dụng chặn.
--    - ON DELETE RESTRICT (cố ý không SET NULL: tránh ngày riêng biến thành ngày chung).
--    - 8 dòng hiện có giữ nguyên ma_co_so = NULL (ngày chung).
--
-- 2) Procedure sp_tinh_gia_chi_tiet_dat_san: khi xác định NGAY_LE, tìm dòng RIÊNG của
--    cơ sở trước, không có mới dùng dòng CHUNG. Cơ sở có thể "ghi đè" ngày chung bằng
--    dòng riêng ap_dung_gia_ngay_le = FALSE. Phần còn lại của procedure KHÔNG đổi.
--
-- Chạy trên DB dev:  mysql -uroot quan_ly_san_cau_long < file_này.sql
-- KHÔNG dùng migration của Laravel.
-- =====================================================================
USE quan_ly_san_cau_long;

ALTER TABLE ngay_dac_biet
    ADD COLUMN ma_ngay_dac_biet BIGINT UNSIGNED NOT NULL AUTO_INCREMENT FIRST,
    ADD COLUMN ma_co_so BIGINT UNSIGNED NULL AFTER ma_ngay_dac_biet,
    DROP PRIMARY KEY,
    ADD PRIMARY KEY (ma_ngay_dac_biet),
    ADD UNIQUE KEY uq_ngay_dac_biet_co_so_ngay (ma_co_so, ngay),
    ADD INDEX idx_ngay_dac_biet_ngay (ngay),
    ADD CONSTRAINT fk_ngay_dac_biet_co_so
        FOREIGN KEY (ma_co_so)
        REFERENCES co_so_san(ma_co_so);

DROP PROCEDURE IF EXISTS sp_tinh_gia_chi_tiet_dat_san;

DELIMITER $$

CREATE PROCEDURE sp_tinh_gia_chi_tiet_dat_san(
    IN p_ma_chi_tiet BIGINT UNSIGNED
)
BEGIN
    DECLARE v_ma_san BIGINT UNSIGNED;
    DECLARE v_ngay_choi DATE;
    DECLARE v_gio_bat_dau TIME;
    DECLARE v_gio_ket_thuc TIME;
    DECLARE v_loai_khach VARCHAR(20);
    DECLARE v_loai_ngay VARCHAR(20);
    DECLARE v_ma_co_so BIGINT UNSIGNED;
    DECLARE v_ap_dung_gia_le TINYINT DEFAULT 0;

    DECLARE v_tong_phut INT DEFAULT 0;
    DECLARE v_phut_da_phu INT DEFAULT 0;
    DECLARE v_tong_tien DECIMAL(12,2) DEFAULT 0;

    DECLARE v_done INT DEFAULT 0;

    DECLARE v_ma_gia BIGINT UNSIGNED;
    DECLARE v_gia_start TIME;
    DECLARE v_gia_end TIME;
    DECLARE v_gia_moi_gio DECIMAL(12,2);

    DECLARE v_seg_start TIME;
    DECLARE v_seg_end TIME;
    DECLARE v_seg_phut INT;
    DECLARE v_seg_tien DECIMAL(12,2);

    DECLARE cur_gia CURSOR FOR
        SELECT
            bg.ma_gia,
            bg.gio_bat_dau,
            bg.gio_ket_thuc,
            bg.gia_moi_gio
        FROM bang_gia_san bg
        WHERE bg.ma_san = v_ma_san
          AND bg.loai_ngay = v_loai_ngay
          AND bg.loai_khach = v_loai_khach
          AND bg.dang_hoat_dong = TRUE

          AND (bg.tu_ngay IS NULL OR bg.tu_ngay <= v_ngay_choi)
          AND (bg.den_ngay IS NULL OR bg.den_ngay >= v_ngay_choi)

          AND bg.gio_bat_dau < v_gio_ket_thuc
          AND bg.gio_ket_thuc > v_gio_bat_dau

        ORDER BY bg.gio_bat_dau;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

    SELECT
        ct.ma_san,
        ct.ngay_choi,
        ct.gio_bat_dau,
        ct.gio_ket_thuc,
        d.loai_khach_ap_dung
    INTO
        v_ma_san,
        v_ngay_choi,
        v_gio_bat_dau,
        v_gio_ket_thuc,
        v_loai_khach
    FROM chi_tiet_dat_san ct
    JOIN don_dat_san d
      ON d.ma_don_dat = ct.ma_don_dat
    WHERE ct.ma_chi_tiet = p_ma_chi_tiet;

    IF v_ma_san IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Khong tim thay chi tiet dat san';
    END IF;

    -- Ngày đặc biệt: lấy dòng RIÊNG của cơ sở trước, không có thì lấy dòng CHUNG (ma_co_so NULL).
    -- Dùng SET ... = (subquery) thay vì SELECT ... INTO để không kích hoạt
    -- CONTINUE HANDLER FOR NOT FOUND (handler đó sẽ làm vòng đọc bảng giá thoát ngay).
    SET v_ma_co_so = (SELECT s.ma_co_so FROM san s WHERE s.ma_san = v_ma_san);

    SET v_ap_dung_gia_le = COALESCE((
        SELECT nd.ap_dung_gia_ngay_le
        FROM ngay_dac_biet nd
        WHERE nd.ngay = v_ngay_choi
          AND nd.dang_hoat_dong = TRUE
          AND (nd.ma_co_so IS NULL OR nd.ma_co_so = v_ma_co_so)
        ORDER BY (nd.ma_co_so IS NULL) ASC
        LIMIT 1
    ), 0);

    IF v_ap_dung_gia_le = 1 THEN
        SET v_loai_ngay = 'NGAY_LE';
    ELSEIF DAYOFWEEK(v_ngay_choi) IN (1, 7) THEN
        SET v_loai_ngay = 'CUOI_TUAN';
    ELSE
        SET v_loai_ngay = 'NGAY_THUONG';
    END IF;

    SET v_tong_phut =
        TIME_TO_SEC(TIMEDIFF(v_gio_ket_thuc, v_gio_bat_dau)) DIV 60;

    DELETE FROM chi_tiet_gia_dat_san
    WHERE ma_chi_tiet = p_ma_chi_tiet;

    OPEN cur_gia;

    read_loop: LOOP
        FETCH cur_gia
        INTO v_ma_gia, v_gia_start, v_gia_end, v_gia_moi_gio;

        IF v_done = 1 THEN
            LEAVE read_loop;
        END IF;

        SET v_seg_start = GREATEST(v_gio_bat_dau, v_gia_start);
        SET v_seg_end = LEAST(v_gio_ket_thuc, v_gia_end);

        SET v_seg_phut =
            TIME_TO_SEC(TIMEDIFF(v_seg_end, v_seg_start)) DIV 60;

        IF v_seg_phut > 0 THEN
            SET v_seg_tien =
                ROUND((v_seg_phut / 60.0) * v_gia_moi_gio, 2);

            INSERT INTO chi_tiet_gia_dat_san (
                ma_chi_tiet,
                ma_gia,
                loai_ngay_ap_dung,
                loai_khach_ap_dung,
                gio_bat_dau,
                gio_ket_thuc,
                so_phut,
                gia_moi_gio,
                thanh_tien
            )
            VALUES (
                p_ma_chi_tiet,
                v_ma_gia,
                v_loai_ngay,
                v_loai_khach,
                v_seg_start,
                v_seg_end,
                v_seg_phut,
                v_gia_moi_gio,
                v_seg_tien
            );

            SET v_phut_da_phu = v_phut_da_phu + v_seg_phut;
            SET v_tong_tien = v_tong_tien + v_seg_tien;
        END IF;
    END LOOP;

    CLOSE cur_gia;

    IF v_phut_da_phu <> v_tong_phut THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'Bang gia khong phu day du khoang thoi gian booking';
    END IF;

    UPDATE chi_tiet_dat_san
    SET tien_san = v_tong_tien
    WHERE ma_chi_tiet = p_ma_chi_tiet;
END$$

DELIMITER ;
