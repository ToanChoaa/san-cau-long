@extends('layouts.khach')

@section('tieu-de', 'Đặt Sân Cầu Lông')

@section('noi-dung')
@use('App\Services\DatSan\LuoiGioService')
@php
    $thuTrongTuan = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
    $daChon = collect(old('o', []));
    $mauO = [
        LuoiGioService::DA_DAT => 'bg-rose-100 text-rose-400',
        LuoiGioService::DANG_GIU => 'bg-amber-100 text-amber-500',
        LuoiGioService::KHOA => 'bg-gray-300 text-gray-500',
        LuoiGioService::DA_QUA => 'bg-gray-100 text-gray-300',
    ];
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

        {{-- Chú thích màu --}}
        <div class="flex flex-wrap gap-4 text-xs text-gray-600">
            <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded border border-emerald-300 bg-white"></span>Trống</span>
            <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-emerald-600"></span>Bạn đang chọn</span>
            <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-rose-100"></span>Đã có người đặt</span>
            <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-amber-100"></span>Đang được giữ chỗ</span>
            <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-gray-300"></span>Bảo trì</span>
            <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-gray-100"></span>Đã qua giờ</span>
        </div>

        <form method="POST" action="{{ route('dat-san.store') }}" id="form-dat-san" class="space-y-4">
            @csrf
            <input type="hidden" name="ma_co_so" value="{{ $coSo->ma_co_so }}">
            <input type="hidden" name="ngay" value="{{ $ngay }}">

            {{-- Lưới giờ: hàng = sân, cột = ô 30 phút --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
                <table class="border-collapse text-xs">
                    <thead>
                        <tr>
                            <th class="sticky left-0 z-10 bg-gray-50 px-3 py-2 text-left font-semibold text-gray-600 border-b border-gray-200 min-w-[6rem]">Sân</th>
                            @foreach ($luoi['cacO'] as $o)
                                <th class="px-0.5 py-2 font-medium text-gray-500 border-b border-gray-200 whitespace-nowrap">{{ $o['nhan'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($luoi['sans'] as $dong)
                            <tr>
                                <th class="sticky left-0 z-10 bg-white px-3 py-1.5 text-left font-semibold text-gray-800 border-b border-gray-100 whitespace-nowrap">{{ $dong['san']->ten_san }}</th>
                                @foreach ($luoi['cacO'] as $o)
                                    @php
                                        $trangThai = $dong['trangThai'][$o['phut']];
                                        $giaTri = $dong['san']->ma_san.'|'.$o['nhan'];
                                    @endphp
                                    <td class="p-0.5 border-b border-gray-100">
                                        @if ($trangThai === LuoiGioService::TRONG)
                                            <label class="block cursor-pointer" title="{{ $dong['san']->ten_san }} {{ $o['nhan'] }}">
                                                <input type="checkbox" name="o[]" value="{{ $giaTri }}" class="peer sr-only o-gio" @checked($daChon->contains($giaTri))>
                                                <span class="block w-9 h-8 rounded border border-emerald-300 bg-white hover:bg-emerald-50 peer-checked:bg-emerald-600 peer-checked:border-emerald-600 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-400"></span>
                                            </label>
                                        @else
                                            <span class="block w-9 h-8 rounded {{ $mauO[$trangThai] }}" title="{{ $dong['san']->ten_san }} {{ $o['nhan'] }}"></span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td class="px-4 py-6 text-gray-500" colspan="{{ count($luoi['cacO']) + 1 }}">Cơ sở chưa có sân đang hoạt động.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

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
                    <p class="text-sm text-gray-600">Đã chọn: <strong id="so-o-da-chon">0</strong> ô (<strong id="so-gio-da-chon">0</strong> giờ)</p>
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

<script>
    (function () {
        const cacO = document.querySelectorAll('.o-gio');
        const capNhat = () => {
            const soO = Array.from(cacO).filter((o) => o.checked).length;
            document.getElementById('so-o-da-chon').textContent = soO;
            document.getElementById('so-gio-da-chon').textContent = (soO / 2).toString().replace('.', ',');
        };
        cacO.forEach((o) => o.addEventListener('change', capNhat));
        if (cacO.length) {
            capNhat();
        }
    })();
</script>
@endsection
