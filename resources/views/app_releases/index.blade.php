@extends('break_bulk.layout.V_template')

@section('title', 'Download Aplikasi Mobile')
@section('hide_sidebar', true)

@section('content')
<div class="container-fluid p-0">
    <!-- Header -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px; background: linear-gradient(to right, #ffffff, #f8f9fa);">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div>
                    <h4 class="fw-bolder mb-1" style="color: #1e293b;">
                        <i class="fas fa-mobile-alt text-primary me-2"></i>Download Aplikasi Mobile
                    </h4>
                    <div class="text-muted" style="font-size: 13px;">
                        Home <span class="mx-1">/</span> <span class="text-primary fw-semibold">Download Aplikasi</span>
                    </div>
                </div>
                @if($isSuperAdmin)
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalUploadApk" style="border-radius: 10px; font-weight: 600;">
                    <i class="fas fa-cloud-upload-alt me-1"></i> Upload APK Baru
                </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Versi Terbaru + QR Code -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
        <div class="card-body p-4">
            @if($latestRelease)
                <div class="row align-items-center g-4">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-success">Versi Terbaru</span>
                            @if($latestRelease->is_force_update)
                                <span class="badge bg-danger">Wajib Update</span>
                            @endif
                        </div>
                        <h3 class="fw-bold mb-1" style="color: #0f172a;">
                            SMO-TML v{{ $latestRelease->version_name }}
                            <span class="text-muted fs-6 fw-normal">(Build {{ $latestRelease->version_code }})</span>
                        </h3>
                        <p class="text-muted mb-3" style="font-size: 13px;">
                            Ukuran: <strong>{{ $latestRelease->formatted_size }}</strong> &bull;
                            Rilis: <strong>{{ $latestRelease->created_at->format('d/m/Y H:i') }}</strong> &bull;
                            Diunduh: <strong>{{ number_format($latestRelease->download_count) }}x</strong>
                        </p>
                        @if($latestRelease->changelog)
                            <div class="bg-light rounded p-3 mb-3" style="font-size: 13px; white-space: pre-line;">
                                <div class="fw-bold mb-1">Catatan Perubahan:</div>
                                {{ $latestRelease->changelog }}
                            </div>
                        @endif
                        @if($latestRelease->sha256)
                            <div class="text-muted mb-3" style="font-size: 11px; word-break: break-all;">
                                <strong>SHA-256:</strong> <code>{{ $latestRelease->sha256 }}</code>
                            </div>
                        @endif
                        <a href="{{ $downloadUrl }}" class="btn btn-primary btn-lg px-4" style="border-radius: 10px; font-weight: 600;">
                            <i class="fas fa-download me-2"></i> Download APK
                        </a>
                    </div>
                    <div class="col-md-4 text-center">
                        <div class="p-3 bg-white border rounded-3 d-inline-block">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode($downloadUrl) }}"
                                 alt="QR Download APK"
                                 class="img-fluid"
                                 width="180"
                                 height="180">
                            <div class="text-muted mt-2" style="font-size: 12px;">
                                Scan dari HP untuk langsung download
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-mobile-alt fa-3x mb-3 opacity-50"></i>
                    <p class="mb-0">Belum ada versi aplikasi yang tersedia.</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Riwayat Rilis (Super Admin Only) -->
    @if($isSuperAdmin)
    <div class="card shadow-sm border-0" style="border-radius: 14px;">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h6 class="fw-bold mb-0"><i class="fas fa-history me-2 text-primary"></i>Riwayat Rilis APK</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Versi</th>
                            <th>Ukuran</th>
                            <th>Status</th>
                            <th>Force Update</th>
                            <th>Diunduh</th>
                            <th>Uploader</th>
                            <th>Tanggal</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($releases as $rel)
                        <tr>
                            <td class="ps-4">
                                <strong>{{ $rel->version_name }}</strong>
                                <div class="text-muted" style="font-size: 12px;">Build {{ $rel->version_code }}</div>
                            </td>
                            <td>{{ $rel->formatted_size }}</td>
                            <td>
                                @if($rel->is_active)
                                    <span class="badge bg-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                @if($rel->is_force_update)
                                    <span class="badge bg-danger">Ya</span>
                                @else
                                    <span class="badge bg-light text-dark border">Tidak</span>
                                @endif
                            </td>
                            <td>{{ number_format($rel->download_count) }}x</td>
                            <td>{{ $rel->uploaded_by ?: '-' }}</td>
                            <td>{{ $rel->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('app-releases.download', $rel->id) }}" class="btn btn-sm btn-outline-primary" title="Download">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <form action="{{ route('app-releases.activate', $rel->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        @if($rel->is_active)
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Nonaktifkan Versi">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        @else
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Aktifkan Versi">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        @endif
                                    </form>
                                    <form action="{{ route('app-releases.destroy', $rel->id) }}" method="POST" onsubmit="return confirm('Hapus rilis {{ $rel->version_name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Belum ada riwayat rilis APK.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Upload APK -->
    <div class="modal fade" id="modalUploadApk" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('app-releases.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Upload APK Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">File APK <span class="text-danger">*</span></label>
                        <input type="file" name="apk_file" class="form-control" accept=".apk" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Version Name <span class="text-danger">*</span></label>
                            <input type="text" name="version_name" class="form-control" placeholder="1.0.1" required>
                            <div class="form-text" style="font-size: 11px;">Tanpa huruf <code>v</code>. Contoh: <code>1.0.1</code> (angka sebelum <code>+</code> di <code>pubspec.yaml</code>).</div>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Version Code <span class="text-danger">*</span></label>
                            <input type="number" name="version_code" class="form-control" min="1" placeholder="2" required>
                            <div class="form-text" style="font-size: 11px;">Angka bulat naik terus. Contoh: <code>2</code> (angka setelah <code>+</code> di <code>pubspec.yaml</code>).</div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Changelog</label>
                        <textarea name="changelog" class="form-control" rows="3" placeholder="Perbaikan bug & penambahan fitur..."></textarea>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="chkActive" checked>
                        <label class="form-check-label" for="chkActive">Jadikan versi aktif (terbaru)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_force_update" value="1" id="chkForce">
                        <label class="form-check-label" for="chkForce">Wajib update (Force Update)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Upload</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
