<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('app_users', fn (Blueprint $table) => $table->json('report_scopes')->nullable());
        Schema::table('official_reports', fn (Blueprint $table) => $table->string('unit')->nullable());
        Permission::firstOrCreate(['name' => 'official-reports.access', 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('official_reports', fn (Blueprint $table) => $table->dropColumn('unit'));
        Schema::table('app_users', fn (Blueprint $table) => $table->dropColumn('report_scopes'));
        Permission::where('name', 'official-reports.access')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
