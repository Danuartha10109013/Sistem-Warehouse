<?php

namespace App\Http\Controllers;

use App\Exports\ShippmentGTemplate;
use App\Imports\ShippmentGImport;
use App\Models\ShipG;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class ShippmentG extends Controller
{
    private function routeName(string $suffix = ''): string
    {
        return 'Ship-Mark.'.(Auth::user()->role == 0 ? 'admin' : 'pegawai').'.shipment-g'.$suffix;
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'unicode' => ['required', 'string', 'max:255'],
            'pod' => ['required', 'string', 'max:255'],
            'spec' => ['required', 'string', 'max:4000'],
            'size' => ['required', 'string', 'max:255'],
            'heat_no' => ['required', 'string', 'max:255'],
            'Attribute' => ['required', 'string', 'max:255'],
            'so' => ['required', 'string', 'max:255'],
            'customer' => ['nullable', 'string', 'max:255'],
        ]);
        $data['heat no'] = $data['heat_no'];
        unset($data['heat_no']);
        return $data;
    }

    public function index(Request $request)
    {
        $search = $request->input('search', '');
        $groups = ShipG::query()->when($search !== '', fn ($q) => $q->where('so', 'like', "%{$search}%"))
            ->selectRaw('MIN(id) as id, so')->groupBy('so')->orderBy('so')->get();
        return view('pegawai.shippmentg.index', compact('groups', 'search'));
    }

    public function create() { return view('pegawai.shippmentg.form', ['shipment' => new ShipG]); }

    public function store(Request $request)
    {
        ShipG::create($this->validated($request));
        return redirect()->route($this->routeName())->with('success', 'Shipment G berhasil ditambahkan.');
    }

    public function edit(ShipG $shipment) { return view('pegawai.shippmentg.form', compact('shipment')); }

    public function update(Request $request, ShipG $shipment)
    {
        $shipment->update($this->validated($request));
        return redirect()->route($this->routeName('-show'), $shipment)->with('success', 'Shipment G berhasil diperbarui.');
    }

    public function show(Request $request, ShipG $shipment)
    {
        $search = $request->input('search', '');
        $data = ShipG::where('so', $shipment->so)->when($search !== '', fn ($q) => $q->where('unicode', 'like', "%{$search}%"))->orderBy('id')->get();
        return view('pegawai.shippmentg.show', compact('shipment', 'search', 'data'));
    }

    public function destroy(ShipG $shipment)
    {
        $so = $shipment->so;
        $shipment->delete();
        $remaining = ShipG::where('so', $so)->first();
        return $remaining ? redirect()->route($this->routeName('-show'), $remaining)->with('success', 'Data berhasil dihapus.')
            : redirect()->route($this->routeName())->with('success', 'Data berhasil dihapus.');
    }

    public function template() { return Excel::download(new ShippmentGTemplate, 'ShippmentG.xlsx'); }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:2048']]);
        Excel::import(new ShippmentGImport, $request->file('file'));
        return redirect()->route($this->routeName())->with('success', 'Data Shipment G berhasil diimpor.');
    }

    public function print(ShipG $shipment)
    {
        $data = ShipG::where('so', $shipment->so)->orderBy('id')->get();
        return view('pegawai.shippmentg.print', compact('data'));
    }

    public function printOne(ShipG $shipment)
    {
        $data = collect([$shipment]);
        return view('pegawai.shippmentg.print', compact('data'));
    }
}
