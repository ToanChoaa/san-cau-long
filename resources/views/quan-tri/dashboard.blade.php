@extends('layouts.quan-tri')

@section('tieu-de', 'Tổng quan Quản trị - Sân Cầu Lông Ngôi Sao')

@section('noi-dung')
<div class="space-y-6">
    <!-- Tiêu đề chào mừng đúng cú pháp yêu cầu -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">
                Xin chào {{ Auth::user()->ho_ten }}, vai trò {{ Auth::user()->vaiTro?->ten_vai_tro }}
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Chào mừng bạn quay trở lại trang quản trị hệ thống Sân Cầu Lông Ngôi Sao.
            </p>
        </div>
        <div class="inline-flex items-center space-x-2 px-3 py-1.5 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-semibold border border-emerald-200">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>Hệ thống hoạt động bình thường</span>
        </div>
    </div>

    <!-- Khối thẻ thống kê mẫu -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Cơ sở hoạt động</div>
            <div class="text-3xl font-extrabold text-gray-900">1</div>
            <p class="text-xs text-gray-500 mt-2">Sân Cầu Lông Ngôi Sao (Thủ Đức)</p>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Tổng số sân</div>
            <div class="text-3xl font-extrabold text-gray-900">4</div>
            <p class="text-xs text-emerald-600 font-medium mt-2">3 trong nhà &bull; 1 ngoài trời</p>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Giờ mở cửa</div>
            <div class="text-3xl font-extrabold text-gray-900">05:00 - 22:00</div>
            <p class="text-xs text-gray-500 mt-2">Áp dụng tất cả các ngày</p>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <div class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Mã vai trò</div>
            <div class="text-3xl font-extrabold text-emerald-600">{{ Auth::user()->vaiTro?->ma_code }}</div>
            <p class="text-xs text-gray-500 mt-2">Quyền truy cập hợp lệ</p>
        </div>
    </div>

    <!-- Thông báo hướng dẫn các bước tiếp theo -->
    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 text-sm text-amber-800">
        <div class="font-bold flex items-center space-x-2 text-base mb-2">
            <span>📌</span>
            <span>Các phân hệ quản trị đang phát triển</span>
        </div>
        <p class="leading-relaxed">
            Các tính năng quản lý chi tiết: <strong>Cơ sở sân</strong>, <strong>Danh sách sân</strong>, <strong>Bảng giá theo giờ</strong>, <strong>Khuyến mãi</strong>, <strong>Đặt sân tại quầy</strong> và <strong>Báo cáo doanh thu</strong> sẽ được kích hoạt tại sidebar ở các bước tiếp theo.
        </p>
    </div>
</div>
@endsection
