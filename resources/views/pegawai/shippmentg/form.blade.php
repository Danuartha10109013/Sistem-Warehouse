@extends('layout.pegawai.main')
@section('title', 'Shipment G')
@section('content')
@php($prefix = Auth::user()->role == 0 ? 'Ship-Mark.admin.' : 'Ship-Mark.pegawai.')
<div class="container mt-5"><h1 class="text-center mb-4">{{ $shipment->exists ? 'Edit' : 'Tambah' }} Shipment G</h1><div class="card shadow p-4">
    @if ($errors->any()) <div class="alert alert-danger"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <form method="POST" action="{{ $shipment->exists ? route($prefix . 'shipment-g-update', $shipment->id) : route($prefix . 'shipment-g-store') }}">
        @csrf @if ($shipment->exists) @method('PUT') @endif
        @foreach (['so' => 'SO', 'unicode' => 'Unicode', 'pod' => 'POD', 'spec' => 'Spec', 'size' => 'Size', 'heat_no' => 'Heat no', 'Attribute' => 'Attribute'] as $name => $label)
            <div class="mb-3"><label for="{{ $name }}">{{ $label }}</label>
                @if ($name === 'spec')
                    <textarea class="form-control" id="{{ $name }}" name="{{ $name }}" maxlength="4000" required>{{ old($name, $shipment->spec) }}</textarea>
                @else
                    <input class="form-control" id="{{ $name }}" name="{{ $name }}" maxlength="255" value="{{ old($name, $name === 'heat_no' ? $shipment->getAttribute('heat no') : $shipment->getAttribute($name)) }}" required>
                @endif
            </div>
        @endforeach
        <div class="mb-3"><label for="customer">Customer</label>
            <input class="form-control" id="customer" name="customer" maxlength="255" value="{{ old('customer', $shipment->customer) }}">
        </div>
        <button class="btn btn-primary w-100" type="submit">Simpan</button>
    </form>
</div></div>
@endsection
