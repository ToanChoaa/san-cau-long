<?php

use App\Http\Controllers\Auth\DangKyController;
use App\Http\Controllers\Auth\DangNhapController;
use App\Http\Controllers\KhachHang\DatSanController as KhachDatSanController;
use App\Http\Controllers\KhachHang\DonCuaToiController;
use App\Http\Controllers\KhachHang\ThanhVienController;
use App\Http\Controllers\QuanTri\BaoCaoDoanhThuController;
use App\Http\Controllers\QuanTri\DangKyThanhVienController;
use App\Http\Controllers\QuanTri\DatSanQuayController;
use App\Http\Controllers\QuanTri\DonDatSanController;
use App\Http\Controllers\QuanTri\GoiThanhVienController;
use App\Http\Controllers\QuanTri\LichCoDinhController;
use App\Http\Controllers\QuanTri\LichKhoaSanController;
use App\Http\Controllers\QuanTri\XacNhanTaiKhoanController;
use App\Http\Controllers\TaiKhoanController;
use Illuminate\Support\Facades\Route;

// Trang chủ
Route::get('/', function () {
    return view('trang-chu');
})->name('trang-chu');

// Xác thực tài khoản
Route::get('/dang-nhap', [DangNhapController::class, 'hienForm'])
    ->middleware('guest')
    ->name('dang-nhap');

Route::post('/dang-nhap', [DangNhapController::class, 'xuLy'])
    ->middleware('throttle:5,1')
    ->name('dang-nhap.xu-ly');

Route::get('/dang-ky', [DangKyController::class, 'hienForm'])
    ->middleware('guest')
    ->name('dang-ky');

Route::post('/dang-ky', [DangKyController::class, 'xuLy'])
    ->middleware('throttle:5,1')
    ->name('dang-ky.xu-ly');

Route::post('/dang-xuat', [DangNhapController::class, 'dangXuat'])
    ->middleware('auth')
    ->name('dang-xuat');

use App\Http\Controllers\QuanTri\BangGiaController;
use App\Http\Controllers\QuanTri\CoSoSanController;
use App\Http\Controllers\QuanTri\KhuyenMaiController;
use App\Http\Controllers\QuanTri\NgayDacBietController;
use App\Http\Controllers\QuanTri\SanController;

