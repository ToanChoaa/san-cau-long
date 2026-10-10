@extends('layouts.quan-tri')

@section('tieu-de', 'Bảng giá sân: ' . $san->ten_san . ' - ' . $coSo->ten_co_so)

@section('noi-dung')
<div class="space-y-6">
    {{-- Breadcrumb & Tiêu đề --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                <a href="{{ route('quan-tri.dashboard') }}" class="hover:text-emerald-600 transition">Tổng quan</a>
                <span>/</span>
                <a href="{{ route('quan-tri.co-so.show', $coSo) }}" class="hover:text-emerald-600 transition">{{ $coSo->ten_co_so }}</a>
                <span>/</span>
                <a href="{{ route('quan-tri.san.index', $coSo) }}" class="hover:text-emerald-600 transition">Danh sách sân</a>
                <span>/</span>
                <span class="text-slate-700 font-medium">Bảng giá: {{ $san->ten_san }}</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-3">
                <span>Bảng giá sân {{ $san->ten_san }}</span>
                <span class="text-xs px-2.5 py-1 rounded-full font-mono font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                    {{ $san->ma_san_code }}
                </span>
                <span class="text-xs px-2.5 py-1 rounded-full font-medium {{ $san->loai_san === 'TRONG_NHA' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                    {{ $san->loai_san === 'TRONG_NHA' ? 'Trong nhà' : 'Ngoài trời' }}
                </span>
            </h1>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('quan-tri.san.index', $coSo) }}" 
               class="inline-flex items-center px-4 py-2 border border-slate-300 rounded-lg text-sm font-medium text-slate-700 bg-white hover:bg-slate-50 transition shadow-sm">
                Quay lại danh sách sân
            </a>
            <a href="{{ route('quan-tri.san.show', [$coSo, $san]) }}" 
               class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition shadow-sm">
                Chi tiết sân
            </a>
        </div>
    </div>

    {{-- Lặp qua 3 loại ngày theo danh sách hằng số --}}
    @foreach ($danhSachLoaiNgay as $maLoaiNgay => $tenLoaiNgay)
        @php
            $nhomTheoNgay = $bangGiaNhom->get($maLoaiNgay);
        @endphp

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            {{-- Header loại ngày --}}
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="w-3 h-3 rounded-full {{ $maLoaiNgay === 'NGAY_THUONG' ? 'bg-blue-500' : ($maLoaiNgay === 'CUOI_TUAN' ? 'bg-emerald-500' : 'bg-rose-500') }}"></span>
                    <h2 class="text-base font-bold text-slate-800">{{ $tenLoaiNgay }}</h2>
                    <span class="text-xs text-slate-500 font-mono">({{ $maLoaiNgay }})</span>
                </div>
            </div>

            {{-- Nội dung 3 loại khách --}}
            <div class="p-6 divide-y divide-slate-100 space-y-6">
                @foreach ($danhSachLoaiKhach as $maLoaiKhach => $tenLoaiKhach)
                    @php
                        $danhSachGia = $nhomTheoNgay ? $nhomTheoNgay->get($maLoaiKhach) : null;
                    @endphp

                    <div class="{{ !$loop->first ? 'pt-6' : '' }}">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-semibold text-slate-700 flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $maLoaiKhach === 'VANG_LAI' ? 'bg-amber-50 text-amber-800 border border-amber-200' : ($maLoaiKhach === 'THANH_VIEN' ? 'bg-blue-50 text-blue-800 border border-blue-200' : 'bg-purple-50 text-purple-800 border border-purple-200') }}">
                                    {{ $tenLoaiKhach }}
                                </span>
                                <span class="text-xs text-slate-400">({{ $maLoaiKhach }})</span>
                            </h3>
                        </div>

                        {{-- Bảng hiển thị khung giờ --}}
                        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                            @if ($danhSachGia && $danhSachGia->isNotEmpty())
                                <table class="w-full text-left border-collapse text-sm">
                                    <thead>
                                        <tr class="bg-slate-50 text-slate-600 text-xs font-semibold uppercase tracking-wider border-b border-slate-200">
                                            <th class="px-5 py-3">Khung giờ</th>
                                            <th class="px-5 py-3">Đơn giá</th>
                                            <th class="px-5 py-3">Hiệu lực áp dụng</th>
                                            <th class="px-5 py-3 text-center">Trạng thái</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-slate-700">
                                        @foreach ($danhSachGia as $gia)
                                            <tr class="transition {{ !$gia->dang_hoat_dong ? 'opacity-60 bg-slate-50/50' : 'hover:bg-slate-50/75' }}">
                                                {{-- Khung giờ --}}
                                                <td class="px-5 py-3.5 whitespace-nowrap font-medium text-slate-900 font-mono">
                                                    {{ $gia->gio_bat_dau_hien_thi }} - {{ $gia->gio_ket_thuc_hien_thi }}
                                                </td>

                                                {{-- Đơn giá --}}
                                                <td class="px-5 py-3.5 whitespace-nowrap">
                                                    <span class="text-base font-bold text-emerald-600">
                                                        {{ number_format($gia->gia_moi_gio, 0, ',', '.') }} đ
                                                    </span>
                                                    <span class="text-xs text-slate-500">/giờ</span>
                                                </td>

                                                {{-- Hiệu lực --}}
                                                <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                                    @if ($gia->tu_ngay || $gia->den_ngay)
                                                        <span>{{ optional($gia->tu_ngay)->format('d/m/Y') ?? '...' }}</span>
                                                        <span class="text-slate-400 mx-1">đến</span>
                                                        <span>{{ optional($gia->den_ngay)->format('d/m/Y') ?? '...' }}</span>
                                                    @else
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-600">
                                                            Vô thời hạn
                                                        </span>
                                                    @endif
                                                </td>

                                                {{-- Trạng thái --}}
                                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                                    @if ($gia->dang_hoat_dong)
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                                            Hoạt động
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                                                            Ngừng áp dụng
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="px-6 py-4 text-center text-sm text-slate-400 italic bg-slate-50/30">
                                    Chưa có khung giá
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
@endsection
