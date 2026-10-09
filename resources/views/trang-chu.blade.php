@extends('layouts.khach')

@section('tieu-de', 'Trang chủ - Sân Cầu Lông Ngôi Sao')

@section('noi-dung')
<!-- Hero Section Banner -->
<section class="bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-900 text-white py-16 sm:py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="inline-block bg-emerald-500/30 text-emerald-200 border border-emerald-400/30 text-xs font-semibold px-3 py-1 rounded-full uppercase tracking-wider mb-4">
            Cơ sở sân cầu lông hiện đại &bull; Tiêu chuẩn thi đấu
        </span>
        <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight mb-4">
            Chào mừng đến với <br class="hidden sm:inline">
            <span class="text-emerald-300">Sân Cầu Lông Ngôi Sao</span>
        </h1>
        <p class="max-w-2xl mx-auto text-base sm:text-lg text-emerald-100 mb-8 leading-relaxed">
            Hệ thống 4 sân cầu lông chuẩn quốc tế, đèn LED chống chói công nghệ mới, sàn thảm chống chấn thương. Mở cửa phục vụ từ 05:00 đến 22:00 mỗi ngày.
        </p>
        <div class="flex flex-col sm:flex-row justify-center items-center gap-4">
            <!-- Nút Đặt sân ngay (Tạm thời chưa gắn link) -->
            <button
                type="button"
                class="w-full sm:w-auto bg-amber-400 hover:bg-amber-300 text-gray-900 font-bold px-8 py-3.5 rounded-xl shadow-lg hover:shadow-xl transition duration-150 transform hover:-translate-y-0.5 cursor-pointer text-base"
                title="Chức năng đặt sân trực tuyến sắp ra mắt"
            >
                🏸 Đặt sân ngay
            </button>
            <a
                href="#thong-tin-san"
                class="w-full sm:w-auto bg-white/10 hover:bg-white/20 text-white font-medium px-6 py-3.5 rounded-xl border border-white/20 transition duration-150 text-base"
            >
                Xem danh sách sân
            </a>
        </div>
    </div>
</section>

<!-- Thông tin cơ sở & Tiện ích -->
<section class="py-12 bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
            <div class="p-6 rounded-xl bg-gray-50 border border-gray-100">
                <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-lg flex items-center justify-center mx-auto mb-4 font-bold text-xl">
                    ⏰
                </div>
                <h3 class="font-bold text-gray-900 text-lg mb-2">Giờ mở cửa linh hoạt</h3>
                <p class="text-sm text-gray-600 leading-relaxed">
                    Hoạt động liên tục từ <strong>05:00</strong> sáng đến <strong>22:00</strong> tối tất cả các ngày trong tuần, kể cả ngày lễ.
                </p>
            </div>

            <div class="p-6 rounded-xl bg-gray-50 border border-gray-100">
                <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-lg flex items-center justify-center mx-auto mb-4 font-bold text-xl">
                    📍
                </div>
                <h3 class="font-bold text-gray-900 text-lg mb-2">Vị trí đắc địa</h3>
                <p class="text-sm text-gray-600 leading-relaxed">
                    123 Đường Số 7, Phường An Phú, TP. Thủ Đức, TP. Hồ Chí Minh. Bãi đỗ xe ô tô và xe máy rộng rãi, an ninh 24/7.
                </p>
            </div>

            <div class="p-6 rounded-xl bg-gray-50 border border-gray-100">
                <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-lg flex items-center justify-center mx-auto mb-4 font-bold text-xl">
                    💎
                </div>
                <h3 class="font-bold text-gray-900 text-lg mb-2">Ưu đãi thành viên</h3>
                <p class="text-sm text-gray-600 leading-relaxed">
                    Đăng ký gói hội viên để hưởng mức giá ưu đãi cố định chỉ từ <strong>50.000đ/giờ</strong> và quyền ưu tiên giữ chỗ.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Danh sách 4 sân (Dữ liệu tĩnh, không truy vấn database) -->
