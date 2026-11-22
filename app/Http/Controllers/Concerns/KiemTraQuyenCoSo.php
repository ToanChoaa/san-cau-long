<?php

namespace App\Http\Controllers\Concerns;

use App\Models\CoSoSan;
use App\Models\NguoiDung;

/**
 * Logic kiểm tra quyền trên một cơ sở, dùng chung cho các controller quản trị.
 */
trait KiemTraQuyenCoSo
{
    /**
     * Hiện tại chỉ OWNER bị giới hạn (chỉ thao tác cơ sở của mình).
     * ADMIN và STAFF vẫn xem được mọi cơ sở như trước.
     *
     * Khi bắt đầu làm đặt sân tại quầy / quản lý đơn, đổi sang
     * $user->coQuyenTrenCoSo($coSo) để STAFF cũng chỉ thao tác cơ sở của mình.
     */
    protected function kiemTraQuyenCoSo(NguoiDung $user, CoSoSan $coSo): void
    {
        if ($user->isOwner() && ! $user->coQuyenTrenCoSo($coSo)) {
            abort(403, 'Bạn không có quyền quản lý cơ sở này.');
        }
    }
}
