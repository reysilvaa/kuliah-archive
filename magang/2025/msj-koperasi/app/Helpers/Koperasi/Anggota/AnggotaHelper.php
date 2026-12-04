<?php

namespace App\Helpers\Koperasi\Anggota;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\MstAnggota;
use App\Models\User;

class AnggotaHelper
{
    public static function create($data, $username = 'system')
    {
        $data[MstAnggota::FIELD_USER_CREATE] = $username;
        $data[MstAnggota::FIELD_USER_UPDATE] = $username;

        return MstAnggota::create($data);
    }

    public static function get($nik)
    {
        return MstAnggota::with('user')
            ->where(MstAnggota::FIELD_NIK, $nik)
            ->first();
    }

    public static function update($nik, $data, $username = 'system')
    {
        $anggota = self::get($nik);
        if (! $anggota) {
            throw new \Exception('Anggota tidak ditemukan');
        }

        $data[MstAnggota::FIELD_USER_UPDATE] = $username;

        if ($anggota->user_id) {
            $user = User::where('id', $anggota->user_id)->first();

            if ($user) {
                $userUpdateData = [];

                if (isset($data['email'])) {
                    $userUpdateData['email'] = $data['email'];
                }

                if (isset($data['nama_lengkap'])) {
                    $namaParts = explode(' ', $data['nama_lengkap']);
                    $userUpdateData['firstname'] = $namaParts[0];
                    $userUpdateData['lastname'] = implode(' ', array_slice($namaParts, 1));
                }

                if (! empty($userUpdateData)) {
                    $userUpdateData['user_update'] = $username;
                    $userUpdateData['updated_at'] = now();

                    self::reactivateLogin($nik);
                }
            }
        }

        $anggota->update($data);

        return $anggota;
    }

    public static function delete($nik, $username = 'system')
    {
        $anggota = self::get($nik);
        if (! $anggota) {
            throw new \Exception('Anggota tidak ditemukan');
        }

        $newStatus = $anggota->{MstAnggota::FIELD_ISACTIVE} == KoperasiConstants::VALUE_ACTIVE
            ? KoperasiConstants::VALUE_INACTIVE
            : KoperasiConstants::VALUE_ACTIVE;

        $anggota->update([
            MstAnggota::FIELD_ISACTIVE => $newStatus,
            MstAnggota::FIELD_USER_UPDATE => $username,
        ]);
        if ($newStatus == KoperasiConstants::VALUE_INACTIVE) {
            self::removeLogin($nik);
        } else {
            self::reactivateLogin($nik);
        }

        return $anggota;
    }

