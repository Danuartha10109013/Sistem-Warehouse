@extends('break_bulk.layout.V_template')

@section('title', 'Pilih Tittle Break Bulk')
@section('hide_sidebar', true)

@section('content')
<div class="row mb-4 align-items-center g-3">
    <div class="col-lg-5">
        <h3 class="fw-bold text-dark mb-1">
            <i class="fas fa-dolly-flatbed text-primary me-2"></i>Setting Break Bulk
        </h3>
        <p class="text-muted mb-0">Pilih Tittle yang sudah ada atau buat Tittle baru untuk memulai.</p>
    </div>
    <div class="col-lg-7">
        <div class="d-flex flex-wrap justify-content-lg-end gap-2">
            {{-- Pencarian Umum --}}
            <form action="{{ route('break-bulk.index') }}" method="GET" class="d-flex flex-grow-1 flex-lg-grow-0" style="min-width: 260px;">
                <div class="input-group">
                    <input type="text" name="q" class="form-control" placeholder="Cari atribut, No SO, trailer, tittle..." value="{{ $searchQuery ?? '' }}">
                    <button type="submit" class="btn btn-primary" title="Cari">
                        <i class="fas fa-search"></i>
                    </button>
                    @if(!empty($searchQuery))
                        <a href="{{ route('break-bulk.index') }}" class="btn btn-outline-secondary" title="Reset Pencarian">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </form>

            {{-- Tombol Tambah Tittle --}}
            <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahTittle">
                <i class="fas fa-plus me-1"></i> Tambah Tittle
            </button>

            {{-- Tombol Master Data --}}
            <a href="{{ route('break-bulk.master-data') }}" class="btn btn-outline-primary fw-semibold">
                <i class="fas fa-database me-1"></i> Master Data
            </a>
        </div>
    </div>
</div>

{{-- Hasil Pencarian Umum --}}
@if(!empty($searchQuery))
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold text-dark mb-0">
            <i class="fas fa-search text-primary me-2"></i>Hasil Pencarian: "{{ $searchQuery }}" ({{ $searchResults->count() }} ditemukan)
        </h6>
        <a href="{{ route('break-bulk.index') }}" class="btn btn-sm btn-outline-secondary">Tutup</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Sumber</th>
                        <th>Tittle</th>
                        <th>Atribut</th>
                        <th>Trailer</th>
                        <th>Produk</th>
                        <th class="text-end">Berat (kg)</th>
                        <th>No SO</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($searchResults as $res)
                        <tr>
                            <td>
                                <span class="badge {{ $res->sumber === 'Scan' ? 'bg-success-subtle text-success' : 'bg-info-subtle text-info' }}">
                                    {{ $res->sumber }}
                                </span>
                            </td>
                            <td class="fw-semibold">{{ $res->tittle ?: '-' }}</td>
                            <td class="font-monospace">{{ $res->atribut }}</td>
                            <td>{{ $res->trailer }}</td>
                            <td>{{ $res->product }}</td>
                            <td class="text-end">{{ number_format($res->weight, 2, '.', ',') }}</td>
                            <td>{{ $res->no_so ?: '-' }}</td>
                            <td class="text-center">
                                @if($res->tittle_id)
                                    <form action="{{ route('break-bulk.select-tittle') }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="tittle_id" value="{{ $res->tittle_id }}">
                                        <button type="submit" class="btn btn-sm btn-primary">Buka Tittle</button>
                                    </form>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Tidak ada data yang cocok dengan "{{ $searchQuery }}".</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

{{-- Daftar Tittle Tersedia --}}
<div class="row g-3">
    @forelse($tittleStats as $item)
        <div class="col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-light text-primary border border-primary-subtle px-2 py-1">Tittle</span>
                            @if($item->id)
                                <button type="button" class="btn btn-sm btn-link text-primary p-0" title="Edit Tittle"
                                    data-bs-toggle="modal" data-bs-target="#modalEditTittle{{ $item->id }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                            @endif
                        </div>
                        <h5 class="fw-bold text-dark mb-3">{{ $item->tittle }}</h5>
                        <div class="small text-muted mb-3">
                            <div><i class="fas fa-file-excel me-1"></i> Data Import: <strong>{{ number_format($item->total_data) }}</strong> Coil</div>
                            <div><i class="fas fa-barcode me-1"></i> Hasil Scan: <strong>{{ number_format($item->total_scans) }}</strong> Coil</div>
                            <div><i class="fas fa-weight-hanging me-1"></i> Total Tonase: <strong>{{ number_format($item->total_weight / 1000, 2, '.', ',') }}</strong> Ton</div>
                        </div>
                    </div>
                    <form action="{{ route('break-bulk.select-tittle') }}" method="POST">
                        @csrf
                        <input type="hidden" name="tittle_id" value="{{ $item->id }}">
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="fas fa-sign-in-alt me-1"></i> Buka
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                    <p class="mb-2">Belum ada Tittle Break Bulk tersimpan.</p>
                    <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahTittle">
                        <i class="fas fa-plus me-1"></i> Tambah Tittle Pertama
                    </button>
                </div>
            </div>
        </div>
    @endforelse
</div>

{{-- Modal Edit Tittle --}}
@foreach($tittleStats as $item)
    @if($item->id)
    <div class="modal fade" id="modalEditTittle{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-edit text-primary me-2"></i>Edit Nama Tittle
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('break-bulk.tittle.update', $item->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <label for="edit_tittle_{{ $item->id }}" class="form-label fw-semibold">Nama Tittle</label>
                        <input type="text" name="tittle" id="edit_tittle_{{ $item->id }}" class="form-control" value="{{ $item->tittle }}" required maxlength="150">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="fas fa-save me-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endforeach

{{-- Modal Tambah Tittle --}}
<div class="modal fade" id="modalTambahTittle" tabindex="-1" aria-labelledby="modalTambahTittleLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalTambahTittleLabel">
                    <i class="fas fa-plus-circle text-primary me-2"></i>Tambah Tittle Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('break-bulk.select-tittle') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <label for="new_tittle" class="form-label fw-semibold">Nama Tittle</label>
                    <input type="text" name="tittle" id="new_tittle" class="form-control" placeholder="Contoh: Break Bulk Kapal A / Januari 2027" required maxlength="150" autofocus>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="fas fa-arrow-right me-1"></i> Simpan &amp; Masuk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
