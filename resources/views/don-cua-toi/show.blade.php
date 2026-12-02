@extends('layouts.khach')

@section('tieu-de', 'Đơn '.$don->ma_don_code)

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $coTheHuy = in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN'], true) && ! $don->daQuaHanGiuCho();
@endphp
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <a href="{{ route('don-cua-toi.index') }}" class="text-sm text-gray-500 hover:text-emerald-600">&larr; Đơn của tôi</a>
            <h1 class="text-2xl font-bold text-gray-800 mt-1 flex items-center gap-3">
                <span class="font-mono">{{ $don->ma_don_code }}</span>
                @include('partials.trang-thai-don', ['don' => $don])
            </h1>
        </div>
    </div>

    @if ($don->ma_lich_co_dinh)
        <div class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
            Đơn tháng <strong>{{ $don->ky_lich_co_dinh?->format('m/Y') }}</strong> của lịch đặt cố định hàng tuần (giá cố định). Đóng tiền tháng này để giữ sân; đơn tháng sau được tạo trước khi hết tháng.
        </div>
    @endif

    @include('partials.thong-bao')

    @if ($don->trang_thai === 'GIU_CHO' && ! $don->daQuaHanGiuCho())
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Sân được giữ đến <strong>{{ $don->thoi_gian_het_han_giu_cho->format('H:i d/m/Y') }}</strong>. Quá thời gian này mà chưa thanh toán, đơn sẽ tự hết hạn và sân được trả lại.
        </div>
    @elseif ($don->daQuaHanGiuCho() || $don->trang_thai === 'HET_HAN')
        <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">
            Đơn đã hết thời gian giữ chỗ và không được tính tiền. Bạn có thể <a class="text-emerald-700 font-semibold underline" href="{{ route('dat-san.index') }}">đặt lại</a>.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            {{-- Các khung giờ --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Sân</th>
                            <th class="px-4 py-2.5 text-left">Ngày</th>
                            <th class="px-4 py-2.5 text-left">Giờ</th>
                            <th class="px-4 py-2.5 text-right">Tiền sân</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($don->chiTietDatSans->sortBy([['ngay_choi', 'asc'], ['gio_bat_dau', 'asc']]) as $ct)
                            <tr>
                                <td class="px-4 py-2.5">{{ $ct->san->ten_san }} <span class="text-gray-400">· {{ $ct->san->coSo->ten_co_so }}</span></td>
                                <td class="px-4 py-2.5">{{ $ct->ngay_choi->format('d/m/Y') }}</td>
                                <td class="px-4 py-2.5 font-mono">{{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ $tien($ct->tien_san) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Tiền --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-gray-600">Tiền sân</span><span>{{ $tien($don->tien_san) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-600">Giảm giá {{ $don->khuyenMai ? '('.$don->khuyenMai->ma_code.')' : '' }}</span><span>-{{ $tien($don->tien_giam) }}</span></div>
                <div class="flex justify-between font-bold text-base border-t border-gray-100 pt-2"><span>Tổng cần thanh toán</span><span>{{ $tien($don->tong_thanh_toan) }}</span></div>
                <div class="flex justify-between text-emerald-700"><span>Đã thanh toán</span><span>{{ $tien($daTra) }}</span></div>
                @if ($don->laDonPhaiHoanTien())
                    @if ($daTra > 0)
                        <div class="flex justify-between"><span class="text-gray-600">Sân đã hoàn lại</span><span>{{ $tien($don->soTienDaHoan()) }}</span></div>
                        <div class="flex justify-between font-semibold"><span>Sân còn phải hoàn cho bạn</span><span>{{ $tien($don->soTienPhaiHoan()) }}</span></div>
                        <p class="text-xs text-gray-500">Đơn đã hủy / hết hạn: sân sẽ chuyển khoản lại toàn bộ số tiền bạn đã trả. Vui lòng liên hệ sân để cung cấp số tài khoản nhận tiền.</p>
                    @endif
                @else
                    <div class="flex justify-between font-semibold"><span>Còn lại</span><span>{{ $tien($conLai) }}</span></div>
                    @if ($daTra <= 0 && $conLai > 0)
                        <div class="flex justify-between text-amber-700"><span>Đặt cọc tối thiểu (50%)</span><span>{{ $tien(\App\Services\DatSan\XacNhanThanhToanService::tienCocToiThieu($don)) }}</span></div>
                    @endif
                @endif
            </div>
        </div>

        <div class="space-y-6">
            {{-- Thanh toán --}}
            @if ($coTheThanhToan)
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
                    <h2 class="font-semibold text-gray-800">Thanh toán</h2>
                    @if ($chuyenKhoan)
                        <img src="{{ $chuyenKhoan['url'] }}" alt="Mã VietQR thanh toán đơn {{ $don->ma_don_code }}" class="w-full rounded-lg border border-gray-100" loading="lazy">
                        <dl class="text-sm space-y-1">
                            <div><dt class="inline text-gray-500">Ngân hàng:</dt> <dd class="inline font-medium">{{ $chuyenKhoan['nganHang'] }}</dd></div>
                            <div><dt class="inline text-gray-500">Số tài khoản:</dt> <dd class="inline font-mono font-medium">{{ $chuyenKhoan['soTaiKhoan'] }}</dd></div>
                            <div><dt class="inline text-gray-500">Chủ tài khoản:</dt> <dd class="inline font-medium">{{ $chuyenKhoan['tenTaiKhoan'] }}</dd></div>
                            <div><dt class="inline text-gray-500">Số tiền:</dt> <dd class="inline font-semibold">{{ $tien($chuyenKhoan['soTien']) }}</dd></div>
                            <div><dt class="inline text-gray-500">Nội dung:</dt> <dd class="inline font-mono font-semibold">{{ $chuyenKhoan['noiDung'] }}</dd></div>
                        </dl>
                        @if ($chuyenKhoanCoc)
                            <details class="text-sm">
                                <summary class="cursor-pointer text-emerald-700 font-medium">Chỉ đặt cọc 50% ({{ $tien($chuyenKhoanCoc['soTien']) }})</summary>
                                <img src="{{ $chuyenKhoanCoc['url'] }}" alt="Mã VietQR đặt cọc đơn {{ $don->ma_don_code }}" class="w-full rounded-lg border border-gray-100 mt-2" loading="lazy">
                            </details>
                        @endif
                        <p class="text-xs text-gray-500">Sau khi chuyển khoản, nhân viên sân sẽ kiểm tra và xác nhận. Lần đầu cần trả ít nhất 50% (đặt cọc); bạn cũng có thể trả tiền mặt tại quầy. Nếu đơn bị hủy, sân sẽ hoàn lại toàn bộ tiền bạn đã trả.</p>
                    @else
                        <p class="text-sm text-gray-600">Vui lòng thanh toán (hoặc đặt cọc) tại quầy, đọc mã đơn <strong class="font-mono">{{ $don->ma_don_code }}</strong> cho nhân viên.</p>
                    @endif
                </div>
            @endif

            {{-- Hủy đơn --}}
            @if ($coTheHuy)
                <form method="POST" action="{{ route('don-cua-toi.huy', $don) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn {{ $don->ma_don_code }}?');">
                    @csrf
                    <h2 class="font-semibold text-gray-800">Hủy đơn</h2>
                    <p class="text-xs text-gray-500">Được tự hủy đến trước giờ chơi {{ \App\Services\DatSan\HuyDonService::SO_PHUT_TOI_THIEU_TRUOC_GIO_CHOI }} phút. Tiền bạn đã trả (nếu có) sẽ được sân chuyển khoản hoàn lại.</p>
                    <textarea name="ly_do_huy" rows="2" maxlength="1000" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="Lý do hủy">{{ old('ly_do_huy') }}</textarea>
                    <button type="submit" class="w-full bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-medium px-4 py-2 rounded-lg text-sm cursor-pointer">Hủy đơn</button>
                </form>
            @elseif ($don->trang_thai === 'DA_HUY' && $don->ly_do_huy)
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 text-sm text-gray-600">Lý do hủy: {{ $don->ly_do_huy }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
