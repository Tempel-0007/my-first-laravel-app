<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    /**
     * Display the department list.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Department::class);

        $departments = Department::query()
            ->withCount(['employees', 'activeEmployees'])
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = trim((string) $request->input('q'));

                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
            })
            ->orderBy('name')
            ->get();

        return view('departments.index', [
            'departments' => $departments,
            'totalHeadcount' => $departments->sum('employees_count'),
        ]);
    }

    /**
     * Show the form for creating a department.
     */
    public function create(): View
    {
        $this->authorize('create', Department::class);

        return view('departments.create');
    }

    /**
     * Store a new department.
     */
    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $department = Department::create($request->validated());

        return redirect()
            ->route('departments.show', $department)
            ->with('success', "{$department->name} has been created.");
    }

    /**
     * Display a department and its employees.
     */
    public function show(Request $request, Department $department): View
    {
        $this->authorize('view', $department);

        $employees = $department->employees()
            ->with('department')
            ->search($request->string('q')->trim()->toString())
            ->orderBy('first_name')
            ->paginate(10)
            ->withQueryString();

        return view('departments.show', [
            'department' => $department->loadCount(['employees', 'activeEmployees']),
            'employees' => $employees,
        ]);
    }

    /**
     * Show the form for editing a department.
     */
    public function edit(Department $department): View
    {
        $this->authorize('update', $department);

        return view('departments.edit', ['department' => $department]);
    }

    /**
     * Update a department.
     */
    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->validated());

        return redirect()
            ->route('departments.show', $department)
            ->with('success', 'Department updated successfully.');
    }

    /**
     * Delete a department that has no employees.
     */
    public function destroy(Department $department): RedirectResponse
    {
        $this->authorize('delete', $department);

        if ($department->employees()->exists()) {
            return back()->with(
                'error',
                "{$department->name} still has employees assigned. Move them to another department before deleting."
            );
        }

        $name = $department->name;
        $department->delete();

        return redirect()
            ->route('departments.index')
            ->with('success', "{$name} has been deleted.");
    }
}
