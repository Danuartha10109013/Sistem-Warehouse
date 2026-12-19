<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppRelease extends Model
{
    protected $fillable = [
        'version_name',
        'version_code',
        'platform',
        'file_path',
        'original_name',
        'file_size',
        'sha256',
        'changelog',
        'is_active',
        'is_force_update',
        'download_count',
        'uploaded_by',
    ];

    protected $casts = [
        'version_code'    => 'integer',
        'file_size'       => 'integer',
        'is_active'       => 'boolean',
        'is_force_update' => 'boolean',
        'download_count'  => 'integer',
    ];

    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }
}
