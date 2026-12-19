<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartmentRequest;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Department::query()
            ->withCount(['users', 'safetyRecords']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        $departments = $query->orderBy('code')->paginate(15)->withQueryString();

        return view('departments.index', compact('departments'));
    }

    public function create(): View
    {
        return view('departments.create');
    }

    public function store(DepartmentRequest $request): RedirectResponse
    {
        Department::create([
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'is_active' => $request->boolean('is_active', true),
            'show_in_calendar' => $request->boolean('show_in_calendar', false),
            'show_in_gemba' => $request->boolean('show_in_gemba', true),
        ]);

        return redirect()
            ->route('departments.index')
            ->with('success', 'Departemen baru berhasil ditambahkan.');
    }

    public function edit(Department $department): View
    {
        return view('departments.edit', compact('department'));
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update([
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'is_active' => $request->boolean('is_active', false),
            'show_in_calendar' => $request->boolean('show_in_calendar', false),
            'show_in_gemba' => $request->boolean('show_in_gemba', false),
        ]);

        return redirect()
            ->route('departments.index')
            ->with('success', "Departemen {$department->code} berhasil diperbarui.");
    }

    public function toggleStatus(Department $department): RedirectResponse
    {
        $department->update(['is_active' => ! $department->is_active]);

        $label = $department->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Departemen {$department->code} berhasil {$label}.");
    }

    public function destroy(Department $department): RedirectResponse
    {
        $hasRelations = $department->safetyRecords()->exists()
            || $department->users()->exists()
            || \App\Models\AccidentReport::where('department_id', $department->id)->exists()
            || \App\Models\MonthlyManHour::where('department_id', $department->id)->exists();

        if ($hasRelations) {
            return back()->with('error', "Departemen {$department->code} masih memiliki data user, catatan K3, laporan kecelakaan, atau man-hours. Nonaktifkan saja daripada menghapus.");
        }

        $code = $department->code;
        $department->delete();

        return redirect()
            ->route('departments.index')
            ->with('success', "Departemen {$code} berhasil dihapus.");
    }
}
