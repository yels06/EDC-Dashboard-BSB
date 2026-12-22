<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Contoh hanya tersedia di lingkungan lokal atau pengujian.');
        }

        $created = DB::transaction(function () {
            $newAccounts = [];
            foreach (array_keys(config('access')) as $role) {
                $email = strtolower($role).'@edc.test';
                if (User::where('email', $email)->exists()) {
                    continue;
                }
                $password = Str::password(18, symbols: false);
                $user = new User(['name' => $role.' Demo', 'email' => $email, 'password' => $password]);
                $user->all_branches = true;
                $user->save();
                $user->assignRole($role);
                $newAccounts[] = [$email, $password];
            }

            if (! DB::table('import_batches')->where('reference', 'demo-master-01')->exists()) {
                $this->seedExample();
            }

            return $newAccounts;
        });

        if (app()->environment('local') && $created) {
            $this->command?->warn('Simpan kata sandi lokal ini. Daftar hanya tampil saat akun dibuat.');
            $this->command?->table(['Email demo', 'Kata sandi lokal'], $created);
        }
    }

    private function seedExample(): void
    {
        $times = ['created_at' => now(), 'updated_at' => now()];
        $branches = [];
        foreach (['A', 'B'] as $code) {
            $branches[$code] = DB::table('branches')->insertGetId([
                'code' => $code, 'name' => 'Cabang '.$code, ...$times,
            ]);
        }
        $batches = [];
        foreach (['master', 'transaksi'] as $source) {
            $batches[$source] = DB::table('import_batches')->insertGetId([
                'source' => $source, 'reference' => "demo-{$source}-01",
                'status' => 'published', 'imported_at' => now(), ...$times,
            ]);
        }
        $snapshots = [];
        foreach ([
            ['T01', 'EDC', 'A', 'Toko Anggrek'],
            ['T02', 'EDC', 'A', 'Kedai Melati'],
            ['T03', 'Mini ATM', 'B', 'Koperasi Cemara'],
        ] as [$code, $type, $branch, $merchant]) {
            $machine = DB::table('machines')->insertGetId([
                'terminal_code' => $code, 'type' => $type, ...$times,
            ]);
            $snapshots[$code] = DB::table('machine_snapshots')->insertGetId([
                'machine_id' => $machine, 'branch_id' => $branches[$branch],
                'merchant_name' => $merchant, 'admin_status' => 'AKTIF',
                'effective_from' => '2026-12-18', 'import_batch_id' => $batches['master'], ...$times,
            ]);
        }
        foreach ([
            ['T01', '2026-12-18', '09:05:03', 'ON US', 15000, 2],
            ['T01', '2026-12-18', '11:30:00', 'ON US', 25000, 3],
            ['T03', '2026-12-19', '14:20:00', 'MINI ATM', 60000, 2],
        ] as [$code, $date, $time, $channel, $nominal, $row]) {
            DB::table('transactions')->insert([
                'machine_snapshot_id' => $snapshots[$code], 'local_date' => $date,
                'local_time' => $time, 'channel' => $channel, 'nominal' => $nominal,
                'import_batch_id' => $batches['transaksi'], 'source_row' => $row, ...$times,
            ]);
        }
    }
}
