<?php

namespace App\Http\Controllers;

use App\Helpers\Koperasi\Anggota\AnggotaHelper;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\ValidationHelper;
use App\Models\MstAnggota;
use App\Models\MstKaryawan;
use App\Models\TrsPinjaman;
use App\Models\TrsPotongan;
use Illuminate\Support\Facades\Storage;

class AnggotaController extends MSJBaseController
{
    public function index($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $query = MstAnggota::with(['user' => function ($query) {
            $query->select('id', 'username', 'email', 'isactive');
        }])->orderBy(MstAnggota::FIELD_CREATED_AT, 'desc');

        $search = request('search');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where(MstAnggota::FIELD_NIK, 'like', "%{$search}%")
                    ->orWhere(MstAnggota::FIELD_NAMA_LENGKAP, 'like', "%{$search}%")
                    ->orWhere(MstAnggota::FIELD_DEPARTEMEN, 'like', "%{$search}%")
                    ->orWhere(MstAnggota::FIELD_JABATAN, 'like', "%{$search}%")
                    ->orWhere(MstAnggota::FIELD_EMAIL, 'like', "%{$search}%")
                    ->orWhere(MstAnggota::FIELD_NO_TELP, 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $collection = $query->get()->map(function ($anggota) {
            $anggotaArray = $anggota->toArray();
            if ($anggota->user) {
                $anggotaArray['user_username'] = $anggota->user->username;
                $anggotaArray['user_email'] = $anggota->user->email;
                $anggotaArray['user_isactive'] = $anggota->user->isactive;
            } else {
                $anggotaArray['user_username'] = null;
                $anggotaArray['user_email'] = null;
                $anggotaArray['user_isactive'] = null;
            }

            return (object) $anggotaArray;
        });

        $data['table_detail'] = $this->paginate($collection);
        $this->log('V', $data['dmenu'], 'Akses Menu Anggota');

        return view($data['url'], $data);
    }

    public function add($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        if (! $data['table_primary']) {
            return $this->error($data, 'Table structure not found!');
        }

        $this->log('V', $data['dmenu'], 'Akses Form Tambah Anggota');

        return view($data['url'], $data);
    }

    public function store($data)
    {
        if (! $this->auth($data, 'store')) {
            return $this->error($data, 'Not Authorized!', 'store');
        }

        $customRules = [];
        $customMessages = [];

        $nik = request()->input('nik');
        $password = request()->input('password');

        if ($password && $password !== $nik) {
            $customRules['password'] = 'nullable|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/';
            $customMessages['password.min'] = 'Password minimal 8 karakter';
            $customMessages['password.regex'] = 'Password harus mengandung huruf besar, huruf kecil, angka, dan simbol';
        } else {
            $customRules['password'] = 'nullable';
        }

        $validation = ValidationHelper::validate($data['dmenu'], null, $customRules, $customMessages);
        if (! $validation['success']) {
            $errorMessage = $validation['errors']->first();

            return redirect()->back()
                ->withInput()
                ->with('message', $errorMessage)
                ->with('class', 'danger');
        }

        return $this->transaction(function () use ($validation) {
            $requestData = $validation['data'];
            $createUserAccess = $requestData['create_user_access'] ?? '0';

            if (! isset($requestData['isactive'])) {
                $requestData['isactive'] = '1'; // Default to active
            }

            if (request()->hasFile('foto_ktp')) {
                $requestData['foto_ktp'] = request()->file('foto_ktp')->store(KoperasiConstants::UPLOAD_DIR_ANGGOTA, 'public');
            }

            $anggota = AnggotaHelper::create($requestData, $this->getUsername());
            $message = 'Tambah Data Anggota Berhasil!';

            if ($createUserAccess == '1') {
                try {
                    $userData = [];
                    if (isset($requestData['password']) && ! empty($requestData['password'])) {
                        $userData['password'] = $requestData['password'];
                    }
                    $user = AnggotaHelper::createLogin($requestData['nik'], $userData);

                    $anggota = AnggotaHelper::get($requestData['nik']);
                    if (! $anggota || ! $anggota->user_id) {
                        throw new \Exception('User created but not linked to anggota properly');
                    }

                    $emailUsed = $requestData['email'];
                    $passwordUsed = isset($requestData['password']) && ! empty($requestData['password']) ? $requestData['password'] : $requestData['nik'];
                    $message = 'Tambah Data Anggota dan Akses Login Berhasil! Email: '.$emailUsed.', Username: '.$requestData['nik'].', Password: '.$passwordUsed;
                } catch (\Exception $e) {
                    $message = 'Data Anggota berhasil ditambah, tetapi gagal membuat akses login: '.$e->getMessage();
                }
            }
        }, $data, $message ?? 'Tambah Data Anggota Berhasil!');
    }

    public function show($data)
    {
        $data = $this->initialize($data);
        $data['tabel'] = MstAnggota::TABLE;
        $data = array_merge($data, $this->initializeTableLayout($data));

        if (empty($data['idencrypt']) || $data['idencrypt'] === 'show') {
            return $this->error($data, 'ID parameter tidak ditemukan!');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->error($data, $decryptResult['error']);
        }

        $anggotaWithUser = MstAnggota::with(['user' => function ($query) {
            $query->select('id', 'username', 'email', 'isactive');
        }])->where(MstAnggota::FIELD_NIK, $decryptResult['id'])->first();

        if (! $anggotaWithUser) {
            return $this->error($data, 'Data anggota tidak ditemukan dengan ID: '.$decryptResult['id']);
        }

        $anggotaArray = $anggotaWithUser->toArray();
        if ($anggotaWithUser->user) {
            $anggotaArray['user_username'] = $anggotaWithUser->user->username;
            $anggotaArray['user_email'] = $anggotaWithUser->user->email;
            $anggotaArray['user_isactive'] = $anggotaWithUser->user->isactive;
        } else {
            $anggotaArray['user_username'] = null;
            $anggotaArray['user_email'] = null;
            $anggotaArray['user_isactive'] = null;
        }

        $data['table_detail'] = $data['anggota'] = (object) $anggotaArray;
        $data['pinjaman'] = TrsPinjaman::where(TrsPinjaman::FIELD_NIK, $decryptResult['id'])
            ->orderBy(TrsPinjaman::FIELD_TANGGAL_PENGAJUAN, 'desc')->get();
        $data['potongan'] = TrsPotongan::where(TrsPotongan::FIELD_NIK, $decryptResult['id'])
            ->orderBy(TrsPotongan::FIELD_PERIODE, 'desc')->limit(12)->get();

        $this->log('V', $data['dmenu'], 'Akses Detail Anggota');

        return view($data['url'], $data);
    }

    public function edit($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        if (empty($data['idencrypt']) || $data['idencrypt'] === 'edit') {
            return $this->error($data, 'ID parameter tidak ditemukan untuk edit!');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->error($data, $decryptResult['error']);
        }

        $anggotaWithUser = MstAnggota::with(['user' => function ($query) {
            $query->select('id', 'username', 'email', 'isactive');
        }])->where(MstAnggota::FIELD_NIK, $decryptResult['id'])->first();

        if (! $anggotaWithUser) {
            return $this->error($data, 'Data anggota tidak ditemukan!');
        }

        $anggotaArray = $anggotaWithUser->toArray();
        if ($anggotaWithUser->user) {
            $anggotaArray['user_username'] = $anggotaWithUser->user->username;
            $anggotaArray['user_email'] = $anggotaWithUser->user->email;
            $anggotaArray['user_isactive'] = $anggotaWithUser->user->isactive;
        } else {
            $anggotaArray['user_username'] = null;
            $anggotaArray['user_email'] = null;
            $anggotaArray['user_isactive'] = null;
        }

        $data['table_detail'] = $data['anggota'] = (object) $anggotaArray;
        $this->log('V', $data['dmenu'], 'Akses Form Edit Anggota');

        return view($data['url'], $data);
    }

    public function update($data)
    {
        if (! $this->auth($data, 'update')) {
            return $this->error($data, 'Not Authorized!', 'update');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect($data['url_menu'], $decryptResult['error'], 'error');
        }

        $customRules = [];
        $customMessages = [];

        $nik = request()->input('nik');
        $password = request()->input('password');

        if ($password && $password !== $nik) {
            $customRules['password'] = 'nullable|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/';
            $customMessages['password.min'] = 'Password minimal 8 karakter';
            $customMessages['password.regex'] = 'Password harus mengandung huruf besar, huruf kecil, angka, dan simbol';
        } else {
            $customRules['password'] = 'nullable';
        }

        $validation = ValidationHelper::validate($data['dmenu'], $decryptResult['id'], $customRules, $customMessages);
        if (! $validation['success']) {
            $errorMessage = $validation['errors']->first();

            return redirect()->back()
                ->withInput()
                ->with('message', $errorMessage)
                ->with('class', 'danger');
        }
        $requestData = $validation['data'];

        return $this->transaction(function () use ($requestData, $decryptResult) {
            $createUserAccess = $requestData['create_user_access'] ?? '0';
            $id = $decryptResult['id'];

            $currentAnggota = AnggotaHelper::get($id);
            if (! isset($requestData['isactive'])) {
                $requestData['isactive'] = $currentAnggota ? $currentAnggota->isactive : '1';
            }

            if (request()->hasFile('foto_ktp')) {
                if ($currentAnggota && $currentAnggota->foto_ktp && Storage::disk('public')->exists($currentAnggota->foto_ktp)) {
                    Storage::disk('public')->delete($currentAnggota->foto_ktp);
                }

                $requestData['foto_ktp'] = request()->file('foto_ktp')->store(KoperasiConstants::UPLOAD_DIR_ANGGOTA, 'public');
            }

            $isStatusChanged = $currentAnggota && $currentAnggota->isactive != $requestData['isactive'];
            $isBecomingInactive = $requestData['isactive'] == '0';
            $hasActiveLogin = AnggotaHelper::hasLogin($id, true);
            $hasInactiveLogin = AnggotaHelper::hasLogin($id, false);

            AnggotaHelper::update($id, $requestData, $this->getUsername());
            $message = 'Edit Data Anggota Berhasil!';

            $hasAnyLogin = $hasActiveLogin || $hasInactiveLogin;

            if ($hasAnyLogin && isset($requestData['password']) && ! empty($requestData['password'])) {
                try {
                    AnggotaHelper::updatePassword($id, $requestData['password']);
                    $message = 'Edit Data Anggota dan Password Berhasil!';
                } catch (\Exception $e) {
                    $message = 'Data Anggota berhasil diupdate, tetapi gagal mengubah password: '.$e->getMessage();
                }
            }

            if ($isStatusChanged && $isBecomingInactive && $hasActiveLogin) {
                try {
                    AnggotaHelper::removeLogin($id);
                    $message = 'Edit Data Anggota Berhasil! Akses login dinonaktifkan karena status anggota menjadi tidak aktif.';
                } catch (\Exception $e) {
                    $message = 'Data Anggota berhasil diupdate, tetapi gagal menghapus akses login: '.$e->getMessage();
                }
            } elseif ($createUserAccess == '1' && ! $hasActiveLogin) {
                if ($hasInactiveLogin) {
                    try {
                        AnggotaHelper::reactivateLogin($id);
                        $message = 'Edit Data Anggota Berhasil! Akses login diaktifkan kembali.';
                    } catch (\Exception $e) {
                        $message = 'Data Anggota berhasil diupdate, tetapi gagal mengaktifkan akses login: '.$e->getMessage();
                    }
                } else {
                    try {
                        $userData = [];
                        if (isset($requestData['password']) && ! empty($requestData['password'])) {
                            $userData['password'] = $requestData['password'];
                        }

                        AnggotaHelper::createLogin($id, $userData);
                        $emailUsed = $requestData['email'];
                        $passwordUsed = isset($requestData['password']) && ! empty($requestData['password']) ? $requestData['password'] : $id;
                        $message = 'Edit Data Anggota Berhasil! Akses login dibuat dengan Email: '.$emailUsed.', Username: '.$id.', Password: '.$passwordUsed;
                    } catch (\Exception $e) {
                        $message = 'Data Anggota berhasil diupdate, tetapi gagal membuat akses login: '.$e->getMessage();
                    }
                }
            } elseif (! $createUserAccess && $hasActiveLogin) {
                try {
                    AnggotaHelper::removeLogin($id);
                    $message = 'Edit Data Anggota Berhasil! Akses login dinonaktifkan.';
                } catch (\Exception $e) {
                    $message = 'Data Anggota berhasil diupdate, tetapi gagal menghapus akses login: '.$e->getMessage();
                }
            }
        }, $data, $message ?? 'Edit Data Anggota Berhasil!');
    }

    public function destroy($data)
    {
        if (! $this->auth($data, 'delete')) {
            return $this->error($data, 'Not Authorized!', 'delete');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect($data['url_menu'], $decryptResult['error'], 'error');
        }

        return $this->transaction(function () use ($decryptResult) {
            $id = $decryptResult['id'];
            $currentAnggota = AnggotaHelper::get($id);
            $wasActive = $currentAnggota ? $currentAnggota->isactive == '1' : false;

            AnggotaHelper::delete($id, $this->getUsername());

            $action = $wasActive ? 'dinonaktifkan' : 'diaktifkan';

            return "Data Anggota berhasil {$action}!";
        }, $data, 'Data Anggota berhasil diproses!');
    }

    public function getExportData(array $data): array
    {
        $query = MstAnggota::with(['user' => function ($query) {
            $query->select('id', 'username', 'email', 'isactive');
        }])->orderBy(MstAnggota::FIELD_CREATED_AT, 'desc');

        $collection = $query->get()->map(function ($anggota) {
            $anggotaArray = $anggota->toArray();
            if ($anggota->user) {
                $anggotaArray['user_username'] = $anggota->user->username;
                $anggotaArray['user_email'] = $anggota->user->email;
                $anggotaArray['user_isactive'] = $anggota->user->isactive;
            } else {
                $anggotaArray['user_username'] = null;
                $anggotaArray['user_email'] = null;
                $anggotaArray['user_isactive'] = null;
            }

            return (object) $anggotaArray;
        });

        $data['table_detail'] = $collection;

        return $data;
    }

    public function getKaryawanData($nik)
    {
        try {
            $karyawan = MstKaryawan::where('nik', $nik)
                ->where('isactive', '1')
                ->first();

            if (! $karyawan) {
                return response()->json(['error' => 'Data karyawan tidak ditemukan'], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'nama_lengkap' => $karyawan->nama_lengkap,
                    'jenis_kelamin' => $karyawan->jenis_kelamin,
                    'tanggal_lahir' => $karyawan->tanggal_lahir ? $karyawan->tanggal_lahir->format('Y-m-d') : '',
                    'alamat' => $karyawan->alamat,
                    'departemen' => $karyawan->departemen,
                    'jabatan' => $karyawan->jabatan,
                    'bagian' => $karyawan->bagian,
                    'email' => $karyawan->email,
                    'no_rekening' => $karyawan->no_rekening,
                    'nama_bank' => $karyawan->nama_bank,
                    'nama_pemilik_rekening' => $karyawan->nama_pemilik_rekening,
                    'no_ktp' => $karyawan->no_ktp,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Terjadi kesalahan: '.$e->getMessage()], 500);
        }
    }
}
