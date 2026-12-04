<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrsCicilan extends Model
{
    use HasFactory;

    public const TABLE = 'trs_cicilan';

    public const FIELD_NOMOR_PINJAMAN = 'nomor_pinjaman';

    public const FIELD_NIK = 'nik';

    public const FIELD_PERIODE = 'periode';

    public const FIELD_ANGSURAN_KE = 'angsuran_ke';

    public const FIELD_NOMINAL_POKOK = 'nominal_pokok';

    public const FIELD_BUNGA_RP = 'bunga_rp';

    public const FIELD_TOTAL_ANGSURAN = 'total_angsuran';

    public const FIELD_ISBAYAR = 'isbayar';

    public const FIELD_ISACTIVE = 'isactive';

    public const FIELD_CREATED_AT = 'created_at';

    public const FIELD_UPDATED_AT = 'updated_at';

    public const FIELD_USER_CREATE = 'user_create';

    public const FIELD_USER_UPDATE = 'user_update';

    protected $table = self::TABLE;

    protected $primaryKey = [self::FIELD_NOMOR_PINJAMAN, self::FIELD_NIK, self::FIELD_PERIODE, self::FIELD_ANGSURAN_KE];

    public $incrementing = false;

    protected $keyType = 'string';

    protected $casts = [
        self::FIELD_ANGSURAN_KE => 'int',
        self::FIELD_NOMINAL_POKOK => 'float',
        self::FIELD_BUNGA_RP => 'float',
        self::FIELD_TOTAL_ANGSURAN => 'float',
    ];

    protected $fillable = [
        self::FIELD_NOMOR_PINJAMAN,
        self::FIELD_NIK,
        self::FIELD_PERIODE,
        self::FIELD_ANGSURAN_KE,
        self::FIELD_NOMINAL_POKOK,
        self::FIELD_BUNGA_RP,
        self::FIELD_TOTAL_ANGSURAN,
        self::FIELD_ISBAYAR,
        self::FIELD_ISACTIVE,
        self::FIELD_USER_CREATE,
        self::FIELD_USER_UPDATE,
    ];

    public function mst_anggota()
    {
        return $this->belongsTo(MstAnggota::class, self::FIELD_NIK, MstAnggota::FIELD_NIK);
    }

    public function trs_pinjaman()
    {
        return $this->belongsTo(TrsPinjaman::class, self::FIELD_NOMOR_PINJAMAN, TrsPinjaman::FIELD_NOMOR_PINJAMAN);
    }

    public function getKey()
    {
        return [
            self::FIELD_NOMOR_PINJAMAN => $this->{self::FIELD_NOMOR_PINJAMAN},
            self::FIELD_NIK => $this->{self::FIELD_NIK},
            self::FIELD_PERIODE => $this->{self::FIELD_PERIODE},
            self::FIELD_ANGSURAN_KE => $this->{self::FIELD_ANGSURAN_KE},
        ];
    }

    protected function setKeysForSaveQuery($query)
    {
        $query->where(self::FIELD_NOMOR_PINJAMAN, $this->{self::FIELD_NOMOR_PINJAMAN})
            ->where(self::FIELD_NIK, $this->{self::FIELD_NIK})
            ->where(self::FIELD_PERIODE, $this->{self::FIELD_PERIODE})
            ->where(self::FIELD_ANGSURAN_KE, $this->{self::FIELD_ANGSURAN_KE});

        return $query;
    }
}
