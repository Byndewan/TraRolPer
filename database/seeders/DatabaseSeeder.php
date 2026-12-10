<?php

namespace Database\Seeders;

use App\Models\AboutItem;
use App\Models\ContactItem;
use App\Models\CounterItem;
use App\Models\HomeItem;
use App\Models\Setting;
use App\Models\TermPrivacyItem;
use App\Models\WelcomeItem;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data awal untuk instalasi baru. Aman dijalankan berulang: konten hanya dibuat
     * bila tabelnya masih kosong. Admin awal dibuat dari ADMIN_EMAIL / ADMIN_PASSWORD (lihat PermissionSeeder).
     */
    public function run(): void
    {
        $this->call(PermissionSeeder::class);

        $content = [
            Setting::class => SettingSeeder::class,
            HomeItem::class => HomeItemSeeder::class,
            WelcomeItem::class => WelcomeItemSeeder::class,
            AboutItem::class => AboutItemSeeder::class,
            CounterItem::class => CounterItemSeeder::class,
            ContactItem::class => ContactItemSeeder::class,
            TermPrivacyItem::class => TermPrivacyItemSeeder::class,
        ];

        foreach ($content as $model => $seeder) {
            if (!$model::query()->exists()) {
                $this->call($seeder);
            }
        }
    }
}
