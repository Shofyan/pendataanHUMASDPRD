<?php

namespace Database\Seeders;

use App\Models\AdvertisingPlan;
use App\Models\Advertorial;
use App\Models\Company;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            if (app()->environment('local')) {
                foreach ([
                    ['name' => 'Admin Humas', 'email' => 'admin@humas.test', 'password' => 'Admin12345', 'admin' => true],
                    ['name' => 'Hana', 'email' => 'hana@email.test', 'password' => '12345678', 'admin' => false],
                ] as $account) {
                    $user = User::firstOrCreate(['email' => $account['email']], [
                        'name' => $account['name'],
                        'password' => Hash::make($account['password']),
                    ]);
                    if ($user->wasRecentlyCreated && $account['admin'] && User::adminKey()
                        && !User::where('role', 'admin')->exists()) {
                        DB::table('users')->where('id', $user->id)->update([
                            'role' => 'admin',
                            'admin_signature' => User::signatureFor($user->id),
                        ]);
                    }
                }
            }

            $media = collect([
                ['nama_media' => 'Harian Bogor Contoh', 'tipe' => 'cetak', 'rate_card' => 2500000],
                ['nama_media' => 'Warta Daerah Contoh', 'tipe' => 'cetak', 'rate_card' => 1750000],
                ['nama_media' => 'Portal Bogor Contoh', 'tipe' => 'online', 'rate_card' => 1000000],
                ['nama_media' => 'Kabar Publik Contoh', 'tipe' => 'online', 'rate_card' => 750000],
            ])->map(fn ($item) => Media::firstOrCreate(['nama_media' => $item['nama_media']], $item));

            $names = [
                'PT Contoh Media Nusantara', 'PT Contoh Bogor Sejahtera',
                'CV Contoh Citra Publik', 'PT Contoh Warta Mandiri',
                'PT Contoh Pilar Komunikasi', 'CV Contoh Suara Daerah',
                'PT Contoh Lentera Informasi', 'PT Contoh Aksara Digital',
                'CV Contoh Mitra Kreatif', 'PT Contoh Pelita Persada',
            ];
            $today = now('Asia/Jakarta')->startOfDay();

            foreach ($names as $index => $name) {
                $number = $index + 1;
                $company = Company::firstOrCreate(['email' => "company{$number}@example.test"], [
                    'nama_perusahaan' => $name,
                    'pic_nama' => "Kontak Contoh {$number}",
                    'pic_kontak' => sprintf('08120000%04d', $number),
                    'alamat' => "Jl. Contoh No. {$number}, Bogor, Jawa Barat (data fiktif)",
                ]);

                for ($offset = 0; $offset < 6; $offset++) {
                    $period = $today->copy()->startOfMonth()->subMonths($offset);
                    $outlet = $media[($index + $offset) % $media->count()];
                    $plan = AdvertisingPlan::firstOrCreate([
                        'company_id' => $company->id,
                        'media_id' => $outlet->id,
                        'bulan' => $period->month,
                        'tahun' => $period->year,
                    ], ['kuota' => 3, 'catatan' => 'Rencana publikasi contoh.']);
                    $status = ['sudah_dibayar', 'belum_dibayar', 'jatuh_tempo'][($index + $offset) % 3];
                    $receipt = $offset === 0 ? $today->copy()->subDays(2) : $period->copy()->addDays(4);
                    $due = $status === 'jatuh_tempo'
                        ? ($offset === 0 ? $today->copy()->subDay() : $receipt->copy()->addDays(14))
                        : $receipt->copy()->addDays(30);
                    if ($status === 'belum_dibayar' && $due->lt($today)) {
                        $status = 'jatuh_tempo';
                    }

                    Advertorial::firstOrCreate([
                        'no_invoice' => sprintf('SAMPLE-%s-%02d', $period->format('Ym'), $number),
                    ], [
                        'company_id' => $company->id,
                        'media_id' => $outlet->id,
                        'plan_id' => $plan->id,
                        'judul' => "Publikasi kegiatan DPRD — {$name}",
                        'waktu_tayang' => $receipt,
                        'tanggal_kwitansi' => $receipt,
                        'tanggal_jatuh_tempo' => $due,
                        'tanggal_dibayar' => $status === 'sudah_dibayar' ? $receipt->copy()->addDay() : null,
                        'nominal' => $outlet->rate_card + ($index * 100000),
                        'status' => $status,
                        'catatan' => 'Data contoh untuk pengembangan lokal.',
                    ]);
                }
            }
        });
    }
}
