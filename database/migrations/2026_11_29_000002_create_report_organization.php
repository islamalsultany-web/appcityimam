<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('report_divisions', function (Blueprint $table) {
            $table->id(); $table->string('name')->unique(); $table->timestamps();
        });
        Schema::create('report_units', function (Blueprint $table) {
            $table->id(); $table->foreignId('report_division_id')->constrained()->restrictOnDelete();
            $table->string('name'); $table->timestamps();
            $table->unique(['report_division_id', 'name']);
        });
        foreach (['app_users', 'official_reports'] as $source) {
            DB::table($source)->whereNotNull('division')->orderBy('id')->each(function ($row) {
                if (trim($row->division) === '') return;
                DB::table('report_divisions')->insertOrIgnore(['name' => $row->division, 'created_at' => now(), 'updated_at' => now()]);
                $divisionId = DB::table('report_divisions')->where('name', $row->division)->value('id');
                if (filled($row->unit)) DB::table('report_units')->insertOrIgnore([
                    'report_division_id' => $divisionId, 'name' => $row->unit, 'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        }
        foreach (['divisions', 'units'] as $kind) {
            foreach (['view', 'create', 'update', 'delete'] as $action) {
                Permission::firstOrCreate(['name' => "report-organization.$kind.$action", 'guard_name' => 'web']);
            }
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
    public function down(): void
    {
        Schema::dropIfExists('report_units'); Schema::dropIfExists('report_divisions');
        Permission::where('name', 'like', 'report-organization.%')->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
