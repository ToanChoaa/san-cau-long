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

    @if ($don->ma_lich_co_dinh)
        <div class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
            Đơn tháng <strong>{{ $don->ky_lich_co_dinh?->format('m/Y') }}</strong> của lịch đặt cố định hàng tuần (giá cố định). Đóng tiền tháng này để giữ sân; đơn tháng sau được tạo trước khi hết tháng.
        </div>
    @endif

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
                @if ($don->laDonPhaiHoanTien())
                    <div class="flex justify-between"><span class="text-gray-600">Đã hoàn cho khách</span><span>{{ $tien($daHoan) }}</span></div>
                    <div class="flex justify-between font-semibold {{ $phaiHoan > 0 ? 'text-rose-700' : 'text-gray-700' }}"><span>Còn phải hoàn</span><span>{{ $tien($phaiHoan) }}</span></div>
                    <p class="text-xs text-gray-500">Đơn đã hủy / hết hạn: toàn bộ tiền đã thu phải hoàn lại cho khách và không tính vào doanh thu.</p>
                @else
                    <div class="flex justify-between"><span class="text-gray-600">Còn phải thu</span><span>{{ $tien($conLai) }}</span></div>
                    @if ($daTra <= 0 && $conLai > 0)
                        <div class="flex justify-between text-amber-700"><span>Cọc tối thiểu (50%)</span><span>{{ $tien($cocToiThieu) }}</span></div>
                    @endif
                @endif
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

            @if ($don->hoanTiens->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-3 border-b border-gray-100 font-semibold text-gray-800">Lịch sử hoàn tiền</div>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($don->hoanTiens->sortBy('ma_hoan_tien') as $ht)
                                <tr>
                                    <td class="px-5 py-2.5">{{ $ht->thoi_gian_hoan?->format('H:i d/m/Y') }}</td>
                                    <td class="px-5 py-2.5">
                                        {{ $ht->phuong_thuc === 'TIEN_MAT' ? 'Tiền mặt' : 'Chuyển khoản' }}
                                        @if ($ht->ma_giao_dich) <span class="text-xs text-gray-500 font-mono">({{ $ht->ma_giao_dich }})</span> @endif
                                        @if ($ht->tai_khoan_nhan) <div class="text-xs text-gray-500">Nhận: {{ $ht->tai_khoan_nhan }}</div> @endif
                                    </td>
                                    <td class="px-5 py-2.5 text-xs text-gray-500">{{ $ht->nguoiThucHien?->ho_ten }}</td>
                                    <td class="px-5 py-2.5 text-right font-semibold text-rose-700">-{{ $tien($ht->so_tien) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            @if (in_array($don->trang_thai, ['DA_XAC_NHAN', 'DA_NHAN_SAN'], true))
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
                    <h3 class="font-semibold text-gray-800">Vận hành tại sân</h3>
                    @if ($don->trang_thai === 'DA_XAC_NHAN')
                        <form method="POST" action="{{ route('quan-tri.don-dat-san.nhan-san', $don) }}">
                            @csrf
                            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Khách đã nhận sân</button>
                        </form>
                        <p class="text-xs text-gray-500">Chỉ bấm vào đúng ngày chơi.</p>
                    @else
                        <form method="POST" action="{{ route('quan-tri.don-dat-san.hoan-thanh', $don) }}">
                            @csrf
                            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Hoàn thành</button>
                        </form>
                        @if ($conLai > 0)
                            <p class="text-xs text-amber-700">Khách còn nợ {{ $tien($conLai) }}: thu đủ trước khi hoàn thành.</p>
                        @endif
                    @endif
                </div>
            @endif

            @if ($coTheThu)
                <form method="POST" action="{{ route('quan-tri.don-dat-san.xac-nhan-thanh-toan', $don) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3">
                    @csrf
                    <h3 class="font-semibold text-gray-800">Xác nhận đã nhận tiền</h3>
                    <p class="text-xs text-gray-500">Nhập đúng số tiền thực nhận. Nhận một phần = đặt cọc (lần đầu tối thiểu {{ $tien($cocToiThieu) }}, tức 50% tổng); phần còn lại thu sau.</p>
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

            @if ($phaiHoan > 0)
                <form method="POST" action="{{ route('quan-tri.don-dat-san.hoan-tien', $don) }}" class="bg-white rounded-xl border-2 border-rose-200 shadow-sm p-5 space-y-3">
                    @csrf
                    <h3 class="font-semibold text-rose-700">Hoàn tiền cho khách</h3>
                    <p class="text-xs text-gray-500">Chuyển khoản lại cho khách rồi ghi nhận ở đây. Còn phải hoàn: <strong>{{ $tien($phaiHoan) }}</strong>.</p>
                    <div>
                        <label for="hoan_so_tien" class="block text-xs font-semibold text-gray-600 mb-1">Số tiền đã hoàn (đ)</label>
                        <input id="hoan_so_tien" name="so_tien" inputmode="numeric" required value="{{ (int) $phaiHoan }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                    </div>
                    <div>
                        <label for="hoan_phuong_thuc" class="block text-xs font-semibold text-gray-600 mb-1">Phương thức</label>
                        <select id="hoan_phuong_thuc" name="phuong_thuc" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="CHUYEN_KHOAN">Chuyển khoản</option>
                            <option value="TIEN_MAT">Tiền mặt</option>
                        </select>
                    </div>
                    <div>
                        <label for="tai_khoan_nhan" class="block text-xs font-semibold text-gray-600 mb-1">Tài khoản khách nhận (ngân hàng, số TK, tên)</label>
                        <input id="tai_khoan_nhan" name="tai_khoan_nhan" maxlength="255" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div>
                        <label for="hoan_ma_giao_dich" class="block text-xs font-semibold text-gray-600 mb-1">Mã giao dịch chuyển khoản</label>
                        <input id="hoan_ma_giao_dich" name="ma_giao_dich" maxlength="100" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                    </div>
                    <button type="submit" class="w-full bg-rose-600 hover:bg-rose-700 text-white font-semibold px-4 py-2.5 rounded-lg text-sm cursor-pointer">Xác nhận đã hoàn tiền</button>
                </form>
            @endif

            @if ($don->laDonPhaiHoanTien())
                <details class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <summary class="font-semibold text-gray-800 cursor-pointer text-sm">Khách chuyển khoản sau khi đơn đã hủy / hết hạn?</summary>
                    <form method="POST" action="{{ route('quan-tri.don-dat-san.ghi-nhan-tien-sau-huy', $don) }}" class="space-y-3 mt-3">
                        @csrf
                        <p class="text-xs text-gray-500">Ghi lại khoản tiền đã về để hoàn cho khách. Đơn không được khôi phục và khoản này không tính doanh thu.</p>
                        <input name="so_tien" inputmode="numeric" required placeholder="Số tiền (đ)" aria-label="Số tiền khách đã chuyển" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                        <input type="hidden" name="phuong_thuc" value="CHUYEN_KHOAN">
                        <input name="ma_giao_dich" maxlength="100" placeholder="Mã giao dịch" aria-label="Mã giao dịch" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono">
                        <button type="submit" class="w-full bg-gray-800 hover:bg-gray-900 text-white font-medium px-4 py-2 rounded-lg text-sm cursor-pointer">Ghi nhận tiền đã về</button>
                    </form>
                </details>
            @endif

            @if ($coTheHuy)
                <form method="POST" action="{{ route('quan-tri.don-dat-san.huy', $don) }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3" onsubmit="return confirm('Hủy đơn {{ $don->ma_don_code }}?');">
                    @csrf
                    <h3 class="font-semibold text-gray-800">Hủy đơn</h3>
                    <p class="text-xs text-gray-500">Tiền đã thu (kể cả tiền cọc) được giữ trong lịch sử và chuyển thành tiền phải hoàn cho khách.</p>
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
