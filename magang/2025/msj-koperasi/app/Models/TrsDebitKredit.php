<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TrsDebitKredit extends Model
{
    use HasFactory;
    public const TABLE = 'trs_debitkredit';

    public const FIELD_ID_TRANSAKSI = 'id_transaksi';
    public const FIELD_TANGGAL = 'tanggal';
    public const FIELD_TYPE = 'type';
    public const FIELD_NOMINAL = 'nominal';
    public const FIELD_KETERANGAN = 'keterangan';
    public const FIELD_BUKTI_FOTO = 'bukti_foto';
    public const FIELD_ISACTIVE = 'isactive';
    public const FIELD_CREATED_AT = 'created_at';
    public const FIELD_UPDATED_AT = 'updated_at';
    public const FIELD_USER_CREATE = 'user_create';
    public const FIELD_USER_UPDATE = 'user_update';

    protected $table = self::TABLE;

    protected $primaryKey = self::FIELD_ID_TRANSAKSI;

    public $incrementing = false;

    protected $fillable = [
        self::FIELD_ID_TRANSAKSI,
        self::FIELD_TANGGAL,
        self::FIELD_TYPE,
        self::FIELD_NOMINAL,
        self::FIELD_KETERANGAN,
        self::FIELD_BUKTI_FOTO,
        self::FIELD_ISACTIVE,
        self::FIELD_USER_CREATE,
        self::FIELD_USER_UPDATE,
    ];

    protected $casts = [
        self::FIELD_NOMINAL => 'float',
        self::FIELD_TANGGAL => 'date',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];
}
