<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // General
            ['key' => 'shop_name', 'value' => 'Kopi Rahasia', 'group' => 'general', 'label' => 'Nama Coffee Shop', 'type' => 'text'],
            ['key' => 'shop_tagline', 'value' => 'Fall in Love with Coffee in Blissful Delight!', 'group' => 'general', 'label' => 'Tagline Hero', 'type' => 'text'],
            ['key' => 'shop_description', 'value' => 'Welcome to our cozy coffee corner, where every cup is crafted with care for your blissful moment.', 'group' => 'general', 'label' => 'Deskripsi Singkat', 'type' => 'textarea'],
            ['key' => 'opening_hours', 'value' => '08:00 - 22:00 WIB', 'group' => 'general', 'label' => 'Jam Operasional', 'type' => 'text'],

            // Contact
            ['key' => 'shop_address', 'value' => 'Silakan perbarui alamat outlet melalui Pengaturan Admin', 'group' => 'contact', 'label' => 'Alamat Outlet', 'type' => 'textarea'],
            ['key' => 'shop_phone', 'value' => '', 'group' => 'contact', 'label' => 'Nomor Telepon / WhatsApp', 'type' => 'text'],
            ['key' => 'shop_email', 'value' => 'hello@kopirahasia.test', 'group' => 'contact', 'label' => 'Email Kontak', 'type' => 'email'],
            ['key' => 'shop_instagram', 'value' => '', 'group' => 'contact', 'label' => 'Instagram', 'type' => 'text'],
        ];

        foreach ($defaults as $setting) {
            Setting::query()->firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
