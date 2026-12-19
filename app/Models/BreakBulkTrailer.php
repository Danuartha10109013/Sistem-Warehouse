<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BreakBulkTrailer extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'break_bulk_trailers';

    protected $fillable = [
        'tittle_id',
        'trailer',
        'max_tonase',
    ];

    protected $casts = [
        'max_tonase' => 'decimal:2',
    ];
}
