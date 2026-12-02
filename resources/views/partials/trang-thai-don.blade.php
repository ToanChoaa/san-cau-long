{{-- Nhãn trạng thái đơn đặt sân. Biến: $don (DonDatSan) --}}
@php
    $quaHanGiuCho = $don->daQuaHanGiuCho();
    [$nhan, $mau] = match (true) {
        $quaHanGiuCho => ['Hết hạn giữ chỗ', 'bg-gray-100 text-gray-700 border-gray-300'],
        $don->trang_thai === 'GIU_CHO' => ['Đang giữ chỗ', 'bg-amber-50 text-amber-700 border-amber-200'],
        $don->trang_thai === 'DA_XAC_NHAN' => ['Đã xác nhận', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        $don->trang_thai === 'DA_NHAN_SAN' => ['Đã nhận sân', 'bg-blue-50 text-blue-700 border-blue-200'],
        $don->trang_thai === 'HOAN_THANH' => ['Hoàn thành', 'bg-indigo-50 text-indigo-700 border-indigo-200'],
        $don->trang_thai === 'DA_HUY' => ['Đã hủy', 'bg-rose-50 text-rose-700 border-rose-200'],
        default => ['Hết hạn', 'bg-gray-100 text-gray-700 border-gray-300'],
    };
@endphp
<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $mau }}">{{ $nhan }}</span>
