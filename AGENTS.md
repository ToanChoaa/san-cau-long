<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

# Quy tắc dự án: Web quản lý sân cầu lông

## Database
- Database MySQL 8 ĐÃ TỒN TẠI, schema nằm ở file database/QuanLyDatSanCauLong_FINAL_MySQL.sql
- TUYỆT ĐỐI KHÔNG tạo migration để tạo/sửa bảng, KHÔNG chạy migrate:fresh
- Mọi thay đổi schema phải hỏi tôi trước
- Khóa chính không phải `id` mà là `ma_...` (vd: ma_nguoi_dung, ma_don_dat)
- Không dùng created_at/updated_at; dùng ngay_tao / ngay_cap_nhat
- Mỗi Eloquent Model phải khai báo $table, $primaryKey, $timestamps,
  và const CREATED_AT / UPDATED_AT cho đúng tên cột

## Xác thực
- Bảng nguoi_dung dùng cột mat_khau_hash thay cho password
- Override getAuthPassword() trong model; phân quyền theo vai_tro.ma_code
  (ADMIN, OWNER, STAFF, CUSTOMER)

## Nghiệp vụ đặt sân (chống double-booking)
- Khi làm luồng đặt sân phải kiểm tra co_so_san.dang_hoat_dong và san.trang_thai
- Trước khi đổi sân sang TAM_KHOA/NGUNG_HOAT_DONG phải kiểm tra các đơn đặt sắp tới của sân đó
- Giờ đặt làm tròn bước 30 phút
- Đặt sân phải dùng DB::transaction + khóa dòng lich_san_ngay bằng lockForUpdate(),
  khóa theo thứ tự ma_san, ngay để tránh deadlock
- Giá được tính bằng stored procedure sp_tinh_gia_chi_tiet_dat_san,
  huỷ đơn dùng sp_huy_don_dat_san, giải phóng giữ chỗ dùng sp_giai_phong_giu_cho_het_han
  -> gọi bằng DB::statement('CALL ...'), không viết lại logic bằng PHP

## Quy ước code
- Laravel + Blade + Tailwind (hoặc Bootstrap), giao diện tiếng Việt
- Dùng Form Request để validate, Service class cho logic đặt sân
- Mỗi lần xong một phần: giải thích ngắn bằng tiếng Việt cho người mới học

## Việc cần làm trước khi đưa lên mạng
- Cần xác minh OTP hoặc nhân viên xác nhận trước khi cho kích hoạt tài khoản qua số điện thoại.
- Đổi toàn bộ mật khẩu mẫu (như 123456) sang mật khẩu mạnh và an toàn.