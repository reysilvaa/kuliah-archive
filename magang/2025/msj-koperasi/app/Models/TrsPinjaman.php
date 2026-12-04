<?php


namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrsPinjaman extends Model
{
    use HasFactory;

    public const TABLE = 'trs_pinjaman';

    public const PRIMARY_KEY = 'nomor_pinjaman';

    public const FIELD_NOMOR_PINJAMAN = 'nomor_pinjaman';

    public const FIELD_NIK = 'nik';

    public const FIELD_STATUS = 'status';

    public const FIELD_TENOR_PINJAMAN = 'tenor_pinjaman';

    public const FIELD_JUMLAH_PAKET_DIPILIH = 'jumlah_paket_dipilih';

    public const FIELD_NOMINAL_PINJAMAN = 'nominal_pinjaman';

    public const FIELD_BUNGA_PINJAMAN = 'bunga_pinjaman';

    public const FIELD_TOTAL_PINJAMAN = 'total_pinjaman';

    public const FIELD_TUJUAN_PINJAMAN = 'tujuan_pinjaman';

    public const FIELD_JENIS_PENGAJUAN = 'jenis_pengajuan';

    public const FIELD_CATATAN_APPROVAL = 'catatan_approval';

    public const FIELD_TANGGAL_PENGAJUAN = 'tanggal_pengajuan';

    public const FIELD_TANGGAL_APPROVAL = 'tanggal_approval';

    public const FIELD_PERIODE = 'periode_pencairan';

    public const FIELD_NOMINAL_TRANSFER = 'nominal_transfer';

    public const FIELD_BUKTI_TRANSFER = 'bukti_transfer';

    public const FIELD_TANGGAL_TRANSFER = 'tanggal_transfer';

    public const FIELD_KESALAHAN_BUKTI_TRANSFER = 'kesalahan_bukti_transfer';

    public const FIELD_TANGGAL_SALAH_TRANSFER = 'tanggal_salah_transfer';

    public const FIELD_CATATAN_TRANSFER = 'catatan_transfer';

    public const FIELD_ISACTIVE = 'isactive';

    public const FIELD_CREATED_AT = 'created_at';

    public const FIELD_UPDATED_AT = 'updated_at';

    public const FIELD_USER_CREATE = 'user_create';

    public const FIELD_USER_UPDATE = 'user_update';

    protected $table = self::TABLE;

    protected $primaryKey = self::PRIMARY_KEY;

    public $incrementing = false;

    protected $casts = [
        self::FIELD_JUMLAH_PAKET_DIPILIH => 'int',
        self::FIELD_STATUS => 'string',
        self::FIELD_TENOR_PINJAMAN => 'int',
        self::FIELD_NOMINAL_PINJAMAN => 'decimal:2',
        self::FIELD_BUNGA_PINJAMAN => 'decimal:2',
        self::FIELD_TOTAL_PINJAMAN => 'decimal:2',
        self::FIELD_NOMINAL_TRANSFER => 'decimal:2',
        self::FIELD_TANGGAL_PENGAJUAN => 'datetime',
        self::FIELD_TANGGAL_APPROVAL => 'datetime',
        self::FIELD_TANGGAL_TRANSFER => 'datetime',
        self::FIELD_TANGGAL_SALAH_TRANSFER => 'datetime',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    protected $fillable = [
        self::FIELD_NOMOR_PINJAMAN,
        self::FIELD_NIK,
        self::FIELD_STATUS,
        self::FIELD_TENOR_PINJAMAN,
        self::FIELD_JUMLAH_PAKET_DIPILIH,
        self::FIELD_NOMINAL_PINJAMAN,
        self::FIELD_BUNGA_PINJAMAN,
        self::FIELD_TOTAL_PINJAMAN,
        self::FIELD_TUJUAN_PINJAMAN,
        self::FIELD_JENIS_PENGAJUAN,
        self::FIELD_CATATAN_APPROVAL,
        self::FIELD_TANGGAL_PENGAJUAN,
        self::FIELD_TANGGAL_APPROVAL,
        self::FIELD_PERIODE,
        self::FIELD_NOMINAL_TRANSFER,
        self::FIELD_BUKTI_TRANSFER,
        self::FIELD_TANGGAL_TRANSFER,
        self::FIELD_KESALAHAN_BUKTI_TRANSFER,
        self::FIELD_TANGGAL_SALAH_TRANSFER,
        self::FIELD_ISACTIVE,
        self::FIELD_USER_CREATE,
        self::FIELD_USER_UPDATE,
    ];

    public function anggota()
    {
        return $this->belongsTo(MstAnggota::class, self::FIELD_NIK, MstAnggota::FIELD_NIK);
    }

    public function trs_cicilans()
    {
        return $this->hasMany(TrsCicilan::class, TrsCicilan::FIELD_NOMOR_PINJAMAN, self::FIELD_NOMOR_PINJAMAN);
    }

    public function trs_pelunasans()
    {
        return $this->hasMany(TrsPelunasan::class, TrsPelunasan::FIELD_NOMOR_PINJAMAN, self::FIELD_NOMOR_PINJAMAN);
    }
}
