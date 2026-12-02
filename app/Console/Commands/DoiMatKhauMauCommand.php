<?php

namespace App\Console\Commands;

use App\Models\NguoiDung;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Việc bắt buộc trước khi đưa lên mạng (AGENTS.md): đổi mọi tài khoản còn dùng mật khẩu mẫu
 * (mặc định "123456") sang mật khẩu mạnh ngẫu nhiên, in ra để chuyển cho từng người.
 *
 *   php artisan tai-khoan:doi-mat-khau-mau --thu      (chỉ liệt kê, không đổi)
 *   php artisan tai-khoan:doi-mat-khau-mau            (đổi thật, có hỏi xác nhận)
 */
class DoiMatKhauMauCommand extends Command
{
    protected $signature = 'tai-khoan:doi-mat-khau-mau
        {--mat-khau-mau=123456 : Mật khẩu mẫu cần thay}
        {--thu : Chỉ liệt kê tài khoản bị ảnh hưởng, không đổi gì}';

    protected $description = 'Đổi mọi tài khoản đang dùng mật khẩu mẫu sang mật khẩu mạnh ngẫu nhiên';

    public function handle(): int
    {
        $matKhauMau = (string) $this->option('mat-khau-mau');

        $biAnhHuong = NguoiDung::query()
            ->whereNotNull('mat_khau_hash')
            ->get()
            ->filter(fn (NguoiDung $u) => Hash::check($matKhauMau, $u->mat_khau_hash));

        if ($biAnhHuong->isEmpty()) {
            $this->info('Không còn tài khoản nào dùng mật khẩu mẫu.');

            return self::SUCCESS;
        }

        if ($this->option('thu')) {
            $this->table(['Email', 'SĐT', 'Vai trò'], $biAnhHuong->map(fn (NguoiDung $u) => [$u->email, $u->so_dien_thoai, $u->vaiTro?->ma_code])->all());
            $this->warn("{$biAnhHuong->count()} tài khoản đang dùng mật khẩu mẫu (chế độ thử, chưa đổi gì).");

            return self::SUCCESS;
        }

        if (! $this->confirm("Đổi mật khẩu {$biAnhHuong->count()} tài khoản? Mật khẩu mới chỉ hiện MỘT lần.", true)) {
            return self::FAILURE;
        }

        $dong = [];
        foreach ($biAnhHuong as $u) {
            $matKhauMoi = Str::password(14, symbols: false);
            $u->forceFill(['mat_khau_hash' => $matKhauMoi])->save(); // cast 'hashed' tự băm
            $dong[] = [$u->email, $u->so_dien_thoai, $u->vaiTro?->ma_code, $matKhauMoi];
        }

        $this->table(['Email', 'SĐT', 'Vai trò', 'Mật khẩu mới'], $dong);
        $this->warn('Lưu lại và gửi riêng cho từng người, sau đó họ nên tự đổi ở trang Tài khoản.');

        return self::SUCCESS;
    }
}