<section id="thong-tin-san" class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
        <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900">Danh Sách Sân Cầu Lông</h2>
        <p class="text-gray-500 mt-2 text-sm sm:text-base">Hệ thống sân đấu tiêu chuẩn phục vụ tập luyện và thi đấu phong trào</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Sân 1 -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden flex flex-col hover:border-emerald-300 hover:shadow-md transition">
            <div class="bg-emerald-600 text-white p-4 text-center">
                <span class="text-xs font-semibold uppercase tracking-wider bg-emerald-700/60 px-2 py-0.5 rounded">Trong nhà</span>
                <h3 class="text-xl font-bold mt-1">Sân 1</h3>
            </div>
            <div class="p-5 flex-1 flex flex-col justify-between text-sm space-y-3">
                <ul class="space-y-2 text-gray-600">
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Mặt sân: <strong>Thảm PVC tiêu chuẩn</strong></span>
                    </li>
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Hệ thống đèn LED chống chói</span>
                    </li>
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Độ nảy chuẩn thi đấu BWF</span>
                    </li>
                </ul>
                <div class="pt-3 border-t border-gray-100 text-xs text-gray-500">
                    Trạng thái: <span class="text-emerald-600 font-semibold">Đang hoạt động</span>
                </div>
            </div>
        </div>

        <!-- Sân 2 -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden flex flex-col hover:border-emerald-300 hover:shadow-md transition">
            <div class="bg-emerald-600 text-white p-4 text-center">
                <span class="text-xs font-semibold uppercase tracking-wider bg-emerald-700/60 px-2 py-0.5 rounded">Trong nhà</span>
                <h3 class="text-xl font-bold mt-1">Sân 2</h3>
            </div>
            <div class="p-5 flex-1 flex flex-col justify-between text-sm space-y-3">
                <ul class="space-y-2 text-gray-600">
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Mặt sân: <strong>Thảm PVC tiêu chuẩn</strong></span>
                    </li>
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Quạt làm mát công suất cao</span>
                    </li>
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Khoảng cách an toàn tiêu chuẩn</span>
                    </li>
                </ul>
                <div class="pt-3 border-t border-gray-100 text-xs text-gray-500">
                    Trạng thái: <span class="text-emerald-600 font-semibold">Đang hoạt động</span>
                </div>
            </div>
        </div>

        <!-- Sân 3 -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden flex flex-col hover:border-emerald-300 hover:shadow-md transition">
            <div class="bg-teal-700 text-white p-4 text-center">
                <span class="text-xs font-semibold uppercase tracking-wider bg-teal-800/60 px-2 py-0.5 rounded">Trong nhà &bull; Cao cấp</span>
                <h3 class="text-xl font-bold mt-1">Sân 3</h3>
            </div>
            <div class="p-5 flex-1 flex flex-col justify-between text-sm space-y-3">
                <ul class="space-y-2 text-gray-600">
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Mặt sân: <strong>Thảm PVC cao cấp</strong></span>
                    </li>
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Khán đài mini quan sát</span>
                    </li>
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Thích hợp giao lưu, thi đấu</span>
                    </li>
                </ul>
                <div class="pt-3 border-t border-gray-100 text-xs text-gray-500">
                    Trạng thái: <span class="text-emerald-600 font-semibold">Đang hoạt động</span>
                </div>
            </div>
        </div>

        <!-- Sân 4 -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden flex flex-col hover:border-emerald-300 hover:shadow-md transition">
            <div class="bg-blue-600 text-white p-4 text-center">
                <span class="text-xs font-semibold uppercase tracking-wider bg-blue-700/60 px-2 py-0.5 rounded">Ngoài trời</span>
                <h3 class="text-xl font-bold mt-1">Sân 4</h3>
            </div>
            <div class="p-5 flex-1 flex flex-col justify-between text-sm space-y-3">
                <ul class="space-y-2 text-gray-600">
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Mặt sân: <strong>Sơn Acrylic chống trượt</strong></span>
                    </li>
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Không gian thoáng đãng ngoài trời</span>
                    </li>
                    <li class="flex items-center space-x-2">
                        <span class="text-emerald-500">✓</span>
                        <span>Đèn cao áp chiếu sáng ban đêm</span>
                    </li>
                </ul>
                <div class="pt-3 border-t border-gray-100 text-xs text-gray-500">
                    Trạng thái: <span class="text-emerald-600 font-semibold">Đang hoạt động</span>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
