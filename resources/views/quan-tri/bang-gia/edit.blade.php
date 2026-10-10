@extends('layouts.quan-tri')

@section('tieu-de', 'Chỉnh sửa khung giá: ' . $san->ten_san . ' - ' . $coSo->ten_co_so)

@section('noi-dung')
<div class="max-w-3xl mx-auto space-y-6">
    {{-- Breadcrumb & Tiêu đề --}}
    <div>
        <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
            <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
            <span>/</span>
            <a href="{{ route('quan-tri.co-so.show', $coSo) }}" class="hover:text-emerald-600 transition">{{ $coSo->ten_co_so }}</a>
            <span>/</span>
            <a href="{{ route('quan-tri.san.index', $coSo) }}" class="hover:text-emerald-600 transition">Danh sách sân</a>
            <span>/</span>
            <a href="{{ route('quan-tri.bang-gia.index', [$coSo, $san]) }}" class="hover:text-emerald-600 transition">Bảng giá: {{ $san->ten_san }}</a>
            <span>/</span>
            <span class="text-slate-700 font-medium">Chỉnh sửa khung giá</span>
        </div>
        <h1 class="text-2xl font-bold text-slate-900">Chỉnh sửa khung giá</h1>
        <p class="text-sm text-slate-500 mt-1">Cập nhật đơn giá và thời gian cho sân <span class="font-semibold text-slate-700">{{ $san->ten_san }}</span> ({{ $coSo->ten_co_so }}).</p>
    </div>

    {{-- Thông báo lỗi tổng nếu có --}}
    @if(session('loi'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            {{ session('loi') }}
        </div>
    @endif

    {{-- Form chỉnh sửa --}}
    <form action="{{ route('quan-tri.bang-gia.update', [$coSo, $san, $bangGia]) }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            {{-- Loại ngày --}}
            <div>
                <label for="loai_ngay" class="block text-sm font-semibold text-slate-700 mb-2">
                    Loại ngày <span class="text-rose-500">*</span>
                </label>
                <select name="loai_ngay" id="loai_ngay" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm bg-white">
                    @foreach($danhSachLoaiNgay as $key => $label)
                        <option value="{{ $key }}" {{ old('loai_ngay', $bangGia->loai_ngay) === $key ? 'selected' : '' }}>
                            {{ $label }} ({{ $key }})
                        </option>
                    @endforeach
                </select>
                @error('loai_ngay')
                    <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Loại khách --}}
            <div>
                <label for="loai_khach" class="block text-sm font-semibold text-slate-700 mb-2">
                    Loại khách hàng <span class="text-rose-500">*</span>
                </label>
                <select name="loai_khach" id="loai_khach" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm bg-white">
                    @foreach($danhSachLoaiKhach as $key => $label)
                        <option value="{{ $key }}" {{ old('loai_khach', $bangGia->loai_khach) === $key ? 'selected' : '' }}>
                            {{ $label }} ({{ $key }})
                        </option>
                    @endforeach
                </select>
                @error('loai_khach')
                    <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            {{-- Giờ bắt đầu --}}
            <div>
                <label for="gio_bat_dau" class="block text-sm font-semibold text-slate-700 mb-2">
                    Giờ bắt đầu <span class="text-rose-500">*</span>
                    <span class="text-xs font-normal text-slate-400">(Bước 30 phút: 00 hoặc 30)</span>
                </label>
                <input type="time" step="1800" name="gio_bat_dau" id="gio_bat_dau" 
                       value="{{ old('gio_bat_dau', $bangGia->gio_bat_dau_hien_thi) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm font-mono" required>
                @error('gio_bat_dau')
                    <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Giờ kết thúc --}}
            <div>
                <label for="gio_ket_thuc" class="block text-sm font-semibold text-slate-700 mb-2">
                    Giờ kết thúc <span class="text-rose-500">*</span>
                    <span class="text-xs font-normal text-slate-400">(Bước 30 phút: 00 hoặc 30)</span>
                </label>
                <input type="time" step="1800" name="gio_ket_thuc" id="gio_ket_thuc" 
                       value="{{ old('gio_ket_thuc', $bangGia->gio_ket_thuc_hien_thi) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm font-mono" required>
                @error('gio_ket_thuc')
                    <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Giá mỗi giờ --}}
        <div>
            <label for="gia_moi_gio" class="block text-sm font-semibold text-slate-700 mb-2">
                Giá mỗi giờ (VNĐ) <span class="text-rose-500">*</span>
            </label>
            <div class="relative">
                <input type="number" step="1000" min="0" max="9999999999" name="gia_moi_gio" id="gia_moi_gio" 
                       value="{{ old('gia_moi_gio', (int)$bangGia->gia_moi_gio) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm font-mono" required>
                <span class="absolute inset-y-0 right-0 pr-4 flex items-center text-sm font-medium text-slate-400">
                    đ/giờ
                </span>
            </div>
            @error('gia_moi_gio')
                <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            {{-- Từ ngày --}}
            <div>
                <label for="tu_ngay" class="block text-sm font-semibold text-slate-700 mb-2">
                    Từ ngày hiệu lực <span class="text-xs font-normal text-slate-400">(Để trống nếu áp dụng vô thời hạn)</span>
                </label>
                <input type="date" name="tu_ngay" id="tu_ngay" 
                       value="{{ old('tu_ngay', optional($bangGia->tu_ngay)->format('Y-m-d')) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm">
                @error('tu_ngay')
                    <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Đến ngày --}}
            <div>
                <label for="den_ngay" class="block text-sm font-semibold text-slate-700 mb-2">
                    Đến ngày hiệu lực <span class="text-xs font-normal text-slate-400">(Để trống nếu áp dụng vô thời hạn)</span>
                </label>
                <input type="date" name="den_ngay" id="den_ngay" 
                       value="{{ old('den_ngay', optional($bangGia->den_ngay)->format('Y-m-d')) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm">
                @error('den_ngay')
                    <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Trạng thái hoạt động --}}
        <div class="pt-2">
            <label class="inline-flex items-center gap-3 cursor-pointer">
                <input type="hidden" name="dang_hoat_dong" value="0">
                <input type="checkbox" name="dang_hoat_dong" value="1" 
                       {{ old('dang_hoat_dong', $bangGia->dang_hoat_dong ? '1' : '0') == '1' ? 'checked' : '' }}
                       class="w-4 h-4 text-emerald-600 rounded border-slate-300 focus:ring-emerald-500">
                <span class="text-sm font-medium text-slate-800">Kích hoạt áp dụng khung giá này</span>
            </label>
            <p class="text-xs text-slate-400 mt-1 pl-7">Nếu bỏ chọn, khung giá sẽ ở trạng thái tạm ngừng và không được tính khi khách đặt sân.</p>
        </div>

        {{-- Nút thao tác --}}
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('quan-tri.bang-gia.index', [$coSo, $san]) }}" 
               class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-medium text-sm hover:bg-slate-50 transition">
                Hủy bỏ
            </a>
            <button type="submit" 
                    class="px-6 py-2.5 rounded-xl bg-emerald-600 text-white font-medium text-sm hover:bg-emerald-700 transition shadow-sm">
                Cập nhật khung giá
            </button>
        </div>
    </form>
</div>
@endsection
