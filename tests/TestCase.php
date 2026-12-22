<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase
{
    use RefreshDatabase;

    public function createApplication(): \Illuminate\Foundation\Application
    {
        $app = parent::createApplication();
        if (! $app->environment('testing')
            || $app['config']['database.default'] !== 'sqlite'
            || $app['config']['database.connections.sqlite.database'] !== ':memory:') {
            throw new \RuntimeException('Tes hanya dijalankan di SQLite dalam memori. Coba php artisan config:clear.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    // SQLite :memory: selalu mulai kosong. Tidak perlu menghapus tabel saat bootstrap tes.
    protected function migrateDatabases(): void
    {
        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();
    }

    protected function account(string $name): User
    {
        return User::where('email', strtolower($name).'@edc.test')->firstOrFail();
    }
}
