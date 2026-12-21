@extends('layout.pegawai.main')
@section('title', 'Shipment G')
@section('content')
@php($prefix = Auth::user()->role == 0 ? 'Ship-Mark.admin.' : 'Ship-Mark.pegawai.')
<div class="container-fluid">
    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    <div class="iq-card"><div class="iq-card-body">
        <div class="d-flex justify-content-between align-items-center mb-3"><h4>Shipment G: {{ $shipment->so }}</h4><a class="btn btn-primary" href="{{ route($prefix . 'shipment-g-add') }}">Tambah Data</a></div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a class="btn btn-success" href="{{ route($prefix . 'shipment-g-print', $shipment->id) }}">Cetak Semua</a>
            <form class="form-inline" method="GET" action="{{ route($prefix . 'shipment-g-show', $shipment->id) }}"><input class="form-control mr-2" type="search" name="search" value="{{ $search }}" placeholder="Cari Unicode" aria-label="Cari Unicode"><button class="btn btn-primary">Cari</button></form>
        </div>
        <div class="table-responsive"><table class="table"><thead><tr><th>#</th><th>SO</th><th>Unicode</th><th>POD</th><th>Spec</th><th>Size</th><th>Heat no</th><th>Attribute</th><th>Customer</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($data as $item)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $item->so }}</td><td>{{ $item->unicode }}</td><td>{{ $item->pod }}</td><td>{{ $item->spec }}</td><td>{{ $item->size }}</td><td>{{ $item->getAttribute('heat no') }}</td><td>{{ $item->getAttribute('Attribute') }}</td><td>{{ trim($item->customer ?? '') !== '' ? $item->customer : '-' }}</td><td>
                    <a class="btn btn-primary" href="{{ route($prefix . 'shipment-g-printone', $item->id) }}">Cetak</a>
                    <a class="btn btn-warning" href="{{ route($prefix . 'shipment-g-edit', $item->id) }}">Edit</a>
                    <form class="d-inline" method="POST" action="{{ route($prefix . 'shipment-g-delete', $item->id) }}" onsubmit="return confirm('Hapus data Shipment G ini?')">@csrf @method('DELETE') <button type="submit" class="btn btn-danger">Hapus</button></form>
                </td></tr>
            @empty <tr><td colspan="10" class="text-center">Data Tidak Ada</td></tr> @endforelse
        </tbody></table></div>
    </div></div>
</div>
@endsection
