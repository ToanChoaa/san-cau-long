<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Bảng nguoi_dung - dùng làm model đăng nhập (thay cho User mặc định).
 * Mật khẩu lưu ở cột mat_khau_hash thay cho cột password.
 */
class NguoiDung extends Authenticatable
{
    use Notifiable;

    protected $table = 'nguoi_dung';

    protected $primaryKey = 'ma_nguoi_dung';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    const CREATED_AT = 'ngay_tao';

    const UPDATED_AT = 'ngay_cap_nhat';

    /**
     * Bảng không có cột remember_token => tắt tính năng "ghi nhớ đăng nhập"
     * để Laravel không cố ghi vào cột không tồn tại.
     */
    protected $rememberTokenName = '';

    protected $fillable = [
        'ma_vai_tro',
        'ho_ten',
        'so_dien_thoai',
        'email',
        'mat_khau_hash',
        'anh_dai_dien',
        'trang_thai',
        'da_xac_thuc_dien_thoai',
        'lan_dang_nhap_cuoi',
        'ma_nguoi_tao',
        'ma_co_so',
    ];

    /** Không bao giờ trả mật khẩu ra JSON / mảng. */
    protected $hidden = [
        'mat_khau_hash',
    ];

    protected function casts(): array
    {
        return [
            // Gán mật khẩu thường sẽ tự động được băm (bcrypt).
            'mat_khau_hash' => 'hashed',
            'da_xac_thuc_dien_thoai' => 'boolean',
            'lan_dang_nhap_cuoi' => 'datetime',
            'ngay_tao' => 'datetime',
            'ngay_cap_nhat' => 'datetime',
        ];
    }

    // ----------------------------------------------------------------
    // Xác thực
    // ----------------------------------------------------------------

    /** Tên cột chứa mật khẩu (Laravel dùng khi tự rehash mật khẩu lúc đăng nhập). */
    public function getAuthPasswordName(): string
    {
        return 'mat_khau_hash';
    }

    /** Giá trị mật khẩu đã băm để Auth so sánh. */
    public function getAuthPassword(): ?string
    {
        return $this->mat_khau_hash;
    }

    // ----------------------------------------------------------------
    // Phân quyền theo vai_tro.ma_code
    // ----------------------------------------------------------------

    public function hasRole(string ...$codes): bool
    {
        if (! $this->vaiTro) {
            return false;
        }

        return in_array($this->vaiTro->ma_code, $codes, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(VaiTro::ADMIN);
    }

    public function isOwner(): bool
    {
        return $this->hasRole(VaiTro::OWNER);
    }

    public function isStaff(): bool
    {
        return $this->hasRole(VaiTro::STAFF);
    }

    public function isCustomer(): bool
    {
        return $this->hasRole(VaiTro::CUSTOMER);
    }

    public function isQuanTri(): bool
    {
        return $this->hasRole(VaiTro::ADMIN, VaiTro::OWNER, VaiTro::STAFF);
    }

    /**
     * Người này có quyền thao tác trên cơ sở $coSo không?
     * - ADMIN: mọi cơ sở.
     * - OWNER: chỉ cơ sở do mình làm chủ (co_so_san.ma_chu_san).
     * - STAFF: chỉ cơ sở được gắn (nguoi_dung.ma_co_so).
     * - CUSTOMER: không.
     */
    public function coQuyenTrenCoSo(CoSoSan $coSo): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isOwner()) {
            return (int) $coSo->ma_chu_san === (int) $this->ma_nguoi_dung;
        }

        if ($this->isStaff()) {
            return $this->ma_co_so !== null
                && (int) $this->ma_co_so === (int) $coSo->ma_co_so;
        }

