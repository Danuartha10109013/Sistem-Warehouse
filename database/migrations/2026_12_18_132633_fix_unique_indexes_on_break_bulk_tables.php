<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('break_bulk_trailers', function (Blueprint $table) {
            $table->dropUnique('break_bulk_trailers_trailer_unique');
            $table->unique(['tittle_id', 'trailer'], 'break_bulk_trailers_tittle_trailer_unique');
        });
    }

    public function down(): void
    {
        Schema::table('break_bulk_trailers', function (Blueprint $table) {
            $table->dropUnique('break_bulk_trailers_tittle_trailer_unique');
            $table->unique('trailer', 'break_bulk_trailers_trailer_unique');
        });
    }
};
