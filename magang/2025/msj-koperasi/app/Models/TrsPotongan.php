<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TrsPotongan extends Model
{
    use HasFactory;
    public const TABLE = 'trs_potongan';

    public const FIELD_PERIODE = 'periode';
    public const FIELD_NIK = 'nik';
    public const FIELD_ANGSURAN_KE = 'angsuran_ke';
    public const FIELD_SIMPANAN = 'simpanan';
    public const FIELD_CICILAN_PINJAMAN = 'cicilan_pinjaman';
    public const FIELD_TOTAL_POTONGAN = 'total_potongan';
    public const FIELD_KETERANGAN = 'keterangan';
    public const FIELD_ISACTIVE = 'isactive';
    public const FIELD_CREATED_AT = 'created_at';
    public const FIELD_UPDATED_AT = 'updated_at';
    public const FIELD_USER_CREATE = 'user_create';
    public const FIELD_USER_UPDATE = 'user_update';

    protected $table = self::TABLE;

    protected $primaryKey = [self::FIELD_PERIODE, self::FIELD_NIK];
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        self::FIELD_PERIODE,
        self::FIELD_NIK,
        self::FIELD_SIMPANAN,
        self::FIELD_CICILAN_PINJAMAN,
        self::FIELD_ANGSURAN_KE,
        self::FIELD_TOTAL_POTONGAN,
        self::FIELD_KETERANGAN,
        self::FIELD_ISACTIVE,
        self::FIELD_USER_CREATE,
        self::FIELD_USER_UPDATE,
    ];

    protected $casts = [
        self::FIELD_SIMPANAN => 'decimal:2',
        self::FIELD_CICILAN_PINJAMAN => 'decimal:2',
        self::FIELD_TOTAL_POTONGAN => 'decimal:2',
        self::FIELD_ANGSURAN_KE => 'integer',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    public function anggota()
    {
        return $this->belongsTo(MstAnggota::class, self::FIELD_NIK, MstAnggota::FIELD_NIK);
    }

    public function getKey()
    {
        return [
            self::FIELD_PERIODE => $this->{self::FIELD_PERIODE},
            self::FIELD_NIK => $this->{self::FIELD_NIK},
        ];
    }

    protected function setKeysForSaveQuery($query)
    {
        $query->where(self::FIELD_PERIODE, $this->{self::FIELD_PERIODE})
            ->where(self::FIELD_NIK, $this->{self::FIELD_NIK});
        return $query;
    }
}
