<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['break_bulks', 'break_bulk_scans', 'break_bulk_trailers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('tittle_id')->nullable()->after('id')->index();
            });
        }

        // Backfill tittle_id dari nama tittle yang sudah ada
        $tittles = DB::table('break_bulk_tittles')->pluck('id', 'tittle');
        foreach ($tittles as $name => $id) {
            DB::table('break_bulks')->where('tittle', $name)->update(['tittle_id' => $id]);
            DB::table('break_bulk_scans')->where('tittle', $name)->update(['tittle_id' => $id]);
            DB::table('break_bulk_trailers')->where('tittle', $name)->update(['tittle_id' => $id]);
        }

        foreach (['break_bulks', 'break_bulk_scans', 'break_bulk_trailers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropIndex(['tittle']);
                $table->dropColumn('tittle');
                $table->foreign('tittle_id')->references('id')->on('break_bulk_tittles')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['break_bulks', 'break_bulk_scans', 'break_bulk_trailers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['tittle_id']);
                $table->dropIndex(['tittle_id']);
                $table->dropColumn('tittle_id');
                $table->string('tittle')->nullable()->after('id')->index();
            });
        }
    }
};
