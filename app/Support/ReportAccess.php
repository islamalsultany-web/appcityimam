<?php

namespace App\Support;

use App\Models\AppUser;
use App\Models\OfficialReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class ReportAccess
{
    public static function options(): array
    {
        // Keep existing user screens available while organization migrations are pending.
        $hasDivisions = Schema::hasTable('report_divisions');
        $hasUnits = $hasDivisions && Schema::hasTable('report_units');
        $hasReports = Schema::hasTable('official_reports');
        $divisions = AppUser::query()->pluck('division');
        if ($hasDivisions) {
            $divisions = $divisions->merge(\App\Models\ReportDivision::query()->pluck('name'));
        }
        if ($hasReports) {
            $divisions = $divisions->merge(OfficialReport::query()->pluck('division'));
        }
        $divisions = $divisions->filter()->unique()->sort()->values()->all();
        $units = AppUser::query()->whereNotNull('unit')->get(['division', 'unit']);
        if ($hasReports && Schema::hasColumn('official_reports', 'unit')) {
            $units = $units->concat(OfficialReport::query()->whereNotNull('unit')->get(['division', 'unit']));
        }
        if ($hasUnits) {
            $units = $units->concat(\App\Models\ReportUnit::with('division')->get()
                ->filter(fn ($unit) => $unit->division !== null)
                ->map(fn ($unit) => (object) ['division' => $unit->division->name, 'unit' => $unit->name]));
        }
        $units = $units
            ->filter(fn ($row) => filled($row->division) && filled($row->unit))
            ->mapWithKeys(fn ($row) => [json_encode([$row->division, $row->unit], JSON_UNESCAPED_UNICODE) => $row->division.' / '.$row->unit])
            ->sort()->all();
        return compact('divisions', 'units');
    }

    public static function visible(Builder $query, AppUser $user): Builder
    {
        if (AdminRoleGuard::isAdmin($user)) {
            return $query;
        }
        return $query->where(function (Builder $query) use ($user) {
            $query->where('user_id', $user->id);
            $scopes = $user->report_scopes ?? [];
            $query->orWhereIn('division', $scopes['divisions'] ?? []);
            foreach ($scopes['units'] ?? [] as $unit) {
                $pair = json_decode($unit, true);
                if (is_array($pair) && count($pair) === 2) {
                    $query->orWhere(fn (Builder $query) => $query->where('division', $pair[0])->where('unit', $pair[1]));
                }
            }
        });
    }
}
