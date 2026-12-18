<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Support\Accounts;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Data wajib: user per role, Bagan Akun (SAK EMKM), master satuan.
     * Data contoh (produk, saldo awal, transaksi): jalankan `php artisan db:seed --class=DemoSeeder`.
     */
    public function run(): void
    {
        // Produksi: password acak (atau SEED_DEFAULT_PASSWORD). Lokal: 'password' agar mudah dicoba.
        $password = config('store.seed_default_password') ?: (app()->isProduction() ? Str::password(16, symbols: false) : 'password');
        $created = [];

        foreach ([
            ['Pemilik Toko', 'owner@toko.com', 'owner'],
            ['Admin Gudang', 'admin@toko.com', 'admin'],
            ['Kasir Toko', 'kasir@toko.com', 'cashier'],
        ] as [$name, $email, $role]) {
            $user = User::firstOrNew(['email' => $email]);
            $isNew = ! $user->exists;

            $user->forceFill([
                'name' => $name,
                'role' => $role,
                'is_active' => true,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);
            // Jangan pernah menimpa password akun yang sudah ada saat seeder dijalankan ulang.
            if ($isNew) {
                $user->password = $password;
                $created[] = $email;
            }
            $user->save();
        }

        if ($created && app()->isProduction()) {
            $this->command?->warn('Akun awal dibuat: '.implode(', ', $created));
            $this->command?->warn("Password awal: {$password}  (segera ganti setelah login pertama)");
        }

        foreach (Accounts::chart() as [$code, $name, $type, $normal, $isCash]) {
            Account::updateOrCreate(['code' => $code], [
                'name' => $name,
                'type' => $type,
                'normal_balance' => $normal,
                'is_cash' => $isCash,
                'is_active' => true,
            ]);
        }

        foreach ([
            ['PCS', 'Pcs', false],
            ['M', 'Meter', false],
            ['ROLL', 'Roll', false],
            ['BOX', 'Box', false],
            ['DUS', 'Dus', false],
            ['PAK', 'Pak', false],
            ['LSN', 'Lusin', false],
            ['UNIT', 'Unit', false],
        ] as [$code, $name, $allowsDecimal]) {
            Unit::updateOrCreate(['code' => $code], [
                'name' => $name,
                'allows_decimal' => $allowsDecimal,
            ]);
        }

        Supplier::updateOrCreate(['code' => 'SUP-001'], [
            'name' => 'PT Sinar Listrik Abadi',
            'phone' => '021-5550001',
            'address' => 'Glodok, Jakarta Barat',
        ]);
        Supplier::updateOrCreate(['code' => 'SUP-002'], [
            'name' => 'CV Kabel Nusantara',
            'phone' => '031-7770002',
            'address' => 'Surabaya',
        ]);
        Supplier::updateOrCreate(['code' => 'SUP-003'], [
            'name' => 'PT Philips Lighting Indonesia',
            'phone' => '021-8899003',
            'address' => 'Pulogadung, Jakarta Timur',
        ]);
        Supplier::updateOrCreate(['code' => 'SUP-004'], [
            'name' => 'PT Broco & Schneider Distributor',
            'phone' => '021-6623344',
            'address' => 'Mangga Dua, Jakarta Barat',
        ]);

        // Saat dijalankan melalui `php artisan migrate:fresh --seed` di lingkungan lokal/demo,
        // langsung isi skenario demo padat (Saldo Awal 30 Nov 2026 + Transaksi 1–13 Des 2026).
        // Set SEED_DEMO_DATA=false di .env produksi bila ingin database bersih tanpa transaksi dummy.
        // Dilewati saat PHPUnit agar unit test mulai dari database bersih.
        if (! app()->runningUnitTests() && config('store.seed_demo_data', true)) {
            $this->call(FullYear2026Seeder::class);
        }
    }
}