    public static function getList($search = null, $status = null)
    {
        $query = MstAnggota::with('user');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where(MstAnggota::FIELD_NIK, 'like', "%{$search}%")
                    ->orWhere(MstAnggota::FIELD_NAMA_LENGKAP, 'like', "%{$search}%")
                    ->orWhere(MstAnggota::FIELD_DEPARTEMEN, 'like', "%{$search}%");
            });
        }

        if ($status !== null) {
            $query->where(MstAnggota::FIELD_ISACTIVE, $status);
        }

        return $query->orderBy(MstAnggota::FIELD_CREATED_AT, 'desc')->get();
    }

    public static function createLogin($nik, $userData = [])
    {
        $anggota = self::get($nik);
        if (! $anggota) {
            throw new \Exception('Anggota tidak ditemukan');
        }

        if ($anggota->{MstAnggota::FIELD_USER_ID}) {
            throw new \Exception('Anggota sudah punya login');
        }

        $existingUser = User::where('username', $nik)->first();
        if ($existingUser) {
            $namaParts = explode(' ', $anggota->{MstAnggota::FIELD_NAMA_LENGKAP});

            $updateData = [
                'email' => $anggota->email ?: $nik.'@gmail.com',
                'isactive' => '1',
                'firstname' => $namaParts[0],
                'lastname' => implode(' ', array_slice($namaParts, 1)),
                'user_update' => session('username', 'system'),
                'updated_at' => now(),
            ];

            if (isset($userData['password']) && ! empty($userData['password'])) {
                $updateData['password'] = $userData['password'];
            }

            if (isset($updateData['password'])) {
                $updateData['password'] = bcrypt($updateData['password']);
            }

            User::where('id', $existingUser->id)
                ->update($updateData);

            $userIdValue = property_exists($existingUser, 'id') && $existingUser->id
                ? $existingUser->id
                : $existingUser->username;

            $anggota->update([
                MstAnggota::FIELD_USER_ID => $userIdValue,
                MstAnggota::FIELD_USER_UPDATE => session('username', 'system'),
            ]);

            return $existingUser;
        }

        $namaParts = explode(' ', $anggota->{MstAnggota::FIELD_NAMA_LENGKAP});
        $password = isset($userData['password']) && ! empty($userData['password'])
            ? $userData['password']
            : $nik;

        $defaultData = [
            'username' => $nik,
            'email' => $anggota->email ?: $nik.'@gmail.com',
            'password' => $password,
            'firstname' => $namaParts[0],
            'lastname' => implode(' ', array_slice($namaParts, 1)),
            'idroles' => 'anggot',
            'isactive' => '1',
            'user_create' => session('username', 'system'),
            'user_update' => session('username', 'system'),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $user = User::create($defaultData);

        $userIdValue = property_exists($user, 'id') && $user->id
            ? $user->id
            : $user->username;

        $anggota->update([
            MstAnggota::FIELD_USER_ID => $userIdValue,
            MstAnggota::FIELD_USER_UPDATE => session('username', 'system'),
        ]);

        return $user;
    }

    public static function removeLogin($nik)
    {
        $anggota = self::get($nik);
        if (! $anggota || ! $anggota->{MstAnggota::FIELD_USER_ID}) {
            throw new \Exception('Anggota tidak punya login');
        }

        return User::where('id', $anggota->{MstAnggota::FIELD_USER_ID})
            ->update(['isactive' => '0']);
    }

    public static function reactivateLogin($nik)
    {
        $anggota = self::get($nik);

        $user = User::where('username', $nik)->first();

        if (! $user) {
            throw new \Exception('User tidak ditemukan untuk anggota dengan NIK: '.$nik);
        }

        return User::where('username', $nik)->update(['isactive' => KoperasiConstants::VALUE_ACTIVE]);
    }

    public static function hasLogin($nik, $activeOnly = true)
    {
        $anggota = self::get($nik);
        $activeStatus = $activeOnly ? '1' : '0';

        if ($anggota && $anggota->{MstAnggota::FIELD_USER_ID}) {
            $user = User::where('id', $anggota->{MstAnggota::FIELD_USER_ID})
                ->where('isactive', $activeStatus)
                ->first();
            if ($user) {
                return true;
            }
        }

        $user = User::where('username', $nik)
            ->where('isactive', $activeStatus)
            ->first();

        if ($user && $anggota && (! $anggota->{MstAnggota::FIELD_USER_ID} || $anggota->{MstAnggota::FIELD_USER_ID} != $user->id)) {
            $anggota->update([
                MstAnggota::FIELD_USER_ID => $user->id,
                MstAnggota::FIELD_USER_UPDATE => session('username', 'system'),
            ]);
        }

        return $user ? true : false;
    }

    public static function updatePassword($nik, $password)
    {
        $anggota = self::get($nik);
        if (! $anggota) {
            throw new \Exception('Anggota tidak ditemukan');
        }

        $user = null;

        if ($anggota->{MstAnggota::FIELD_USER_ID}) {
            $user = User::where('id', $anggota->{MstAnggota::FIELD_USER_ID})->first();
        }

        if (! $user) {
            $user = User::where('username', $nik)->first();

            if ($user && $anggota) {
                $anggota->update([
                    MstAnggota::FIELD_USER_ID => $user->id,
                    MstAnggota::FIELD_USER_UPDATE => session('username', 'system'),
                ]);
            }
        }

        if (! $user) {
            throw new \Exception('User tidak ditemukan untuk anggota dengan NIK: '.$nik.'. Pastikan anggota memiliki akses login.');
        }

        $hashedPassword = bcrypt($password);

        User::where('id', $user->id)
            ->update([
                'password' => $hashedPassword,
                'user_update' => session('username', 'system'),
                'updated_at' => now(),
            ]);

        return true;
    }

    public static function exists($nik)
    {
        return MstAnggota::where(MstAnggota::FIELD_NIK, $nik)->exists();
    }

    public static function getDepartemenOptions()
    {
        return MstAnggota::whereNotNull(MstAnggota::FIELD_DEPARTEMEN)
            ->where(MstAnggota::FIELD_DEPARTEMEN, '!=', '')
            ->distinct()
            ->pluck(MstAnggota::FIELD_DEPARTEMEN, MstAnggota::FIELD_DEPARTEMEN)
            ->toArray();
    }

    public static function getJabatanOptions()
    {
        return MstAnggota::whereNotNull(MstAnggota::FIELD_JABATAN)
            ->where(MstAnggota::FIELD_JABATAN, '!=', '')
            ->distinct()
            ->pluck(MstAnggota::FIELD_JABATAN, MstAnggota::FIELD_JABATAN)
            ->toArray();
    }

    public static function getBankOptions()
    {
        return [
            'BCA' => 'Bank Central Asia (BCA)',
            'BRI' => 'Bank Rakyat Indonesia (BRI)',
            'BNI' => 'Bank Negara Indonesia (BNI)',
            'MANDIRI' => 'Bank Mandiri',
            'CIMB' => 'CIMB Niaga',
            'OTHER' => 'Bank Lainnya',
        ];
    }
}