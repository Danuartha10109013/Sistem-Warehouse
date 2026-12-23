<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class ShipG extends Model
{
    use LogsActivity;

    protected $table = 'shippmentg';

    protected $fillable = ['unicode', 'pod', 'spec', 'size', 'heat no', 'Attribute', 'so', 'customer'];
}
