<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrsPelunasan extends Model
{
    use HasFactory;

    public const TABLE = 'trs_pelunasan';

    public const FIELD_ID_TRANSAKSI = 'id_transaksi';

    public const FIELD_NOMOR_PINJAMAN = 'nomor_pinjaman';

    public const FIELD_NIK = 'nik';

    public const FIELD_PERIODE = 'periode';

    public const FIELD_NOMINAL = 'nominal';

    public const FIELD_BUKTI = 'bukti';

    public const FIELD_STS = 'sts';

    public const FIELD_ISACTIVE = 'isactive';

    public const FIELD_CREATED_AT = 'created_at';

    public const FIELD_UPDATED_AT = 'updated_at';

    public const FIELD_USER_CREATE = 'user_create';

    public const FIELD_USER_UPDATE = 'user_update';

    protected $table = self::TABLE;

    protected $primaryKey = self::FIELD_ID_TRANSAKSI;

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        self::FIELD_ID_TRANSAKSI,
        self::FIELD_NOMOR_PINJAMAN,
        self::FIELD_NIK,
        self::FIELD_PERIODE,
        self::FIELD_NOMINAL,
        self::FIELD_BUKTI,
        self::FIELD_STS,
        self::FIELD_ISACTIVE,
        self::FIELD_CREATED_AT,
        self::FIELD_UPDATED_AT,
        self::FIELD_USER_CREATE,
        self::FIELD_USER_UPDATE,
    ];

    protected $casts = [
        self::FIELD_NOMINAL => 'decimal:2',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    public function anggota()
    {
        return $this->belongsTo(MstAnggota::class, self::FIELD_NIK, MstAnggota::FIELD_NIK);
    }

    public function cicilan()
    {
        return $this->belongsTo(TrsCicilan::class)
            ->where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $this->{self::FIELD_NOMOR_PINJAMAN})
            ->where(TrsCicilan::FIELD_NIK, $this->{self::FIELD_NIK})
            ->where(TrsCicilan::FIELD_PERIODE, $this->{self::FIELD_PERIODE});
    }

    public function getCicilanAttribute()
    {
        return TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $this->{self::FIELD_NOMOR_PINJAMAN})
            ->where(TrsCicilan::FIELD_NIK, $this->{self::FIELD_NIK})
            ->where(TrsCicilan::FIELD_PERIODE, $this->{self::FIELD_PERIODE})
            ->first();
    }
}
