<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Semua permission panel admin + role super_admin yang memiliki semuanya.
 * Aman dijalankan berulang (firstOrCreate). Admin awal dibuat dari ADMIN_EMAIL / ADMIN_PASSWORD bila diisi.
 */
class PermissionSeeder extends Seeder
{
    public const PERMISSIONS = [
        'Perizinan',
        'approve.commentBlog',
        'approve.infoPemesanan',
        'approve.ulasan',
        'balas.ulasan',
        'buka.message.penggguna',
        'edit.anggota',
        'edit.beranda',
        'edit.blogKategori',
        'edit.blogPost',
        'edit.counter',
        'edit.destinasi',
        'edit.fasilitas',
        'edit.fitur',
        'edit.kontak',
        'edit.paket',
        'edit.pengaturan',
        'edit.pengguna',
        'edit.pertanyaan',
        'edit.privacy.policy',
        'edit.slider',
        'edit.tentang',
        'edit.testimoni',
        'edit.tur',
        'edit.voucher',
        'edit.welcome',
        'hapus.anggota',
        'hapus.blogKategori',
        'hapus.blogPost',
        'hapus.commentBlog',
        'hapus.destinasi',
        'hapus.fasilitas',
        'hapus.fasilitas.paket',
        'hapus.fitur',
        'hapus.galery.fasilitas',
        'hapus.galeryFoto.destinasi',
        'hapus.galeryFoto.paket',
        'hapus.galeryVideo.destinasi',
        'hapus.galeryVideo.paket',
        'hapus.infoPemesanan',
        'hapus.paket',
        'hapus.pengguna',
        'hapus.pengikut',
        'hapus.pertanyaan',
        'hapus.pertanyaan.paket',
        'hapus.rencana',
        'hapus.slider',
        'hapus.sponsor',
        'hapus.testimoni',
        'hapus.tur',
        'hapus.ulasan',
        'hapus.voucher',
        'infofaktur.infoPemesanan',
        'kirimEmail.pengikut',
        'lihat.anggota',
        'lihat.beranda',
        'lihat.blogKategori',
        'lihat.blogPost',
        'lihat.commentBlog',
        'lihat.counter',
        'lihat.dashboard',
        'lihat.destinasi',
        'lihat.fasilitas.paket',
        'lihat.fitur',
        'lihat.galery.fasilitas',
        'lihat.galeryFoto.destinasi',
        'lihat.galeryFoto.paket',
        'lihat.galeryVideo.destinasi',
        'lihat.galeryVideo.paket',
        'lihat.infoPemesanan',
        'lihat.kirimEmail',
        'lihat.kontak',
        'lihat.laporan',
        'lihat.logAktivitas.admin',
        'lihat.logAktivitas.user',
        'lihat.message.pengguna',
        'lihat.paket',
        'lihat.pengaturan',
        'lihat.pengguna',
        'lihat.pengikut',
        'lihat.pertanyaan',
        'lihat.pertanyaan.paket',
        'lihat.privacy.policy',
        'lihat.rencana',
        'lihat.slider',
        'lihat.sponsor',
        'lihat.tentang',
        'lihat.testimoni',
        'lihat.tur',
        'lihat.ulasan',
        'lihat.voucher',
        'lihat.welcome',
        'manifest.infoPemesanan',
        'refund.infoPemesanan',
        'sampah.anggota',
        'sampah.blogKategori',
        'sampah.blogPost',
        'sampah.destinasi',
        'sampah.fasilitas',
        'sampah.fasilitas.paket',
        'sampah.fitur',
        'sampah.galeryFoto.destinasi',
        'sampah.galeryFoto.paket',
        'sampah.galeryVideo.destinasi',
        'sampah.galeryVideo.paket',
        'sampah.gsleryFoto.destinasi',
        'sampah.gsleryFoto.paket',
        'sampah.infoPemesanan',
        'sampah.paket',
        'sampah.pengguna',
        'sampah.pengikut',
        'sampah.pertanyaan',
        'sampah.pertanyaan.paket',
        'sampah.rencana',
        'sampah.slider',
        'sampah.sponsor',
        'sampah.testimoni',
        'sampah.tur',
        'sampah.ulasan',
        'simpanexcel.laporan',
        'simpanpdf.laporan',
        'tambah.anggota',
        'tambah.blogKategori',
        'tambah.blogPost',
        'tambah.destinasi',
        'tambah.fasilitas',
        'tambah.fasilitas.paket',
        'tambah.fitur',
        'tambah.galery.fasilitas',
        'tambah.galeryFoto.destinasi',
        'tambah.galeryFoto.paket',
        'tambah.galeryVideo.destinasi',
        'tambah.galeryVideo.paket',
        'tambah.infoPemesanan',
        'tambah.paket',
        'tambah.pengguna',
        'tambah.pertanyaan',
        'tambah.pertanyaan.paket',
        'tambah.rencana',
        'tambah.slider',
        'tambah.sponsor',
        'tambah.testimoni',
        'tambah.tur',
        'tambah.voucher',
        'ubah.infoPemesanan',
        'whatsapp.infoPemesanan',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }

        $super = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'admin']);
        $super->givePermissionTo(self::PERMISSIONS);

        $email = config('app.seed_admin.email');
        if ($email && !Admin::where('email', $email)->exists()) {
            $password = config('app.seed_admin.password') ?: Str::password(16);
            $admin = new Admin();
            $admin->name = config('app.seed_admin.name') ?: 'Super Admin';
            $admin->email = $email;
            $admin->password = Hash::make($password);
            $admin->token = '';
            $admin->save();
            $admin->assignRole($super);

            if (!config('app.seed_admin.password')) {
                $this->command?->warn('Admin ' . $email . ' dibuat dengan kata sandi acak: ' . $password);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
