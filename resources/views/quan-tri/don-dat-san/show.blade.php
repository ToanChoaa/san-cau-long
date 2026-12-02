@extends('layouts.quan-tri')

@section('tieu-de', 'Đơn '.$don->ma_don_code.' - Quản Trị')

@section('noi-dung')
@php
    $tien = fn ($so) => number_format((float) $so, 0, ',', '.').' đ';
    $coTheThu = $conLai > 0 && in_array($don->trang_thai, ['GIU_CHO', 'DA_XAC_NHAN', 'DA_NHAN_SAN', 'HOAN_THANH'], true) && ! $quaHan;
    $coTheXacNhan0d = $conLai <= 0 && $don->trang_thai === 'GIU_CHO' && ! $quaHan;
    $coTheHuy = ! in_array($don->trang_thai, ['HOAN_THANH', 'DA_HUY', 'HET_HAN'], true);
@endphp
<div class="space-y-6">
    <div>
        <a href="{{ route('quan-tri.don-dat-san.index') }}" class="text-sm text-gray-500 hover:text-emerald-600">&larr; Danh sách đơn</a>
        <h2 class="text-2xl font-bold text-gray-800 mt-1 flex items-center gap-3">
            <span class="font-mono">{{ $don->ma_don_code }}</span>
            @include('partials.trang-thai-don', ['don' => $don])
        </h2>
        <p class="text-sm text-gray-500 mt-1">
            Khách: <strong>{{ $don->khachHang?->ho_ten }}</strong> · {{ $don->khachHang?->so_dien_thoai }}
            · Loại khách: {{ $don->loai_khach_ap_dung }}
            @if ($don->nhanVienTao) · Tạo tại quầy bởi {{ $don->nhanVienTao->ho_ten }} @endif
        </p>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            @foreach ($errors->all() as $loi)
                <div>{{ $loi }}</div>
            @endforeach
        </div>
    @endif

    @if ($don->trang_thai === 'GIU_CHO')
        <div class="rounded-lg border px-4 py-3 text-sm {{ $quaHan ? 'border-gray-200 bg-gray-50 text-gray-700' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
            @if ($quaHan)
                Đơn đã quá hạn giữ chỗ ({{ $don->thoi_gian_het_han_giu_cho->format('H:i d/m/Y') }}) và sẽ được hệ thống trả sân. Không ghi nhận tiền cho đơn này — nếu khách vẫn muốn chơi, hãy tạo đơn mới.
            @else
                Đang giữ chỗ đến <strong>{{ $don->thoi_gian_het_han_giu_cho->format('H:i d/m/Y') }}</strong>. Ghi nhận tiền (kể cả tiền cọc) sẽ chốt đơn và đơn không còn bị hết hạn.
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Sân</th>
                            <th class="px-4 py-2.5 text-left">Ngày</th>
                            <th class="px-4 py-2.5 text-left">Giờ</th>
                            <th class="px-4 py-2.5 text-left">Trạng thái</th>
                            <th class="px-4 py-2.5 text-right">Tiền sân</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($don->chiTietDatSans->sortBy([['ngay_choi', 'asc'], ['gio_bat_dau', 'asc']]) as $ct)
                            <tr>
                                <td class="px-4 py-2.5">{{ $ct->san->ten_san }}</td>
                                <td class="px-4 py-2.5">{{ $ct->ngay_choi->format('d/m/Y') }}</td>
                                <td class="px-4 py-2.5 font-mono">{{ substr($ct->gio_bat_dau, 0, 5) }}–{{ substr($ct->gio_ket_thuc, 0, 5) }}</td>
                                <td class="px-4 py-2.5 text-xs">{{ $ct->trang_thai }}</td>
                                <td class="px-4 py-2.5 text-right">{{ $tien($ct->tien_san) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-gray-600">Tiền sân</span><span>{{ $tien($don->tien_san) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-600">Giảm giá {{ $don->khuyenMai ? '('.$don->khuyenMai->ma_code.')' : '' }}</span><span>-{{ $tien($don->tien_giam) }}</span></div>
                <div class="flex justify-between font-bold border-t border-gray-100 pt-2"><span>Tổng</span><span>{{ $tien($don->tong_thanh_toan) }}</span></div>
                <div class="flex justify-between text-emerald-700 font-semibold"><span>Đã thu (thực nhận)</span><span>{{ $tien($daTra) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-600">Còn phải thu</span><span>{{ $tien($conLai) }}</span></div>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Lịch sử thanh toán</div>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($don->thanhToans->sortBy('ma_thanh_toan') as $tt)
                            <tr>
                                <td class="px-5 py-2.5">{{ $tt->thoi_gian_thanh_toan?->format('H:i d/m/Y') }}</td>
                                <td class="px-5 py-2.5">{{ $tt->phuong_thuc === 'TIEN_MAT' ? 'Tiền mặt' : 'Chuyển khoản' }} @if ($tt->ma_giao_dich) <span class="text-xs text-gray-500 font-mono">({{ $tt->ma_giao_dich }})</span> @endif</td>
                                <td class="px-5 py-2.5 text-xs text-gray-500">{{ $tt->nguoiXacNhan?->ho_ten }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold">{{ $tien($tt->so_tien) }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-5 py-4 text-gray-500">Chưa nhận khoản tiền nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            @if ($coTheThu)
                <form method="POST" action="{{ route('quan-tri.don-dat-san.xac-nhan-thanh-toan', $don) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
                    @csrf
                    <h3 class="font-semibold text-gray-800">Xác nhận đã nhận tiền</h3>
                    <p class="text-xs text-gray-500">Nhập đúng số tiền thực nhận. Nhận một phần = đặt cọc; phần còn lại thu sau.</p>
                    <div>
                        <label for="so_tien" class="block text-xs font-semibold text-gray-600 mb-1">Số tiền (đ)</label>
                        <input id="so_tien" name="so_tien" inputmode="numeric" required value="{{ old('so_tien', (int) $conLai) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                    </div>
                    <div>
                        <label for="phuong_thuc" class="block text-xs font-semibold text-gray-600 mb-1">Phương thức</label>
                        <select id="phuong_thuc" name="phuong_thuc" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="TIEN_MAT" @selected(old('phuong_thuc') === 'TIEN_MAT')>Tiền mặt</option>
                            <option value="CHUYEN_KHOAN" @selected(old('phuong_thuc') === 'CHUYEN_KHOAN')>Chuyển khoản</option>
                        </select>
                    </div>
                    <div>
                        <label for="ma_giao_dich" class="block text-xs font-semibold text-gray-600 mb-1">Mã giao dịch ngân hàng (nếu chuyển khoản)</label>
                        <input id="ma_giao_dich" name="ma_giao_dich" maxlength="100" value="{{ old('ma_giao_dich') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                    </div>
                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Xác nhận đã nhận tiền</button>
                </form>
            @elseif ($coTheXacNhan0d)
                <form method="POST" action="{{ route('quan-tri.don-dat-san.xac-nhan-thanh-toan', $don) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
                    @csrf
                    <input type="hidden" name="so_tien" value="0">
                    <input type="hidden" name="phuong_thuc" value="TIEN_MAT">
                    <p class="text-sm text-gray-600">Đơn được giảm 100%, không cần thu tiền.</p>
                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Xác nhận đơn</button>
                </form>
            @endif

            @if ($coTheHuy)
                <form method="POST" action="{{ route('quan-tri.don-dat-san.huy', $don) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3" onsubmit="return confirm('Hủy đơn {{ $don->ma_don_code }}?');">
                    @csrf
                    <h3 class="font-semibold text-gray-800">Hủy đơn</h3>
                    <p class="text-xs text-gray-500">Tiền đã thu (tiền cọc) vẫn được lưu trong lịch sử thanh toán.</p>
                    <textarea name="ly_do_huy" rows="2" maxlength="1000" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="Lý do hủy"></textarea>
                    <button type="submit" class="w-full bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-medium px-4 py-2 rounded-lg text-sm cursor-pointer">Hủy đơn</button>
                </form>
            @elseif ($don->ly_do_huy)
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 text-sm text-gray-600">Lý do hủy: {{ $don->ly_do_huy }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
