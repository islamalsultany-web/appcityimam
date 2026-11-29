<?php

namespace App\Support;

use App\Models\AppUser;
use App\Models\OfficialReport;
use Illuminate\Database\Eloquent\Builder;

class ReportAccess
{
    public static function options(): array
    {
        $divisions = \App\Models\ReportDivision::query()->pluck('name')->merge(AppUser::query()->pluck('division'))->merge(OfficialReport::query()->pluck('division'))
            ->filter()->unique()->sort()->values()->all();
        $units = AppUser::query()->whereNotNull('unit')->get(['division', 'unit'])
            ->concat(OfficialReport::query()->whereNotNull('unit')->get(['division', 'unit']))
            ->concat(\App\Models\ReportUnit::with('division')->get()->map(fn ($unit) => (object) ['division' => $unit->division->name, 'unit' => $unit->name]))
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
