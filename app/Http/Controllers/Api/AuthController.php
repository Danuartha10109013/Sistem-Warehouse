<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    /**
     * Login endpoint untuk Mobile App (Flutter).
     * Membatasi hanya role Admin (0) dan Pegawai (1) yang aktif dan punya hak akses.
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login'       => 'required_without:username|string',
            'username'    => 'required_without:login|string',
            'password'    => 'required|string',
            'app_version' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Input tidak valid',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Cek versi aplikasi mobile terhadap rilis yang aktif di tabel app_releases
        $hasAnyRelease = AppRelease::exists();
        if ($hasAnyRelease) {
            $appVersion = trim((string) $request->input('app_version', ''));
            $isAllowed = $appVersion !== '' && AppRelease::where('version_name', $appVersion)
                ->where('is_active', true)
                ->exists();

            if (!$isAllowed) {
                $latest = AppRelease::where('is_active', true)
                    ->orderByDesc('version_code')
                    ->orderByDesc('id')
                    ->first();

                return response()->json([
                    'success'        => false,
                    'force_update'   => true,
                    'message'        => 'Versi aplikasi Anda' . ($appVersion !== '' ? " (v{$appVersion})" : '') . ' sudah tidak didukung. Silakan update ke versi terbaru melalui browser.',
                    'latest_version' => $latest?->version_name,
                    'download_url'   => url('/download-aplikasi'),
                ], 426);
            }
        }

        $login = $request->input('login') ?? $request->input('username');
        $user = User::where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau username tidak ditemukan.',
            ], 404);
        }

        // Cek status keaktifan user (1 = aktif, 2 = tidak aktif)
        if ($user->status == 2) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda berstatus non-aktif. Hubungi administrator.',
            ], 403);
        }

        // Batasi role: hanya Admin (0), Pegawai (1), atau Super Admin (5)
        if (!in_array($user->role, [0, 1, 5])) {
            return response()->json([
                'success' => false,
                'message' => 'Role akun Anda tidak memiliki akses ke aplikasi mobile.',
            ], 403);
        }

        // Cek kecocokan password
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password yang dimasukkan salah.',
            ], 401);
        }

        // Cek hak akses modul (kolom type)
        $rawType = json_decode($user->type, true);
        $userPermissions = is_array($rawType) ? $rawType : (empty($user->type) ? [] : [$user->type]);

        // Cek apakah punya akses modul mobile (PL2 atau Coil Damage)
        $hasPL2 = in_array('all', $userPermissions) || in_array('PL2', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasCoilDamage = in_array('all', $userPermissions) || in_array('CD', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasRepacking = in_array('all', $userPermissions) || in_array('LR', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasIdOd = in_array('all', $userPermissions) || in_array('ID', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasSidewall = in_array('all', $userPermissions) || in_array('SW', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasLaporanPacking = in_array('all', $userPermissions) || in_array('LP', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasStockOpname = in_array('all', $userPermissions) || in_array('SO', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasReportOpenPack = in_array('all', $userPermissions) || in_array('ROP', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasFormCheck = in_array('all', $userPermissions) || in_array('FC', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasKendaraan = in_array('all', $userPermissions) || in_array('CK', $userPermissions) || $user->role == 0 || $user->role == 5;

        if (!$hasPL2 && !$hasCoilDamage && !$hasRepacking && !$hasIdOd && !$hasSidewall && !$hasFormCheck && !$hasLaporanPacking && !$hasStockOpname && !$hasReportOpenPack && !$hasKendaraan) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses ke modul mobile.',
            ], 403);
        }

        // Buat Sanctum token untuk sesi mobile
        try {
            $token = $user->createToken('flutter-mobile-app')->plainTextToken;
        } catch (\Throwable $e) {
            \Log::error('Sanctum Token Creation Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat token login. Pastikan migrasi tabel personal_access_tokens sudah dijalankan di database server: ' . $e->getMessage(),
            ], 500);
        }

        // Label role yang ramah pembaca
        $roleLabel = match ((int) $user->role) {
            0 => 'Admin',
            5 => 'Super Admin',
            default => 'Pegawai',
        };

        // Modul dinamis untuk mobile: saat ini HANYA modul PL2 yang dimunculkan
        $activeModules = [];
        if ($hasPL2) {
            $activeModules[] = [
                'code'        => 'PL2',
                'name'        => 'Packing List 2.0',
                'description' => 'Validasi & Scanner Koil Lapangan',
                'icon'        => 'format_list_bulleted',
                'is_active'   => true,
            ];
        }
        if ($hasCoilDamage) {
            $activeModules[] = [
                'code' => 'CD',
                'name' => 'Coil Damage',
                'description' => 'Pelaporan kerusakan koil dengan foto',
                'icon' => 'inventory_2',
                'is_active' => true,
            ];
        }
        if ($hasRepacking) {
            $activeModules[] = [
                'code' => 'LR',
                'name' => 'Laporan Repacking',
                'description' => 'Pelaporan repacking CRC',
                'icon' => 'recycling',
                'is_active' => true,
            ];
        }
        foreach ([
            ['code' => 'ID', 'name' => 'Laporan ID OD', 'description' => 'Pelaporan pemeriksaan ID dan OD', 'icon' => 'track_changes'],
            ['code' => 'SW', 'name' => 'Laporan Sidewall', 'description' => 'Pelaporan pengiriman Sidewall', 'icon' => 'circle'],
        ] as $module) {
            $hasModule = $module['code'] === 'ID' ? $hasIdOd : $hasSidewall;
            if ($hasModule) {
                $activeModules[] = [...$module, 'is_active' => true];
            }
            if ($hasFormCheck) {
                $activeModules[] = [
                    'code' => 'FC',
                    'name' => 'Form Check',
                    'description' => 'Checklist Crane, Forklift, Trailler, EUP, dan Material',
                    'icon' => 'check_box',
                    'is_active' => true,
                ];
            }
            if ($hasFormCheck) {
                $activeModules[] = [
                    'code' => 'FC',
                    'name' => 'Form Check',
                    'description' => 'Checklist Crane, Forklift, Trailer, EUP, dan Material',
                    'icon' => 'check_box',
                    'is_active' => true,
                ];
            }
        }
        if ($hasLaporanPacking) {
            $activeModules[] = [
                'code' => 'LP',
                'name' => 'Laporan Packing',
                'description' => 'Input laporan packing coil',
                'icon' => 'inventory_2',
                'is_active' => true,
            ];
        }
        if ($hasStockOpname) {
            $activeModules[] = [
                'code' => 'SO',
                'name' => 'Stock Opname',
                'description' => 'Stock Opname Bahan Baku & Sparepart',
                'icon' => 'inventory',
                'is_active' => true,
            ];
        }
        if ($hasReportOpenPack) {
            $activeModules[] = [
                'code' => 'OP',
                'name' => 'Report Open Pack',
                'description' => 'Inspeksi CRC sebelum dan setelah Open Pack',
                'icon' => 'inventory_2',
                'is_active' => true,
            ];
        }
        if ($hasKendaraan) {
            $activeModules[] = [
                'code' => 'CK',
                'name' => 'Checklist Kendaraan',
                'description' => 'Pemeriksaan kendaraan, sopir, dokumen, dan segel',
                'icon' => 'directions_car',
                'is_active' => true,
            ];
        }

        // Catat aktivitas login
        \App\Services\LogActivity::record(
            action: 'LOGIN_MOBILE',
            module: 'Mobile API',
            description: "User {$user->name} ({$roleLabel}) berhasil login dari aplikasi Flutter"
        );

        return response()->json([
            'status'  => true,
            'success' => true,
            'message' => 'Login berhasil.',
            'token'   => $token,
            'user'    => [
                'id'          => $user->id,
                'name'        => $user->name,
                'username'    => $user->username,
                'email'       => $user->email,
                'role'        => (int) $user->role,
                'role_label'  => $roleLabel,
                'division'    => $user->division,
                'permissions' => $userPermissions,
            ],
            'active_modules' => $activeModules,
        ]);
    }

    /**
     * Profil user saat ini dan daftar modul yang dapat diakses.
     */
    public function me(Request $request)
    {
        $user = $request->user();

        $roleLabel = match ((int) $user->role) {
            0 => 'Admin',
            5 => 'Super Admin',
            default => 'Pegawai',
        };

        $rawType = json_decode($user->type, true);
        $userPermissions = is_array($rawType) ? $rawType : (empty($user->type) ? [] : [$user->type]);
        $hasPL2 = in_array('all', $userPermissions) || in_array('PL2', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasCoilDamage = in_array('all', $userPermissions) || in_array('CD', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasRepacking = in_array('all', $userPermissions) || in_array('LR', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasIdOd = in_array('all', $userPermissions) || in_array('ID', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasSidewall = in_array('all', $userPermissions) || in_array('SW', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasLaporanPacking = in_array('all', $userPermissions) || in_array('LP', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasStockOpname = in_array('all', $userPermissions) || in_array('SO', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasReportOpenPack = in_array('all', $userPermissions) || in_array('ROP', $userPermissions) || $user->role == 0 || $user->role == 5;
        $hasKendaraan = in_array('all', $userPermissions) || in_array('CK', $userPermissions) || $user->role == 0 || $user->role == 5;

        $activeModules = [];
        if ($hasPL2) {
            $activeModules[] = [
                'code'        => 'PL2',
                'name'        => 'Packing List 2.0',
                'description' => 'Validasi & Scanner Koil Lapangan',
                'icon'        => 'format_list_bulleted',
                'is_active'   => true,
            ];
        }
        if ($hasCoilDamage) {
            $activeModules[] = [
                'code' => 'CD',
                'name' => 'Coil Damage',
                'description' => 'Pelaporan kerusakan koil dengan foto',
                'icon' => 'inventory_2',
                'is_active' => true,
            ];
        }
        if ($hasRepacking) {
            $activeModules[] = [
                'code' => 'LR',
                'name' => 'Laporan Repacking',
                'description' => 'Pelaporan repacking CRC',
                'icon' => 'recycling',
                'is_active' => true,
            ];
        }
        foreach ([
            ['code' => 'ID', 'name' => 'Laporan ID OD', 'description' => 'Pelaporan pemeriksaan ID dan OD', 'icon' => 'track_changes'],
            ['code' => 'SW', 'name' => 'Laporan Sidewall', 'description' => 'Pelaporan pengiriman Sidewall', 'icon' => 'circle'],
        ] as $module) {
            $hasModule = $module['code'] === 'ID' ? $hasIdOd : $hasSidewall;
            if ($hasModule) {
                $activeModules[] = [...$module, 'is_active' => true];
            }
        }
        if ($hasLaporanPacking) {
            $activeModules[] = [
                'code' => 'LP',
                'name' => 'Laporan Packing',
                'description' => 'Input laporan packing coil',
                'icon' => 'inventory_2',
                'is_active' => true,
            ];
        }
        if ($hasStockOpname) {
            $activeModules[] = [
                'code' => 'SO',
                'name' => 'Stock Opname',
                'description' => 'Stock Opname Bahan Baku & Sparepart',
                'icon' => 'inventory',
                'is_active' => true,
            ];
        }
        if ($hasReportOpenPack) {
            $activeModules[] = [
                'code' => 'OP',
                'name' => 'Report Open Pack',
                'description' => 'Inspeksi CRC sebelum dan setelah Open Pack',
                'icon' => 'inventory_2',
                'is_active' => true,
            ];
        }
        if ($hasKendaraan) {
            $activeModules[] = [
                'code' => 'CK',
                'name' => 'Checklist Kendaraan',
                'description' => 'Pemeriksaan kendaraan, sopir, dokumen, dan segel',
                'icon' => 'directions_car',
                'is_active' => true,
            ];
        }

        return response()->json([
            'success' => true,
            'user'    => [
                'id'          => $user->id,
                'name'        => $user->name,
                'username'    => $user->username,
                'email'       => $user->email,
                'role'        => (int) $user->role,
                'role_label'  => $roleLabel,
                'division'    => $user->division,
                'permissions' => $userPermissions,
            ],
            'active_modules' => $activeModules,
        ]);
    }

    /**
     * Update profil dan ganti kata sandi pengguna mobile.
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name'             => 'sometimes|string|max:255',
            'email'            => 'sometimes|email|max:255|unique:users,email,' . $user->id,
            'current_password' => 'nullable|string',
            'password'         => 'nullable|string|min:6|confirmed',
        ], [
            'email.unique'       => 'Email ini sudah terdaftar oleh pengguna lain.',
            'password.min'       => 'Kata sandi baru minimal harus 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        if ($request->filled('name')) {
            $user->name = $request->name;
        }

        if ($request->filled('email')) {
            $user->email = $request->email;
        }

        if ($request->filled('password')) {
            if ($request->filled('current_password') && !Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kata sandi saat ini yang Anda masukkan salah.',
                ], 422);
            }
            $user->password = Hash::make($request->password);
        }

        $user->save();

        $roleLabel = match ((int) $user->role) {
            0 => 'Admin',
            5 => 'Super Admin',
            default => 'Pegawai',
        };

        $rawType = json_decode($user->type, true);
        $userPermissions = is_array($rawType) ? $rawType : (empty($user->type) ? [] : [$user->type]);

        return response()->json([
            'success' => true,
            'message' => 'Profil dan data akun berhasil diperbarui.',
            'user'    => [
                'id'          => $user->id,
                'name'        => $user->name,
                'username'    => $user->username,
                'email'       => $user->email,
                'role'        => (int) $user->role,
                'role_label'  => $roleLabel,
                'division'    => $user->division,
                'permissions' => $userPermissions,
            ],
        ]);
    }

    /**
     * Daftarkan / perbarui FCM Token perangkat mobile untuk push alert.
     */
    public function updateFcmToken(Request $request)
    {
        $request->validate([
            'fcm_token' => 'required|string',
        ]);

        $user = $request->user();
        $user->fcm_token = $request->input('fcm_token');
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'FCM Token berhasil diperbarui.',
        ]);
    }

    /**
     * Logout dan cabut token mobile.
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil logout dari aplikasi mobile.',
        ]);
    }
}
