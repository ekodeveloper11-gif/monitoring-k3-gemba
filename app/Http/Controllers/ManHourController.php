<?php

namespace App\Http\Controllers;

use App\Http\Requests\MonthlyManHourRequest;
use App\Models\Department;
use App\Models\MonthlyManHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManHourController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->canManageManHours(), 403, 'Hanya Admin / MR atau Departemen HR yang dapat mengakses halaman Input Man-Hours.');

        $departments = Department::active()->orderBy('code')->get();
        $months = CalendarController::indonesianMonths();
        $years = range(now()->year - 3, now()->year + 2);
        $selectedYear = $request->filled('year') ? $request->integer('year') : now()->year;

        $query = MonthlyManHour::query()
            ->with(['department', 'creator'])
            ->where('year', $selectedYear);

        if ($request->filled('department_id')) {
            if ($request->string('department_id')->toString() === 'company') {
                $query->whereNull('department_id');
            } else {
                $query->where('department_id', $request->integer('department_id'));
            }
        }

        $totalHoursYear = (float) (clone $query)->sum('total_man_hours');
        $avgEmployeesYear = (int) round((float) (clone $query)->avg('total_employees'));

        $records = $query
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderByRaw('CASE WHEN department_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('department_id')
            ->paginate(15)
            ->withQueryString();

        $editingRecord = null;
        if ($request->filled('edit')) {
            $editingRecord = MonthlyManHour::find($request->integer('edit'));
        }

        return view('man_hours.index', [
            'records' => $records,
            'departments' => $departments,
            'months' => $months,
            'years' => $years,
            'selectedYear' => $selectedYear,
            'totalHoursYear' => $totalHoursYear,
            'avgEmployeesYear' => $avgEmployeesYear,
            'editingRecord' => $editingRecord,
        ]);
    }

    public function store(MonthlyManHourRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['department_id'] = $request->filled('department_id') ? (int) $data['department_id'] : null;
        $data['created_by'] = $request->user()->id;

        $record = MonthlyManHour::create($data);

        return redirect()
            ->route('man-hours.index', ['year' => $record->year])
            ->with('success', "Data Man-Hours {$record->month_name} {$record->year} ({$record->scope_label}) berhasil ditambahkan.");
    }

    public function update(MonthlyManHourRequest $request, MonthlyManHour $manHour): RedirectResponse
    {
        $data = $request->validated();
        $data['department_id'] = $request->filled('department_id') ? (int) $data['department_id'] : null;

        $manHour->update($data);

        return redirect()
            ->route('man-hours.index', ['year' => $manHour->year])
            ->with('success', "Data Man-Hours {$manHour->month_name} {$manHour->year} berhasil diperbarui.");
    }

    public function destroy(Request $request, MonthlyManHour $manHour): RedirectResponse
    {
        abort_unless($request->user()?->canManageManHours(), 403, 'Anda tidak memiliki hak menghapus data Man-Hours.');

        $year = $manHour->year;
        $label = "{$manHour->month_name} {$manHour->year} ({$manHour->scope_label})";
        $manHour->delete();

        return redirect()
            ->route('man-hours.index', ['year' => $year])
            ->with('success', "Data Man-Hours {$label} berhasil dihapus.");
    }
}
