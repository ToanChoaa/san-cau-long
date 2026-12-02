{{-- Thông báo flash (thanh_cong / loi) và lỗi validate cho các trang khách --}}
@if (session('thanh_cong'))
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
        {{ session('thanh_cong') }}
    </div>
@endif

@if (session('loi'))
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
        {{ session('loi') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($errors->all() as $loi)
                <li>{{ $loi }}</li>
            @endforeach
        </ul>
    </div>
@endif
