<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AdminCek extends Command
{
    protected $signature = 'admin:cek {--perbaiki : Turunkan akun berperan admin yang tanda tangannya tidak sah menjadi Staff}';

    protected $description = 'Memeriksa keabsahan akun Admin di database';

    public function handle(): int
    {
        $this->line('Kunci keamanan di .env: ' . (User::adminKey() ? 'terpasang' : 'BELUM diisi'));

        $rows = User::where('role', 'admin')->get();

        if ($rows->isEmpty()) {
            $this->warn('Tidak ada akun berperan admin di database. Jalankan: php artisan admin:buat');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Email', 'Status'],
            $rows->map(fn (User $u) => [$u->id, $u->email, $u->isAdmin() ? 'SAH' : 'TIDAK SAH'])->all()
        );

        $tidakSah = $rows->reject(fn (User $u) => $u->isAdmin());
        $this->line('Admin sah: ' . ($rows->count() - $tidakSah->count()));

        if ($tidakSah->isNotEmpty()) {
            $this->error($tidakSah->count() . ' akun berperan admin tetapi tanda tangannya tidak sah (kemungkinan diubah langsung di database).');

            if ($this->option('perbaiki')) {
                DB::table('users')->whereIn('id', $tidakSah->pluck('id')->all())
                    ->update(['role' => 'staff', 'admin_signature' => null]);

                $this->info('Akun tidak sah sudah diturunkan menjadi Staff.');
            } else {
                $this->line('Jalankan: php artisan admin:cek --perbaiki');
            }
        }

        return self::SUCCESS;
    }
}