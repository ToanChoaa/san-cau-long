{{--
    Bảng lưới giờ dùng chung (trang khách /dat-san và trang đặt tại quầy).
    Biến: $luoi (từ LuoiGioService::dungLuoi), $daChon (Collection các giá trị "maSan|HH:MM" đã chọn).
    Ô trống là checkbox name="o[]" nên phải đặt partial bên trong một <form>.
--}}
@use('App\Services\DatSan\LuoiGioService')
@php
    $mauO = [
        LuoiGioService::DA_DAT => 'bg-rose-100 text-rose-400',
        LuoiGioService::DANG_GIU => 'bg-amber-100 text-amber-500',
        LuoiGioService::KHOA => 'bg-gray-300 text-gray-500',
        LuoiGioService::DA_QUA => 'bg-gray-100 text-gray-300',
    ];
@endphp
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

<div class="flex flex-wrap gap-4 text-xs text-gray-600 mt-3">
    <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded border border-emerald-300 bg-white"></span>Trống</span>
    <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-emerald-600"></span>Đang chọn</span>
    <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-rose-100"></span>Đã có người đặt</span>
    <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-amber-100"></span>Đang được giữ chỗ</span>
    <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-gray-300"></span>Bảo trì</span>
    <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-gray-100"></span>Đã qua giờ</span>
</div>

<script>
    (function () {
        const cacO = document.querySelectorAll('.o-gio');
        const capNhat = () => {
            const soO = Array.from(cacO).filter((o) => o.checked).length;
            document.querySelectorAll('[data-so-o]').forEach((el) => { el.textContent = soO; });
            document.querySelectorAll('[data-so-gio]').forEach((el) => { el.textContent = (soO / 2).toString().replace('.', ','); });
        };
        cacO.forEach((o) => o.addEventListener('change', capNhat));
        capNhat();
    })();
</script>
