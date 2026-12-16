<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shippmentg', function (Blueprint $table) {
            $table->id();
            $table->string('unicode');
            $table->string('pod');
            $table->text('spec');
            $table->string('size');
            $table->string('heat no');
            $table->string('Attribute');
            $table->string('so')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shippmentg');
    }
};
