<?php

namespace App\Http\Controllers\QuanTri;

use App\Http\Controllers\Controller;
use App\Models\BangGiaSan;
use App\Models\CoSoSan;
use App\Models\NguoiDung;
use App\Models\San;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BangGiaController extends Controller
{
    /**
     * Hiển thị bảng giá của một sân thuộc cơ sở.
     * Sắp xếp theo gio_bat_dau, sau đó gio_ket_thuc.
     * Nhóm qua Collection: loai_ngay -> loai_khach.
     */
    public function index(Request $request, CoSoSan $coSo, San $san): View
    {
        /** @var NguoiDung $user */
        $user = Auth::user();

        // Kiểm tra quyền của OWNER trên cơ sở
        if ($user->isOwner() && (int) $coSo->ma_chu_san !== (int) $user->ma_nguoi_dung) {
            abort(403, 'Bạn không có quyền xem bảng giá của cơ sở này.');
        }

        // Kiểm tra sân phải thuộc đúng cơ sở
        if ((int) $san->ma_co_so !== (int) $coSo->ma_co_so) {
            abort(404, 'Sân không thuộc cơ sở này.');
        }

        // Truy vấn danh sách bảng giá của sân (1 query duy nhất)
        $danhSachBangGia = $san->bangGiaSans()
            ->orderBy('gio_bat_dau')
            ->orderBy('gio_ket_thuc')
            ->get();

        // Nhóm theo loai_ngay rồi nhóm tiếp theo loai_khach
        $bangGiaNhom = $danhSachBangGia
            ->groupBy('loai_ngay')
            ->map(function ($itemsTheoNgay) {
                return $itemsTheoNgay->groupBy('loai_khach');
            });

        $danhSachLoaiNgay = BangGiaSan::DANH_SACH_LOAI_NGAY;
        $danhSachLoaiKhach = BangGiaSan::DANH_SACH_LOAI_KHACH;

        return view('quan-tri.bang-gia.index', compact(
            'coSo',
            'san',
            'danhSachBangGia',
            'bangGiaNhom',
            'danhSachLoaiNgay',
            'danhSachLoaiKhach'
        ));
    }
}
