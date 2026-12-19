<?php

/*
|--------------------------------------------------------------------------
| Informasi Toko Listrik Berkat Jaya (Landing Page Publik Jualan)
|--------------------------------------------------------------------------
*/

return [
    'name' => env('STORE_NAME', 'Berkat Jaya'),
    'tagline' => env('STORE_TAGLINE', 'Toko Listrik Terlengkap & Terpercaya'),
    'whatsapp' => env('STORE_WHATSAPP', '6281215095285'),
    'phone' => env('STORE_PHONE', '+62 812-1509-5285'),
    'address' => env('STORE_ADDRESS', 'Jl. Baterman Besar No.277, Kembangsari, Kec. Semarang Tengah, Kota Semarang, Jawa Tengah 50133'),
    'hours' => env('STORE_HOURS', 'Senin - Sabtu: 08.00 - 17.00 WIB'),

    // Tautan langsung ke Google Maps Toko Berkat Jaya (Jl. Baterman Besar No.277, Kembangsari, Semarang Tengah)
    'maps_url' => env('STORE_MAPS_URL', 'https://maps.google.com/maps?q=Toko+Berkat+Jaya,+Jl.+Baterman+Besar+No.277,+Kembangsari,+Kec.+Semarang+Tengah,+Kota+Semarang,+Jawa+Tengah+50133&ftid=0x2e708bb91ad3ac63:0x758c36b20c854421&hl=id'),

    // URL embed iframe Google Maps yang akurat ke alamat Semarang Tengah
    'maps_embed' => env('STORE_MAPS_EMBED', 'https://maps.google.com/maps?q=Jl.+Baterman+Besar+No.277,+Kembangsari,+Kec.+Semarang+Tengah,+Kota+Semarang,+Jawa+Tengah+50133&hl=id&z=17&output=embed'),

    // Pengaturan seeder (dibaca via config agar tetap valid saat php artisan config:cache aktif)
    'seed_default_password' => env('SEED_DEFAULT_PASSWORD'),
    'seed_demo_data' => (bool) env('SEED_DEMO_DATA', true),
];