// Khu vực Quản trị
Route::middleware(['auth'])->prefix('quan-tri')->name('quan-tri.')->group(function () {
    Route::get('/', function () {
        return view('quan-tri.dashboard');
    })->middleware('vai_tro:ADMIN,OWNER,STAFF')->name('dashboard');

    // Quản lý cơ sở sân
    Route::prefix('co-so')->name('co-so.')->group(function () {
        // Nhóm thêm, sửa, đổi trạng thái (ADMIN, OWNER)
        Route::middleware('vai_tro:ADMIN,OWNER')->group(function () {
            Route::get('/them-moi', [CoSoSanController::class, 'create'])->name('create');
            Route::post('/', [CoSoSanController::class, 'store'])->name('store');
            Route::get('/{coSo}/chinh-sua', [CoSoSanController::class, 'edit'])->whereNumber('coSo')->name('edit');
            Route::put('/{coSo}', [CoSoSanController::class, 'update'])->whereNumber('coSo')->name('update');
            Route::delete('/{coSo}', [CoSoSanController::class, 'destroy'])->whereNumber('coSo')->name('destroy');
        });

        // Nhóm xem danh sách và chi tiết (ADMIN, OWNER, STAFF)
        Route::middleware('vai_tro:ADMIN,OWNER,STAFF')->group(function () {
            Route::get('/', [CoSoSanController::class, 'index'])->name('index');
            Route::get('/{coSo}', [CoSoSanController::class, 'show'])->whereNumber('coSo')->name('show');
        });
    });

    // Quản lý sân lồng theo cơ sở
    Route::prefix('co-so/{coSo}/san')->name('san.')->whereNumber('coSo')->group(function () {
        // Nhóm thêm, sửa, đổi trạng thái (ADMIN, OWNER)
        Route::middleware('vai_tro:ADMIN,OWNER')->group(function () {
            Route::get('/them-moi', [SanController::class, 'create'])->name('create');
            Route::post('/', [SanController::class, 'store'])->name('store');
            Route::get('/{san}/chinh-sua', [SanController::class, 'edit'])->whereNumber('san')->name('edit');
            Route::put('/{san}', [SanController::class, 'update'])->whereNumber('san')->name('update');
            Route::delete('/{san}', [SanController::class, 'destroy'])->whereNumber('san')->name('destroy');
        });

        // Nhóm xem danh sách và chi tiết (ADMIN, OWNER, STAFF)
        Route::middleware('vai_tro:ADMIN,OWNER,STAFF')->group(function () {
            Route::get('/', [SanController::class, 'index'])->name('index');
            Route::get('/{san}', [SanController::class, 'show'])->whereNumber('san')->name('show');
        });
    });

    // Bảng giá sân lồng theo cơ sở và sân
    Route::prefix('co-so/{coSo}/san/{san}/bang-gia')
        ->name('bang-gia.')
        ->whereNumber('coSo')
        ->whereNumber('san')
        ->group(function () {
            // Nhóm thêm, sửa, đổi trạng thái (ADMIN, OWNER)
            Route::middleware('vai_tro:ADMIN,OWNER')->group(function () {
                Route::get('/them-moi', [BangGiaController::class, 'create'])->name('create');
                Route::post('/', [BangGiaController::class, 'store'])->name('store');
                Route::get('/{bangGia}/chinh-sua', [BangGiaController::class, 'edit'])->whereNumber('bangGia')->name('edit');
                Route::put('/{bangGia}', [BangGiaController::class, 'update'])->whereNumber('bangGia')->name('update');
                Route::delete('/{bangGia}', [BangGiaController::class, 'destroy'])->whereNumber('bangGia')->name('destroy');
            });

            // Nhóm xem danh sách (ADMIN, OWNER, STAFF)
            Route::middleware('vai_tro:ADMIN,OWNER,STAFF')->group(function () {
                Route::get('/', [BangGiaController::class, 'index'])->name('index');
            });
        });

    // Quản lý ngày đặc biệt
    Route::prefix('ngay-dac-biet')->name('ngay-dac-biet.')->group(function () {
        // Nhóm thêm, sửa, xóa (ADMIN, OWNER)
        Route::middleware('vai_tro:ADMIN,OWNER')->group(function () {
            Route::get('/them-moi', [NgayDacBietController::class, 'create'])->name('create');
            Route::post('/', [NgayDacBietController::class, 'store'])->name('store');
            Route::get('/{ngayDacBiet}/chinh-sua', [NgayDacBietController::class, 'edit'])->whereNumber('ngayDacBiet')->name('edit');
            Route::put('/{ngayDacBiet}', [NgayDacBietController::class, 'update'])->whereNumber('ngayDacBiet')->name('update');
            Route::delete('/{ngayDacBiet}', [NgayDacBietController::class, 'destroy'])->whereNumber('ngayDacBiet')->name('destroy');
        });

        // Nhóm xem danh sách và chi tiết (ADMIN, OWNER, STAFF)
        Route::middleware('vai_tro:ADMIN,OWNER,STAFF')->group(function () {
            Route::get('/', [NgayDacBietController::class, 'index'])->name('index');
            Route::get('/{ngayDacBiet}', [NgayDacBietController::class, 'show'])->whereNumber('ngayDacBiet')->name('show');
        });
    });

    // Quản lý khuyến mãi
    Route::prefix('khuyen-mai')->name('khuyen-mai.')->group(function () {
        // Nhóm thêm, sửa, đổi trạng thái (ADMIN, OWNER)
        Route::middleware('vai_tro:ADMIN,OWNER')->group(function () {
            Route::get('/them-moi', [KhuyenMaiController::class, 'create'])->name('create');
            Route::post('/', [KhuyenMaiController::class, 'store'])->name('store');
            Route::get('/{khuyenMai}/chinh-sua', [KhuyenMaiController::class, 'edit'])->whereNumber('khuyenMai')->name('edit');
            Route::put('/{khuyenMai}', [KhuyenMaiController::class, 'update'])->whereNumber('khuyenMai')->name('update');
            Route::delete('/{khuyenMai}', [KhuyenMaiController::class, 'destroy'])->whereNumber('khuyenMai')->name('destroy');
        });

        // Nhóm xem danh sách và chi tiết (ADMIN, OWNER, STAFF)
        Route::middleware('vai_tro:ADMIN,OWNER,STAFF')->group(function () {
            Route::get('/', [KhuyenMaiController::class, 'index'])->name('index');
            Route::get('/{khuyenMai}', [KhuyenMaiController::class, 'show'])->whereNumber('khuyenMai')->name('show');
        });
    });

    // Đơn đặt sân: xem, xác nhận đã nhận tiền (kể cả tiền cọc), hủy (ADMIN, OWNER, STAFF - giới hạn theo cơ sở)
    Route::prefix('don-dat-san')->name('don-dat-san.')->middleware('vai_tro:ADMIN,OWNER,STAFF')->group(function () {
        Route::get('/', [DonDatSanController::class, 'index'])->name('index');
        Route::get('/{don}', [DonDatSanController::class, 'show'])->whereNumber('don')->name('show');
        Route::post('/{don}/xac-nhan-thanh-toan', [DonDatSanController::class, 'xacNhanThanhToan'])->whereNumber('don')->name('xac-nhan-thanh-toan');
        Route::post('/{don}/huy', [DonDatSanController::class, 'huy'])->whereNumber('don')->name('huy');
        Route::post('/{don}/hoan-tien', [DonDatSanController::class, 'hoanTien'])->whereNumber('don')->name('hoan-tien');
        Route::post('/{don}/ghi-nhan-tien-sau-huy', [DonDatSanController::class, 'ghiNhanTienSauHuy'])->whereNumber('don')->name('ghi-nhan-tien-sau-huy');
        Route::post('/{don}/nhan-san', [DonDatSanController::class, 'nhanSan'])->whereNumber('don')->name('nhan-san');
        Route::post('/{don}/hoan-thanh', [DonDatSanController::class, 'hoanThanh'])->whereNumber('don')->name('hoan-thanh');
    });

    // Báo cáo doanh thu (ADMIN: mọi cơ sở, OWNER: cơ sở mình)
    Route::get('/bao-cao-doanh-thu', [BaoCaoDoanhThuController::class, 'index'])
        ->middleware('vai_tro:ADMIN,OWNER')
        ->name('bao-cao-doanh-thu.index');

    // Đặt sân tại quầy (ADMIN, OWNER, STAFF - giới hạn cơ sở được quản lý)
    Route::prefix('dat-san-quay')->name('dat-san-quay.')->middleware('vai_tro:ADMIN,OWNER,STAFF')->group(function () {
        Route::get('/', [DatSanQuayController::class, 'index'])->name('index');
        Route::post('/', [DatSanQuayController::class, 'store'])->name('store');
    });

    // Lịch cố định hàng tuần, đóng tiền theo tháng (ADMIN, OWNER, STAFF của cơ sở)
    Route::prefix('lich-co-dinh')->name('lich-co-dinh.')->middleware('vai_tro:ADMIN,OWNER,STAFF')->group(function () {
        Route::get('/', [LichCoDinhController::class, 'index'])->name('index');
        Route::post('/', [LichCoDinhController::class, 'store'])->name('store');
        Route::post('/{lichCoDinh}/dung', [LichCoDinhController::class, 'dung'])->whereNumber('lichCoDinh')->name('dung');
    });

    // Gói thành viên theo cơ sở: STAFF xem, ADMIN / OWNER tạo và sửa
    Route::prefix('goi-thanh-vien')->name('goi-thanh-vien.')->group(function () {
        Route::get('/', [GoiThanhVienController::class, 'index'])->middleware('vai_tro:ADMIN,OWNER,STAFF')->name('index');
        Route::middleware('vai_tro:ADMIN,OWNER')->group(function () {
            Route::post('/', [GoiThanhVienController::class, 'store'])->name('store');
            Route::get('/{goiThanhVien}/chinh-sua', [GoiThanhVienController::class, 'edit'])->whereNumber('goiThanhVien')->name('edit');
            Route::put('/{goiThanhVien}', [GoiThanhVienController::class, 'update'])->whereNumber('goiThanhVien')->name('update');
            Route::post('/{goiThanhVien}/doi-trang-thai', [GoiThanhVienController::class, 'doiTrangThai'])->whereNumber('goiThanhVien')->name('doi-trang-thai');
        });
    });

    // Đăng ký thành viên: đăng ký hộ tại quầy, xác nhận thu phí, hủy (ADMIN, OWNER, STAFF)
    Route::prefix('dang-ky-thanh-vien')->name('dang-ky-thanh-vien.')->middleware('vai_tro:ADMIN,OWNER,STAFF')->group(function () {
        Route::get('/', [DangKyThanhVienController::class, 'index'])->name('index');
        Route::post('/', [DangKyThanhVienController::class, 'store'])->name('store');
        Route::post('/{dangKy}/xac-nhan', [DangKyThanhVienController::class, 'xacNhan'])->whereNumber('dangKy')->name('xac-nhan');
        Route::post('/{dangKy}/huy', [DangKyThanhVienController::class, 'huy'])->whereNumber('dangKy')->name('huy');
    });

    // Xác nhận tài khoản khách thay OTP (ADMIN, OWNER, STAFF)
    Route::prefix('xac-nhan-tai-khoan')->name('xac-nhan-tai-khoan.')->middleware('vai_tro:ADMIN,OWNER,STAFF')->group(function () {
        Route::get('/', [XacNhanTaiKhoanController::class, 'index'])->name('index');
        Route::post('/{nguoiDung}/xac-nhan', [XacNhanTaiKhoanController::class, 'xacNhan'])->whereNumber('nguoiDung')->name('xac-nhan');
        Route::post('/{nguoiDung}/tu-choi', [XacNhanTaiKhoanController::class, 'tuChoi'])->whereNumber('nguoiDung')->name('tu-choi');
    });

    // Lịch khóa sân: STAFF xem, ADMIN / OWNER tạo và mở khóa
    Route::prefix('lich-khoa-san')->name('lich-khoa-san.')->group(function () {
        Route::get('/', [LichKhoaSanController::class, 'index'])->middleware('vai_tro:ADMIN,OWNER,STAFF')->name('index');
        Route::middleware('vai_tro:ADMIN,OWNER')->group(function () {
            Route::post('/', [LichKhoaSanController::class, 'store'])->name('store');
            Route::delete('/{lichKhoa}', [LichKhoaSanController::class, 'destroy'])->whereNumber('lichKhoa')->name('destroy');
        });
    });
});

