<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('break_bulk_trailers', function (Blueprint $table) {
            $table->id();
            $table->string('trailer', 50)->unique();
            $table->decimal('max_tonase', 8, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('break_bulk_trailers');
    }
};
