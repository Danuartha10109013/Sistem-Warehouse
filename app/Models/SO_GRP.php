<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SO_GRP extends Model
{
    protected $table = 'so_grp';
    protected $fillable = [
        'date',
        'so',
        'delivery_no',
        'coil_no',
        'delv_weight',
        'thick',
        'width_batch',
        'thicknes',
        'storagebin_grp',
        'status',
        'coil_scan',
        'weight_scan',
        'waktu_scan',
        'scanner',
        'keterangan',
    ];
}