// Đặt sân cho khách: ai cũng xem được lưới giờ, phải đăng nhập tài khoản khách hàng mới đặt được
Route::get('/dat-san', [KhachDatSanController::class, 'index'])->name('dat-san.index');
Route::post('/dat-san', [KhachDatSanController::class, 'store'])
    ->middleware(['auth', 'vai_tro:CUSTOMER', 'throttle:20,1'])
    ->name('dat-san.store');

// Tài khoản cá nhân (mọi người dùng đã đăng nhập)
Route::middleware('auth')->prefix('tai-khoan')->name('tai-khoan.')->group(function () {
    Route::get('/', [TaiKhoanController::class, 'show'])->name('show');
    Route::put('/thong-tin', [TaiKhoanController::class, 'capNhatThongTin'])->name('thong-tin');
    Route::put('/mat-khau', [TaiKhoanController::class, 'doiMatKhau'])->middleware('throttle:5,1')->name('mat-khau');
});

// Gói thành viên cho khách: ai cũng xem được, khách hàng đăng nhập mới đăng ký / hủy
Route::get('/thanh-vien', [ThanhVienController::class, 'index'])->name('thanh-vien.index');
Route::middleware(['auth', 'vai_tro:CUSTOMER'])->prefix('thanh-vien')->name('thanh-vien.')->group(function () {
    Route::post('/', [ThanhVienController::class, 'store'])->middleware('throttle:10,1')->name('store');
    Route::post('/{dangKy}/huy', [ThanhVienController::class, 'huy'])->whereNumber('dangKy')->name('huy');
});

// Đơn của tôi (khách hàng)
Route::middleware(['auth', 'vai_tro:CUSTOMER'])->prefix('don-cua-toi')->name('don-cua-toi.')->group(function () {
    Route::get('/', [DonCuaToiController::class, 'index'])->name('index');
    Route::get('/{don}', [DonCuaToiController::class, 'show'])->whereNumber('don')->name('show');
    Route::post('/{don}/huy', [DonCuaToiController::class, 'huy'])->whereNumber('don')->name('huy');
});