        return false;
    }

    /**
     * Được XEM dữ liệu có phạm vi cơ sở (khuyến mãi, ngày đặc biệt) không?
     * $maCoSo = NULL là dữ liệu chung. Khớp với scopeHienThiCho của trait CoPhamViCoSo.
     */
    public function coQuyenXemTheoPhamVi(?int $maCoSo): bool
    {
        if ($this->isAdmin() || $maCoSo === null) {
            return $this->isQuanTri();
        }

        if ($this->isOwner()) {
            return CoSoSan::where('ma_co_so', $maCoSo)
                ->where('ma_chu_san', $this->ma_nguoi_dung)->exists();
        }

        return $this->isStaff() && (int) $this->ma_co_so === $maCoSo;
    }

    /**
     * Được TẠO/SỬA/TẮT dữ liệu có phạm vi cơ sở không?
     * - ADMIN: tất cả (kể cả dữ liệu chung).
     * - OWNER: chỉ dữ liệu của cơ sở mình sở hữu (dữ liệu chung chỉ được xem).
     * - STAFF, CUSTOMER: không.
     */
    public function coQuyenSuaTheoPhamVi(?int $maCoSo): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isOwner() && $maCoSo !== null) {
            return CoSoSan::where('ma_co_so', $maCoSo)
                ->where('ma_chu_san', $this->ma_nguoi_dung)->exists();
        }

        return false;
    }

    public function coQuyenXemKhuyenMai(KhuyenMai $khuyenMai): bool
    {
        return $this->coQuyenXemTheoPhamVi($khuyenMai->ma_co_so === null ? null : (int) $khuyenMai->ma_co_so);
    }

    public function coQuyenSuaKhuyenMai(KhuyenMai $khuyenMai): bool
    {
        return $this->coQuyenSuaTheoPhamVi($khuyenMai->ma_co_so === null ? null : (int) $khuyenMai->ma_co_so);
    }

    public function coQuyenXemNgayDacBiet(NgayDacBiet $ngay): bool
    {
        return $this->coQuyenXemTheoPhamVi($ngay->ma_co_so === null ? null : (int) $ngay->ma_co_so);
    }

    public function coQuyenSuaNgayDacBiet(NgayDacBiet $ngay): bool
    {
        return $this->coQuyenSuaTheoPhamVi($ngay->ma_co_so === null ? null : (int) $ngay->ma_co_so);
    }

    /**
     * Các cơ sở người này được vận hành (đặt tại quầy, xem đơn, xem lịch khóa):
     * ADMIN tất cả, OWNER cơ sở mình sở hữu, STAFF cơ sở được gắn, còn lại không có.
     */
    public function coSoDuocQuanLy()
    {
        $query = CoSoSan::query()->orderBy('ten_co_so');

        if ($this->isAdmin()) {
            return $query;
        }

        if ($this->isOwner()) {
            return $query->where('ma_chu_san', $this->ma_nguoi_dung);
        }

        return $this->isStaff() && $this->ma_co_so !== null
            ? $query->where('ma_co_so', $this->ma_co_so)
            : $query->whereRaw('1 = 0');
    }

    /** Danh sách cơ sở mà người này được tạo dữ liệu riêng cho (ADMIN: tất cả, OWNER: của mình). */
    public function coSoDuocTaoKhuyenMai()
    {
        $query = CoSoSan::query()->orderBy('ten_co_so');

        if ($this->isAdmin()) {
            return $query;
        }

        return $this->isOwner()
            ? $query->where('ma_chu_san', $this->ma_nguoi_dung)
            : $query->whereRaw('1 = 0');
    }

    // ----------------------------------------------------------------
    // Quan hệ
    // ----------------------------------------------------------------

    public function vaiTro(): BelongsTo
    {
        return $this->belongsTo(VaiTro::class, 'ma_vai_tro', 'ma_vai_tro');
    }

    /** Cơ sở mà nhân viên (STAFF) làm việc; NULL nếu không gắn cơ sở nào. */
    public function coSo(): BelongsTo
    {
        return $this->belongsTo(CoSoSan::class, 'ma_co_so', 'ma_co_so');
    }

    public function nguoiTao(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_tao', 'ma_nguoi_dung');
    }

    public function nguoiDungDaTao(): HasMany
    {
        return $this->hasMany(NguoiDung::class, 'ma_nguoi_tao', 'ma_nguoi_dung');
    }

    public function hoSoChuSan(): HasOne
    {
        return $this->hasOne(HoSoChuSan::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }

    public function hoSoKhachHang(): HasOne
    {
        return $this->hasOne(HoSoKhachHang::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }

    public function coSoSans(): HasMany
    {
        return $this->hasMany(CoSoSan::class, 'ma_chu_san', 'ma_nguoi_dung');
    }

    public function dangKyThanhViens(): HasMany
    {
        return $this->hasMany(DangKyThanhVien::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    public function lichDatCoDinhs(): HasMany
    {
        return $this->hasMany(LichDatCoDinh::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    /** Các đơn mà người này là khách hàng. */
    public function donDatSans(): HasMany
    {
        return $this->hasMany(DonDatSan::class, 'ma_khach_hang', 'ma_nguoi_dung');
    }

    /** Các đơn do người này (nhân viên) tạo tại quầy. */
    public function donDatDaTao(): HasMany
    {
        return $this->hasMany(DonDatSan::class, 'ma_nhan_vien_tao', 'ma_nguoi_dung');
    }

    public function thanhToanDaXacNhan(): HasMany
    {
        return $this->hasMany(ThanhToan::class, 'ma_nguoi_xac_nhan', 'ma_nguoi_dung');
    }
}
