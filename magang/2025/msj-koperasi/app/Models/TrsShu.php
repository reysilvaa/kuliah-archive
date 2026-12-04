<?php


namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TrsShu extends Model
{
    use HasFactory;
    public const TABLE = 'trs_shu';

    public const FIELD_ID = 'id';
    public const FIELD_PERIODE = 'periode';
    public const FIELD_NIK = 'nik';
    public const FIELD_SIMPANAN_TOTAL = 'simpanan_total';
    public const FIELD_BUNGA_TOTAL = 'bunga_total';
    public const FIELD_HASIL_PERSEN_SIMPANAN = 'hasil_persen_simpanan';
    public const FIELD_HASIL_PERSEN_BUNGA = 'hasil_persen_bunga';
    public const FIELD_TOTAL_SHU = 'total_shu';
    public const FIELD_ISACTIVE = 'isactive';
    public const FIELD_CREATED_AT = 'created_at';
    public const FIELD_UPDATED_AT = 'updated_at';
    public const FIELD_USER_CREATE = 'user_create';
    public const FIELD_USER_UPDATE = 'user_update';

    protected $table = self::TABLE;

    protected $casts = [
        self::FIELD_SIMPANAN_TOTAL => 'float',
        self::FIELD_BUNGA_TOTAL => 'float',
        self::FIELD_HASIL_PERSEN_SIMPANAN => 'float',
        self::FIELD_HASIL_PERSEN_BUNGA => 'float',
        self::FIELD_TOTAL_SHU => 'float',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    protected $fillable = [
        self::FIELD_PERIODE,
        self::FIELD_NIK,
        self::FIELD_SIMPANAN_TOTAL,
        self::FIELD_BUNGA_TOTAL,
        self::FIELD_HASIL_PERSEN_SIMPANAN,
        self::FIELD_HASIL_PERSEN_BUNGA,
        self::FIELD_TOTAL_SHU,
        self::FIELD_ISACTIVE,
        self::FIELD_USER_CREATE,
        self::FIELD_USER_UPDATE,
    ];

    public function mst_anggota()
    {
        return $this->belongsTo(MstAnggota::class, self::FIELD_NIK, MstAnggota::FIELD_NIK);
    }
}
