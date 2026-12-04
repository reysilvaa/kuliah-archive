<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MstPeriode extends Model
{
    use HasFactory;
    public const TABLE = 'mst_periode';

    public const FIELD_ID = 'id';
    public const FIELD_PERIODE_PENCAIRAN = 'periode_pencairan';
    public const FIELD_ISACTIVE = 'isactive';
    public const FIELD_CREATED_AT = 'created_at';
    public const FIELD_UPDATED_AT = 'updated_at';
    public const FIELD_USER_CREATE = 'user_create';
    public const FIELD_USER_UPDATE = 'user_update';

    protected $table = self::TABLE;

    protected $primaryKey = self::FIELD_ID;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $casts = [
        self::FIELD_PERIODE_PENCAIRAN => 'string',
        self::FIELD_CREATED_AT => 'datetime',
        self::FIELD_UPDATED_AT => 'datetime',
    ];

    protected $fillable = [
        self::FIELD_ID,
        self::FIELD_PERIODE_PENCAIRAN,
        self::FIELD_ISACTIVE,
        self::FIELD_USER_CREATE,
        self::FIELD_USER_UPDATE,
    ];

    public function getFormattedPeriodeAttribute()
    {
        $bulan_names = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        if (strlen($this->periode_pencairan) === 6) {
            $bulan = substr($this->periode_pencairan, 0, 2);
            $tahun = substr($this->periode_pencairan, 2, 4);

            return ($bulan_names[$bulan] ?? 'Unknown') . ' ' . $tahun;
        }

        return $this->periode_pencairan;
    }

    public function getTahunAttribute()
    {
        if (strlen($this->periode_pencairan) === 6) {
            return substr($this->periode_pencairan, 2, 4);
        }

        return null;
    }

    public function getBulanAttribute()
    {
        if (strlen($this->periode_pencairan) === 6) {
            return substr($this->periode_pencairan, 0, 2);
        }

        return null;
    }
}
