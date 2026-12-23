<?php

namespace App\Http\Controllers;

use App\Models\AppRelease;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AppReleaseController extends Controller
{
    public function index()
    {
        $isSuperAdmin = Auth::check() && Auth::user()->role == 5;
        $latestRelease = AppRelease::where('is_active', true)
            ->orderByDesc('version_code')
            ->orderByDesc('id')
            ->first();

        $releases = $isSuperAdmin
            ? AppRelease::orderByDesc('version_code')->orderByDesc('id')->get()
            : collect();

        $downloadUrl = $latestRelease ? route('app-releases.download', $latestRelease->id) : null;

        return view('app_releases.index', compact(
            'isSuperAdmin',
            'latestRelease',
            'releases',
            'downloadUrl'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'version_name'    => 'required|string|max:50',
            'version_code'    => 'required|integer|min:1',
            'changelog'       => 'nullable|string',
            'apk_file'        => 'required|file|max:204800',
            'is_active'       => 'nullable|boolean',
            'is_force_update' => 'nullable|boolean',
        ], [
            'apk_file.required' => 'Pilih file APK terlebih dahulu.',
            'apk_file.max'      => 'Ukuran file APK maksimal 200 MB.',
        ]);

        $file = $request->file('apk_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext !== 'apk') {
            return redirect()->back()->withInput()->with('error', 'Format file harus .apk.');
        }

        $safeVersion = preg_replace('/[^A-Za-z0-9._-]+/', '_', trim($request->version_name));
        $fileName = 'smo-tml-v' . $safeVersion . '-' . time() . '.apk';
        $path = $file->storeAs('app_releases', $fileName, 'public');

        $fullPath = Storage::disk('public')->path($path);
        $fileSize = file_exists($fullPath) ? filesize($fullPath) : 0;
        $sha256 = file_exists($fullPath) ? hash_file('sha256', $fullPath) : null;

        $isActive = $request->boolean('is_active', true);

        AppRelease::create([
            'version_name'    => trim($request->version_name),
            'version_code'    => (int) $request->version_code,
            'platform'        => 'android',
            'file_path'       => $path,
            'original_name'   => $file->getClientOriginalName(),
            'file_size'       => $fileSize,
            'sha256'          => $sha256,
            'changelog'       => $request->input('changelog'),
            'is_active'       => $isActive,
            'is_force_update' => $request->boolean('is_force_update', false),
            'download_count'  => 0,
            'uploaded_by'     => Auth::check() ? Auth::user()->name : 'Super Admin',
        ]);

        return redirect()->route('app-releases.index')->with('success', 'APK versi ' . trim($request->version_name) . ' berhasil diupload.');
    }

    public function activate($id)
    {
        $release = AppRelease::findOrFail($id);
        $newStatus = !$release->is_active;
        $release->update(['is_active' => $newStatus]);

        $label = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->route('app-releases.index')->with('success', 'Versi ' . $release->version_name . ' berhasil ' . $label . '.');
    }

    public function destroy($id)
    {
        $release = AppRelease::findOrFail($id);
        if ($release->file_path && Storage::disk('public')->exists($release->file_path)) {
            Storage::disk('public')->delete($release->file_path);
        }
        $version = $release->version_name;
        $release->delete();

        return redirect()->route('app-releases.index')->with('success', 'Rilis versi ' . $version . ' berhasil dihapus.');
    }

    public function download($id)
    {
        $release = AppRelease::findOrFail($id);
        if (!$release->file_path || !Storage::disk('public')->exists($release->file_path)) {
            abort(404, 'File APK tidak ditemukan.');
        }

        $release->increment('download_count');

        $downloadName = $release->original_name ?: ('smo-tml-v' . $release->version_name . '.apk');
        if (!str_ends_with(strtolower($downloadName), '.apk')) {
            $downloadName .= '.apk';
        }
        return Storage::disk('public')->download($release->file_path, $downloadName, [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }

    public function latestApi(Request $request)
    {
        $clientVersionCode = $request->query('version_code');
        $isBlocked = false;

        if ($clientVersionCode !== null && is_numeric($clientVersionCode)) {
            $clientRelease = AppRelease::where('version_code', (int) $clientVersionCode)
                ->orderByDesc('id')
                ->first();
            if ($clientRelease && !$clientRelease->is_active) {
                $isBlocked = true;
            }
        }

        $latest = AppRelease::where('is_active', true)
            ->orderByDesc('version_code')
            ->orderByDesc('id')
            ->first();

        if (!$latest) {
            return response()->json([
                'success' => $isBlocked,
                'message' => $isBlocked
                    ? 'Versi aplikasi Anda sudah dinonaktifkan.'
                    : 'Belum ada rilis aplikasi aktif.',
                'data' => $isBlocked ? [
                    'version_code'    => (int) $clientVersionCode,
                    'version_name'    => '',
                    'changelog'       => 'Versi aplikasi ini sudah dinonaktifkan oleh admin.',
                    'is_force_update' => true,
                    'is_blocked'      => true,
                    'download_url'    => '',
                    'formatted_size'  => '',
                ] : null,
            ], $isBlocked ? 200 : 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id'              => $latest->id,
                'version_name'    => $latest->version_name,
                'version_code'    => $latest->version_code,
                'platform'        => $latest->platform,
                'file_size'       => $latest->file_size,
                'formatted_size'  => $latest->formatted_size,
                'sha256'          => $latest->sha256,
                'changelog'       => $latest->changelog,
                'is_force_update' => $latest->is_force_update || $isBlocked,
                'is_blocked'      => $isBlocked,
                'download_count'  => $latest->download_count,
                'download_url'    => route('app-releases.download', $latest->id),
                'released_at'     => optional($latest->created_at)->toIso8601String(),
            ],
        ]);
    }
}
