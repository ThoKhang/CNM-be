<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailEvent extends Model
{
    public const CHO_XU_LY = 'cho_xu_ly';

    public const DANG_GUI = 'dang_gui';

    public const THANH_CONG = 'thanh_cong';

    public const CHO_THU_LAI = 'cho_thu_lai';

    public const CAN_KIEM_TRA = 'can_kiem_tra';

    public const THAT_BAI_VINH_VIEN = 'that_bai_vinh_vien';

    protected $table = 'su_kien_gui_mail';

    protected $primaryKey = 'ma_su_kien';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['ma_su_kien', 'loai_su_kien', 'ma_nguoi_nhan', 'du_lieu_an_toan'];

    protected $casts = [
        'ma_nguoi_nhan' => 'integer',
        'du_lieu_an_toan' => 'array',
        'so_lan_thu' => 'integer',
        'lan_gui_cuoi_luc' => 'datetime',
        'thu_lai_luc' => 'datetime',
        'dispatch_lai_sau' => 'datetime',
        'ngay_tao' => 'datetime',
    ];
}
