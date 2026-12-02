@extends('layouts.khach')

@section('tieu-de', 'Đặt Sân Cầu Lông')

@section('noi-dung')
@php
    $thuTrongTuan = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
    $daChon = collect(old('o', []));
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Đặt sân cầu lông</h1>
        <p class="text-sm text-gray-500 mt-1">Chọn cơ sở và ngày, bấm vào các ô trống (mỗi ô 30 phút) rồi giữ chỗ. Sân được giữ {{ \App\Services\DatSan\DatSanService::SO_PHUT_GIU_CHO }} phút để bạn thanh toán.</p>
    </div>

    @include('partials.thong-bao')

    @if (! $coSo)
        <div class="rounded-xl border border-gray-200 bg-white p-8 text-center text-gray-500">Hiện chưa có cơ sở nào nhận đặt sân.</div>
    @else
        {{-- Chọn cơ sở + ngày --}}
        <form method="GET" action="{{ route('dat-san.index') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label for="ma_co_so" class="block text-xs font-semibold text-gray-600 mb-1">Cơ sở</label>
                <select id="ma_co_so" name="ma_co_so" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" onchange="this.form.submit()">
                    @foreach ($danhSachCoSo as $cs)
                        <option value="{{ $cs->ma_co_so }}" @selected($cs->ma_co_so === $coSo->ma_co_so)>{{ $cs->ten_co_so }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ngay" class="block text-xs font-semibold text-gray-600 mb-1">Ngày chơi</label>
                <select id="ngay" name="ngay" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white" onchange="this.form.submit()">
                    @foreach ($cacNgay as $d)
                        <option value="{{ $d->toDateString() }}" @selected($d->toDateString() === $ngay)>
                            {{ $thuTrongTuan[$d->dayOfWeek] }} {{ $d->format('d/m/Y') }}{{ $d->isToday() ? ' (hôm nay)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-medium cursor-pointer">Xem lịch sân</button>
            </div>
        </form>

        <div class="text-sm text-gray-600">
            <span class="font-semibold text-gray-800">{{ $coSo->ten_co_so }}</span> — {{ $coSo->dia_chi }} · Mở cửa {{ substr($coSo->gio_mo_cua, 0, 5) }}–{{ substr($coSo->gio_dong_cua, 0, 5) }}
        </div>


        <form method="POST" action="{{ route('dat-san.store') }}" id="form-dat-san" class="space-y-4">
            @csrf
            <input type="hidden" name="ma_co_so" value="{{ $coSo->ma_co_so }}">
            <input type="hidden" name="ngay" value="{{ $ngay }}">

            @include('partials.luoi-gio', ['luoi' => $luoi, 'daChon' => $daChon])

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="ma_khuyen_mai" class="block text-xs font-semibold text-gray-600 mb-1">Mã khuyến mãi (nếu có)</label>
                    <input id="ma_khuyen_mai" name="ma_khuyen_mai" value="{{ old('ma_khuyen_mai') }}" maxlength="50" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono uppercase" placeholder="VD: CHAOMUNG2026">
                </div>
                <div>
                    <label for="ghi_chu" class="block text-xs font-semibold text-gray-600 mb-1">Ghi chú cho sân</label>
                    <input id="ghi_chu" name="ghi_chu" value="{{ old('ghi_chu') }}" maxlength="500" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div class="space-y-2">
                    <p class="text-sm text-gray-600">Đã chọn: <strong data-so-o>0</strong> ô (<strong data-so-gio>0</strong> giờ)</p>
                    @guest
                        <a href="{{ route('dang-nhap') }}" class="block text-center bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm">Đăng nhập để đặt sân</a>
                    @else
                        @if (Auth::user()->isCustomer())
                            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Giữ chỗ {{ \App\Services\DatSan\DatSanService::SO_PHUT_GIU_CHO }} phút</button>
                        @else
                            <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">Tài khoản quản trị chỉ xem lịch. Đặt sân cho khách sẽ có ở trang đặt sân tại quầy.</p>
                        @endif
                    @endguest
                    <p class="text-xs text-gray-500">Giá chính xác (theo giờ thường / cao điểm / ngày lễ) được tính khi giữ chỗ và hiện ở trang đơn.</p>
                </div>
            </div>
        </form>
    @endif
</div>

@endsection
