<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('import_batch_branches', function (Blueprint $table) {
            // Kode saat ini tidak membuktikan kode yang dilihat pada pratinjau lama.
            $table->string('preview_code', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('import_batch_branches', function (Blueprint $table) {
            $table->dropColumn('preview_code');
        });
    }
};
