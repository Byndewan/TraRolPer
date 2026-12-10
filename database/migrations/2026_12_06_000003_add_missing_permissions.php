<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Permission yang sudah dipakai route/menu tetapi belum pernah dibuat, sehingga
     * halaman terkait selalu 403 (fasilitas, kirim email pengikut, approve komentar, sampah galeri).
     */
    private array $permissions = [
        'approve.commentBlog', 'edit.fasilitas', 'hapus.fasilitas', 'tambah.fasilitas', 'sampah.fasilitas',
        'lihat.kirimEmail', 'sampah.gsleryFoto.destinasi', 'sampah.gsleryFoto.paket',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }

        Role::where('name', 'super_admin')->where('guard_name', 'admin')->first()?->givePermissionTo($this->permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Tidak dihapus: permission ini dipakai aplikasi.
    }
};
