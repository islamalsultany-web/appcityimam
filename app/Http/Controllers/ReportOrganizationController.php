<?php
namespace App\Http\Controllers;

use App\Models\{AppUser, OfficialReport, ReportDivision, ReportUnit};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class ReportOrganizationController extends Controller
{
    public function divisions()
    {
        return view('report-organization.divisions', ['divisions' => ReportDivision::withCount('units')->orderBy('name')->get()]);
    }
    public function units()
    {
        return view('report-organization.units', ['units' => ReportUnit::with('division')->orderBy('name')->get(), 'divisions' => ReportDivision::orderBy('name')->get()]);
    }
    public function storeDivision(Request $request)
    {
        if (is_string($request->input('name'))) $request->merge(['name' => trim($request->input('name'))]);
        ReportDivision::create($request->validate(['name' => ['required', 'string', 'max:80', 'unique:report_divisions,name']]));
        return back()->with('success', 'تمت إضافة الشعبة.');
    }
    public function storeUnit(Request $request)
    {
        if (is_string($request->input('name'))) $request->merge(['name' => trim($request->input('name'))]);
        ReportUnit::create($request->validate([
            'report_division_id' => ['required', 'integer', 'exists:report_divisions,id'],
            'name' => ['required', 'string', 'max:80', Rule::unique('report_units')->where('report_division_id', $request->input('report_division_id'))],
        ]));
        return back()->with('success', 'تمت إضافة الوحدة.');
    }
    private function ensureUnused(ReportDivision $division, ?ReportUnit $unit = null): void
    {
        foreach ([AppUser::class, OfficialReport::class] as $model) {
            if ($model::where('division', $division->name)->when($unit, fn ($query) => $query->where('unit', $unit->name))->exists()) {
                throw ValidationException::withMessages(['name' => 'لا يمكن تعديل أو حذف جهة مرتبطة بمنتسبين أو تقارير.']);
            }
        }
        foreach (AppUser::whereNotNull('report_scopes')->cursor() as $user) {
            $scopes = $user->report_scopes;
            $used = !$unit && in_array($division->name, $scopes['divisions'] ?? [], true);
            foreach ($scopes['units'] ?? [] as $value) {
                $pair = json_decode($value, true);
                $used = $used || (is_array($pair) && ($pair[0] ?? null) === $division->name && (!$unit || ($pair[1] ?? null) === $unit->name));
            }
            if ($used) throw ValidationException::withMessages(['name' => 'هذه الجهة مستخدمة في صلاحيات التقارير. أزل ارتباطها من الصلاحيات أولاً.']);
        }
    }
    public function updateDivision(Request $request, ReportDivision $division)
    {
        if (is_string($request->input('name'))) $request->merge(['name' => trim($request->input('name'))]);
        $data = $request->validate(['name' => ['required', 'string', 'max:80', Rule::unique('report_divisions')->ignore($division->id)]]);
        if ($data['name'] !== $division->name) {
            $this->ensureUnused($division);
            $division->update($data);
        }
        return back()->with('success', 'تم تحديث الشعبة.');
    }
    public function updateUnit(Request $request, ReportUnit $unit)
    {
        if (is_string($request->input('name'))) $request->merge(['name' => trim($request->input('name'))]);
        $data = $request->validate(['name' => ['required', 'string', 'max:80', Rule::unique('report_units')->where('report_division_id', $unit->report_division_id)->ignore($unit->id)]]);
        if ($data['name'] !== $unit->name) {
            $this->ensureUnused($unit->division, $unit);
            $unit->update($data);
        }
        return back()->with('success', 'تم تحديث الوحدة.');
    }
    public function destroyDivision(ReportDivision $division)
    {
        DB::transaction(function () use ($division) {
            $this->ensureUnused($division);
            if ($division->units()->exists()) throw ValidationException::withMessages(['name' => 'احذف الوحدات التابعة للشعبة أولاً.']);
            $division->delete();
        });
        return back()->with('success', 'تم حذف الشعبة.');
    }
    public function destroyUnit(ReportUnit $unit)
    {
        $this->ensureUnused($unit->division, $unit);
        $unit->delete();
        return back()->with('success', 'تم حذف الوحدة.');
    }
}
