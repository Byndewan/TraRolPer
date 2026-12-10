<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Permission untuk fitur baru, plus dua permission yang dipakai route
     * tetapi belum pernah dibuat / belum dimiliki super_admin.
     */
    private array $permissions = [
        'lihat.voucher', 'tambah.voucher', 'edit.voucher', 'hapus.voucher',
        'approve.ulasan', 'balas.ulasan',
        'refund.infoPemesanan',
        'sampah.paket', 'approve.infoPemesanan',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }

        $superAdmin = Role::where('name', 'super_admin')->where('guard_name', 'admin')->first();
        $superAdmin?->givePermissionTo($this->permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // sampah.paket & approve.infoPemesanan sudah dipakai sebelumnya, jadi tidak dihapus
        Permission::whereIn('name', array_slice($this->permissions, 0, 7))
            ->where('guard_name', 'admin')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
