<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('tieu-de', 'Quản Trị Sân Cầu Lông')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-800 min-h-screen flex">
    <!-- Sidebar bên trái -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col shrink-0">
        <!-- Logo / Tiêu đề -->
        <div class="h-16 flex items-center px-6 border-b border-slate-800 bg-slate-950">
            <a href="{{ route('quan-tri.dashboard') }}" class="font-bold text-lg text-emerald-400 flex items-center space-x-2">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
                <span>Hệ Thống Quản Trị</span>
            </a>
        </div>

        <!-- Menu Navigation -->
        <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto">
            <!-- Mục Tổng quan -->
            <a href="{{ route('quan-tri.dashboard') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('quan-tri.dashboard') ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} text-sm transition">
                <svg class="w-5 h-5 {{ request()->routeIs('quan-tri.dashboard') ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                </svg>
                <span>Tổng quan</span>
            </a>

            <!-- Mục Cơ sở sân -->
            <a href="{{ route('quan-tri.co-so.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg {{ request()->routeIs(['quan-tri.co-so.*', 'quan-tri.san.*']) ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} text-sm transition">
                <svg class="w-5 h-5 {{ request()->routeIs(['quan-tri.co-so.*', 'quan-tri.san.*']) ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
                <span>Cơ sở sân</span>
            </a>

            <!-- Mục Ngày đặc biệt -->
            <a href="{{ route('quan-tri.ngay-dac-biet.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('quan-tri.ngay-dac-biet.*') ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} text-sm transition">
                <svg class="w-5 h-5 {{ request()->routeIs('quan-tri.ngay-dac-biet.*') ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                <span>Ngày đặc biệt</span>
            </a>

            <!-- Mục Khuyến mãi -->
            <a href="{{ route('quan-tri.khuyen-mai.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('quan-tri.khuyen-mai.*') ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} text-sm transition">
                <svg class="w-5 h-5 {{ request()->routeIs('quan-tri.khuyen-mai.*') ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                </svg>
                <span>Khuyến mãi</span>
            </a>

            <!-- Mục Đơn đặt sân -->
            <a href="{{ route('quan-tri.don-dat-san.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('quan-tri.don-dat-san.*') ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} text-sm transition">
                <svg class="w-5 h-5 {{ request()->routeIs('quan-tri.don-dat-san.*') ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                </svg>
                <span>Đơn đặt sân</span>
            </a>

            <!-- Mục Đặt sân tại quầy -->
            <a href="{{ route('quan-tri.dat-san-quay.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('quan-tri.dat-san-quay.*') ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} text-sm transition">
                <svg class="w-5 h-5 {{ request()->routeIs('quan-tri.dat-san-quay.*') ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                <span>Đặt sân tại quầy</span>
            </a>

            @if (Auth::user()->isAdmin() || Auth::user()->isOwner())
                <!-- Mục Báo cáo doanh thu -->
                <a href="{{ route('quan-tri.bao-cao-doanh-thu.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('quan-tri.bao-cao-doanh-thu.*') ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} text-sm transition">
                    <svg class="w-5 h-5 {{ request()->routeIs('quan-tri.bao-cao-doanh-thu.*') ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    <span>Báo cáo doanh thu</span>
                </a>
            @endif

            <!-- Mục Lịch cố định -->
            <a href="{{ route('quan-tri.lich-co-dinh.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('quan-tri.lich-co-dinh.*') ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} text-sm transition">
                <svg class="w-5 h-5 {{ request()->routeIs('quan-tri.lich-co-dinh.*') ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                <span>Lịch cố định</span>
            </a>

            <!-- Mục Gói / đăng ký thành viên -->
            <a href="{{ route('quan-tri.dang-ky-thanh-vien.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg {{ request()->routeIs(['quan-tri.dang-ky-thanh-vien.*', 'quan-tri.goi-thanh-vien.*']) ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} text-sm transition">
                <svg class="w-5 h-5 {{ request()->routeIs(['quan-tri.dang-ky-thanh-vien.*', 'quan-tri.goi-thanh-vien.*']) ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path>
                </svg>
                <span>Thành viên</span>
            </a>

            <!-- Mục Xác nhận tài khoản khách -->
            <a href="{{ route('quan-tri.xac-nhan-tai-khoan.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('quan-tri.xac-nhan-tai-khoan.*') ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} text-sm transition">
                <svg class="w-5 h-5 {{ request()->routeIs('quan-tri.xac-nhan-tai-khoan.*') ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                </svg>
                <span>Xác nhận tài khoản</span>
            </a>

            <!-- Mục Lịch khóa sân -->
            <a href="{{ route('quan-tri.lich-khoa-san.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('quan-tri.lich-khoa-san.*') ? 'bg-emerald-600 text-white font-medium shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} text-sm transition">
                <svg class="w-5 h-5 {{ request()->routeIs('quan-tri.lich-khoa-san.*') ? 'text-emerald-100' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                </svg>
                <span>Lịch khóa sân</span>
            </a>

            <!--
                TODO: MENU CHỨC NĂNG SẼ BỔ SUNG TRONG CÁC GIAI ĐOẠN TIẾP THEO:
                3. Quản lý Bảng giá (BangGiaSan)
                5. Lịch đặt sân & Đơn đặt sân (DonDatSan, ChiTietDatSan)
                6. Báo cáo thanh toán (ThanhToan)
            -->

            <div class="pt-4 border-t border-slate-800">
                <a href="{{ route('trang-chu') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 font-medium text-sm transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <span>Về trang chủ khách</span>
                </a>
            </div>
        </nav>
    </aside>

    <!-- Khu vực nội dung chính bên phải -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Header trên cùng -->
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 sticky top-0 z-40">
            <div class="flex items-center space-x-3">
                <h1 class="text-lg font-semibold text-gray-800">
                    Khu Vực Quản Trị &bull; Sân Cầu Lông Ngôi Sao
                </h1>
            </div>

            <!-- Thông tin người dùng & Đăng xuất -->
            <div class="flex items-center space-x-4">
                <div class="text-right">
                    <div class="text-sm font-semibold text-gray-800">{{ Auth::user()->ho_ten }}</div>
                    <div class="text-xs font-medium text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full inline-block">
                        {{ Auth::user()->vaiTro?->ten_vai_tro }}
                    </div>
                </div>

                <form action="{{ route('dang-xuat') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="bg-gray-100 hover:bg-red-50 text-gray-700 hover:text-red-600 px-3 py-1.5 rounded-lg text-sm font-medium border border-gray-200 hover:border-red-200 transition cursor-pointer flex items-center space-x-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        <span>Đăng xuất</span>
                    </button>
                </form>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="flex-1 p-6 overflow-y-auto">
            @if (session('thanh_cong'))
                <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg flex items-center space-x-2.5 shadow-sm">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span class="text-sm font-medium">{{ session('thanh_cong') }}</span>
                </div>
            @endif

            @if (session('loi'))
                <div class="mb-5 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center space-x-2.5 shadow-sm">
                    <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span class="text-sm font-medium">{{ session('loi') }}</span>
                </div>
            @endif

            @yield('noi-dung')
        </main>
    </div>
</body>
</html>
