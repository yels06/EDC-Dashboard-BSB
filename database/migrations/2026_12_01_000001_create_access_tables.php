<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('code', 32)->unique();
            $t->string('name', 120);
            $t->timestamps();
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->boolean('is_active')->default(true);
            $t->boolean('all_branches')->default(false);
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->rememberToken();
            $t->timestamps();
        });

        // Skema Spatie Permission untuk satu guard web, tanpa teams.
        foreach (['permissions', 'roles'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->string('name', 125);
                $t->string('guard_name', 50);
                $t->timestamps();
                $t->unique(['name', 'guard_name']);
            });
        }
        foreach (['role', 'permission'] as $kind) {
            Schema::create("model_has_{$kind}s", function (Blueprint $t) use ($kind) {
                $t->foreignId($kind.'_id')->constrained($kind.'s')->cascadeOnDelete();
                $t->string('model_type', 150);
                $t->unsignedBigInteger('model_id');
                $t->index(['model_id', 'model_type']);
                $t->primary([$kind.'_id', 'model_id', 'model_type']);
            });
        }
        Schema::create('role_has_permissions', function (Blueprint $t) {
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->primary(['permission_id', 'role_id']);
        });
    }

    public function down(): void
    {
        foreach (['role_has_permissions', 'model_has_permissions', 'model_has_roles',
            'roles', 'permissions', 'users', 'branches'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
