<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $t) {
            $t->id();
            $t->string('source', 50);
            $t->string('reference', 100)->unique();
            $t->string('status', 24);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('imported_at')->nullable();
            $t->timestamps();
        });
        Schema::create('machines', function (Blueprint $t) {
            $t->id();
            $t->string('terminal_code', 48)->unique();
            $t->string('type', 20);
            $t->timestamps();
        });
        Schema::create('machine_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('machine_id')->constrained();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('import_batch_id')->constrained();
            $t->string('merchant_name')->nullable();
            $t->string('admin_status', 40)->nullable();
            $t->date('effective_from');
            $t->date('effective_until')->nullable();
            $t->unique(['machine_id', 'effective_from']);
            $t->index(['branch_id', 'effective_from']);
            $t->timestamps();
        });
        Schema::create('transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('machine_snapshot_id')->constrained();
            $t->foreignId('import_batch_id')->constrained();
            $t->unsignedInteger('source_row');
            $t->date('local_date');
            $t->time('local_time');
            $t->string('channel', 24);
            $t->decimal('nominal', 20, 2);
            $t->decimal('amount', 20, 2)->nullable();
            $t->string('pcode', 32)->nullable();
            $t->string('respcode', 32)->nullable();
            $t->timestamps();
            $t->unique(['import_batch_id', 'channel', 'source_row'], 'tx_source_unique');
            $t->index(['local_date', 'channel']);
        });
    }

    public function down(): void
    {
        foreach (['transactions', 'machine_snapshots', 'machines', 'import_batches'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
