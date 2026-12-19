<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('break_bulks', function (Blueprint $table) {
            $table->string('tittle')->nullable()->after('id')->index();
        });

        Schema::table('break_bulk_scans', function (Blueprint $table) {
            $table->string('tittle')->nullable()->after('id')->index();
        });

        Schema::table('break_bulk_trailers', function (Blueprint $table) {
            $table->string('tittle')->nullable()->after('id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('break_bulks', function (Blueprint $table) {
            $table->dropIndex(['tittle']);
            $table->dropColumn('tittle');
        });

        Schema::table('break_bulk_scans', function (Blueprint $table) {
            $table->dropIndex(['tittle']);
            $table->dropColumn('tittle');
        });

        Schema::table('break_bulk_trailers', function (Blueprint $table) {
            $table->dropIndex(['tittle']);
            $table->dropColumn('tittle');
        });
    }
};
