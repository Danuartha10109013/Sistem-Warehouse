<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BreakBulkTittle extends Model
{
    use HasFactory;

    protected $table = 'break_bulk_tittles';

    protected $fillable = [
        'tittle',
        'created_by',
    ];
}
