<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            $table->string('file_path')->nullable();
            $table->char('file_hash', 64)->nullable();
            $table->string('csv_sheet', 24)->nullable();
            $table->unsignedInteger('row_count')->nullable();
            $table->unsignedInteger('error_count')->default(0);
            $table->json('issues')->nullable();
            $table->index(['status', 'source']);
        });
        Schema::create('import_batch_branches', function (Blueprint $table) {
            $table->foreignId('import_batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->primary(['import_batch_id', 'branch_id']);
            $table->index(['branch_id', 'import_batch_id']);
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['machine_snapshot_id', 'channel', 'local_date'], 'tx_snapshot_period');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', fn (Blueprint $table) => $table->dropIndex('tx_snapshot_period'));
        Schema::dropIfExists('import_batch_branches');
        Schema::table('import_batches', function (Blueprint $table) {
            $table->dropIndex(['status', 'source']);
            $table->dropColumn(['file_path', 'file_hash', 'csv_sheet', 'row_count', 'error_count', 'issues']);
        });
    }
};
