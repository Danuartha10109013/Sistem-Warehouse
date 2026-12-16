<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rekap_prds', function (Blueprint $table) {
            if (Schema::hasColumn('rekap_prds', 'pengeluaran_ttl')) {
                $table->dropColumn('pengeluaran_ttl');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rekap_prds', function (Blueprint $table) {
            if (!Schema::hasColumn('rekap_prds', 'pengeluaran_ttl')) {
                $table->integer('pengeluaran_ttl')->default(0)->after('pengeluaran_tml');
            }
        });
    }
};
