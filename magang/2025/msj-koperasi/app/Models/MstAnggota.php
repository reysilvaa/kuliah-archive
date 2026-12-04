<?php


namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MstAnggota extends Model
{
    use HasFactory;

    public const TABLE = 'mst_anggota';

    public const FIELD_NIK = 'nik';

    public const FIELD_USER_ID = 'user_id';

    public const FIELD_NAMA_LENGKAP = 'nama_lengkap';

    public const FIELD_JENIS_KELAMIN = 'jenis_kelamin';

    public const FIELD_TANGGAL_LAHIR = 'tanggal_lahir';

    public const FIELD_NO_TELP = 'no_telp';

    public const FIELD_EMAIL = 'email';

    public const FIELD_ALAMAT = 'alamat';

    public const FIELD_DEPARTEMEN = 'departemen';

    public const FIELD_JABATAN = 'jabatan';

    public const FIELD_BAGIAN = 'bagian';

    public const FIELD_TANGGAL_BERGABUNG = 'tanggal_bergabung';

    public const FIELD_NO_REKENING = 'no_rekening';

    public const FIELD_NAMA_BANK = 'nama_bank';

    public const FIELD_NAMA_PEMILIK_REKENING = 'nama_pemilik_rekening';

    public const FIELD_NO_KTP = 'no_ktp';

    public const FIELD_FOTO_KTP = 'foto_ktp';

    public const FIELD_ISACTIVE = 'isactive';

    public const FIELD_CREATED_AT = 'created_at';

    public const FIELD_UPDATED_AT = 'updated_at';

    public const FIELD_USER_CREATE = 'user_create';

    public const FIELD_USER_UPDATE = 'user_update';

    protected $table = self::TABLE;

    protected $primaryKey = self::FIELD_NIK;

    public $incrementing = false;

    protected $casts = [
        self::FIELD_USER_ID => 'int',
        self::FIELD_TANGGAL_LAHIR => 'datetime',
        self::FIELD_TANGGAL_BERGABUNG => 'datetime',
    ];

    protected $fillable = [
        self::FIELD_NIK,
        self::FIELD_USER_ID,
        self::FIELD_NAMA_LENGKAP,
        self::FIELD_JENIS_KELAMIN,
        self::FIELD_TANGGAL_LAHIR,
        self::FIELD_NO_TELP,
        self::FIELD_EMAIL,
        self::FIELD_ALAMAT,
        self::FIELD_DEPARTEMEN,
        self::FIELD_JABATAN,
        self::FIELD_BAGIAN,
        self::FIELD_TANGGAL_BERGABUNG,
        self::FIELD_NO_REKENING,
        self::FIELD_NAMA_BANK,
        self::FIELD_NAMA_PEMILIK_REKENING,
        self::FIELD_NO_KTP,
        self::FIELD_FOTO_KTP,
        self::FIELD_ISACTIVE,
        self::FIELD_USER_CREATE,
        self::FIELD_USER_UPDATE,
    ];

    public function user()
    {
        return $this->belongsTo(User::class, self::FIELD_USER_ID, 'id');
    }

    public function trs_cicilans()
    {
        return $this->hasMany(TrsCicilan::class, TrsCicilan::FIELD_NIK);
    }

    public function trs_pinjaman()
    {
        return $this->hasMany(TrsPinjaman::class, TrsPinjaman::FIELD_NIK);
    }

    public function trs_potongans()
    {
        return $this->hasMany(TrsPotongan::class, TrsPotongan::FIELD_NIK);
    }

    public function trs_shus()
    {
        return $this->hasMany(TrsShu::class, TrsShu::FIELD_NIK);
    }

    public function karyawan()
    {
        return $this->belongsTo(MstKaryawan::class, self::FIELD_NIK, MstKaryawan::FIELD_NIK);
    }
}
