@extends('layout.pegawai.main')
@section('title', 'Shipment G')
@section('content')
@php($prefix = Auth::user()->role == 0 ? 'Ship-Mark.admin.' : 'Ship-Mark.pegawai.')
<div class="container-fluid"><div class="row"><div class="col-sm-12 col-lg-12">
    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if ($errors->any()) <div class="alert alert-danger"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <div class="save d-flex justify-content-between align-items-center mb-3">
        <a class="btn btn-primary" href="{{ route($prefix . 'shipment-g-add') }}">Tambah Data</a>
        <form action="{{ route($prefix . 'shipment-g-import') }}" method="POST" enctype="multipart/form-data" class="d-flex align-items-center">
            @csrf <label class="sr-only" for="shipment-g-file">Impor Excel Shipment G</label>
            <input id="shipment-g-file" type="file" name="file" accept=".xlsx,.xls" required>
            <button type="submit" class="btn btn-success">Save</button>
        </form>
    </div>
    <div class="iq-card"><div class="iq-card-header"><h4 class="card-title">Shipment G</h4></div><div class="iq-card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="mb-0">All data of Shipment type G <a href="{{ route($prefix . 'shipment-g-template') }}">Download Template</a></p>
            <form class="form-inline" method="GET" action="{{ route($prefix . 'shipment-g') }}"><div class="input-group">
                <input type="text" name="search" class="form-control" value="{{ $search }}" placeholder="Search by no SO" aria-label="Search by no SO">
                <div class="input-group-append"><button class="btn btn-primary" type="submit">Search</button></div>
            </div></form>
        </div>
        <table class="table"><thead><tr><th>#</th><th>No SO</th><th>Action</th></tr></thead><tbody>
            @forelse ($groups as $group)
                <tr><th>{{ $loop->iteration }}</th><td>{{ $group->so }}</td><td><a class="btn btn-primary" href="{{ route($prefix . 'shipment-g-show', $group->id) }}"><i class="ri-eye-line"></i>Show</a></td></tr>
            @empty <tr><td colspan="3" class="text-center">Data Tidak Ada</td></tr> @endforelse
        </tbody></table>
    </div></div>
</div></div></div>
@endsection
