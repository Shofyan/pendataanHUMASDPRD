<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminBuat extends Command
{
    protected $signature = 'admin:buat {--ganti : Ganti Admin utama yang sudah ada}';

    protected $description = 'Membuat atau menetapkan satu-satunya akun Admin utama (dijalankan di server)';

    public function handle(): int
    {
        if (!User::adminKey()) {
            $this->error('ADMIN_LOCK_KEY belum diisi di file .env (minimal 32 karakter).');
            $this->line('Buat kunci baru dengan: php -r "echo bin2hex(random_bytes(32));"');

            return self::FAILURE;
        }

        $aktif = User::where('role', 'admin')->get()->first(fn (User $u) => $u->isAdmin());

        if ($aktif && !$this->option('ganti')) {
            $this->error('Admin utama sudah ada: ' . $aktif->email);
            $this->line('Gunakan opsi --ganti hanya jika Admin utama memang harus diganti.');

            return self::FAILURE;
        }

        $email = trim((string) $this->ask('Email akun Admin utama'));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid.');

            return self::FAILURE;
        }

        $target = User::where('email', $email)->first();
        $nama = null;
        $password = null;

        if ($target) {
            $this->info("Akun ditemukan: {$target->name}. Akun ini akan dijadikan Admin utama.");
        } else {
            $this->info('Akun belum ada, akun baru akan dibuat.');

            $nama = trim((string) $this->ask('Nama lengkap'));
            $password = (string) $this->secret('Password (minimal 10 karakter)');
            $ulang = (string) $this->secret('Ulangi password');

            if ($nama === '' || strlen($password) < 10 || $password !== $ulang) {
                $this->error('Nama wajib diisi, password minimal 10 karakter, dan kedua password harus sama.');

                return self::FAILURE;
            }
        }

        if ($aktif) {
            $this->warn("Admin lama ({$aktif->email}) akan diturunkan menjadi Staff.");
        }

        if (!$this->confirm("Jadikan {$email} sebagai satu-satunya Admin utama?")) {
            $this->line('Dibatalkan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($target, $email, $nama, $password) {
            // Pastikan tidak ada admin lain
            DB::table('users')->where('role', 'admin')->update(['role' => 'staff', 'admin_signature' => null]);

            $id = $target
                ? $target->id
                : DB::table('users')->insertGetId([
                    'name' => $nama,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'role' => 'staff',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('users')->where('id', $id)->update([
                'role' => 'admin',
                'admin_signature' => User::signatureFor((int) $id),
            ]);
        });

        $this->info("Selesai. Admin utama: {$email}");
        $this->warn('Simpan ADMIN_LOCK_KEY di tempat aman. Jika kunci hilang atau diganti, status Admin tidak berlaku lagi.');

        return self::SUCCESS;
    }
}