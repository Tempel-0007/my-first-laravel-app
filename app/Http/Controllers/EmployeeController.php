<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentStatus;
use App\Enums\LeaveStatus;
use App\Enums\Role;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    /**
     * Columns the directory can be sorted by.
     *
     * @var array<int, string>
     */
    private const SORTABLE = [
        'employee_number',
        'first_name',
        'email',
        'job_title',
        'employment_status',
        'joining_date',
        'department',
    ];

    /**
     * Display the employee directory.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Employee::class);

        $request->validate([
            'department' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
            'sort' => ['nullable', 'string'],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);

        $employees = $this->filteredQuery($request)
            ->paginate(10)
            ->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'departments' => Department::orderBy('name')->get(),
            'statuses' => EmploymentStatus::options(),
            'sort' => $this->sortColumn($request),
            'direction' => $this->sortDirection($request),
        ]);
    }

    /**
     * Show the form for creating an employee.
     */
    public function create(): View
    {
        $this->authorize('create', Employee::class);

        return view('employees.create', [
            'departments' => Department::orderBy('name')->get(),
            'statuses' => EmploymentStatus::options(),
            'nextEmployeeNumber' => Employee::nextEmployeeNumber(),
        ]);
    }

    /**
     * Store a newly created employee.
     */
    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $employee = DB::transaction(function () use ($request): Employee {
            $data = $request->safe()->except(['profile_photo', 'create_account', 'password']);
            $data['employee_number'] = Employee::nextEmployeeNumber();

            if ($request->hasFile('profile_photo')) {
                $data['profile_photo'] = $request->file('profile_photo')->store('employees', 'public');
            }

            $employee = Employee::create($data);

            if ($request->boolean('create_account')) {
                $user = User::create([
                    'name' => $employee->full_name,
                    'email' => $employee->email,
                    'password' => $request->string('password')->toString(),
                    'role' => Role::Employee,
                ]);

                $employee->update(['user_id' => $user->id]);
            }

            return $employee;
        });

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', "{$employee->full_name} has been added to the directory.");
    }

    /**
     * Display an employee profile.
     */
    public function show(Employee $employee): View
    {
        $this->authorize('view', $employee);

        $employee->load(['department', 'user']);

        $monthRecords = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereDate('date', '>=', today()->startOfMonth())
            ->get();

        $tenureMonths = (int) $employee->joining_date->diffInMonths(today());

        return view('employees.show', [
            'employee' => $employee,
            'recentAttendance' => $employee->attendanceRecords()->latest('date')->take(6)->get(),
            'recentLeaves' => $employee->leaveRequests()->latest('start_date')->take(6)->get(),
            'attendanceThisMonth' => $monthRecords->count(),
            'presentThisMonth' => $monthRecords->whereIn('status', ['present', 'late'])->count(),
            'pendingLeaves' => $employee->leaveRequests()->where('status', LeaveStatus::Pending)->count(),
            'approvedLeaveDays' => $employee->leaveRequests()
                ->where('status', LeaveStatus::Approved)
                ->get()
                ->sum(fn ($leave): int => $leave->days_requested),
            'tenure' => $this->formatTenure($tenureMonths),
        ]);
    }

    /**
     * Show the form for editing an employee.
     */
    public function edit(Employee $employee): View
    {
        $this->authorize('update', $employee);

        return view('employees.edit', [
            'employee' => $employee,
            'departments' => Department::orderBy('name')->get(),
            'statuses' => EmploymentStatus::options(),
        ]);
    }

    /**
     * Update an employee.
     */
    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $data = $request->safe()->except('profile_photo');

        if ($request->hasFile('profile_photo')) {
            if ($employee->profile_photo) {
                Storage::disk('public')->delete($employee->profile_photo);
            }

            $data['profile_photo'] = $request->file('profile_photo')->store('employees', 'public');
        }

        $employee->update($data);

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', 'Employee details updated successfully.');
    }

    /**
     * Remove an employee from the directory.
     */
    public function destroy(Employee $employee): RedirectResponse
    {
        $this->authorize('delete', $employee);

        $name = $employee->full_name;

        if ($employee->profile_photo) {
            Storage::disk('public')->delete($employee->profile_photo);
        }

        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('success', "{$name} has been removed from the directory.");
    }

    /**
     * Export the filtered directory to CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Employee::class);

        $employees = $this->filteredQuery($request)
            ->orderBy('employee_number')
            ->get();

        return response()->streamDownload(function () use ($employees): void {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Employee ID',
                'First name',
                'Last name',
                'Email',
                'Phone',
                'Department',
                'Job title',
                'Employment status',
                'Joining date',
                'Date of birth',
            ]);

            foreach ($employees as $employee) {
                fputcsv($handle, [
                    $employee->employee_number,
                    $employee->first_name,
                    $employee->last_name,
                    $employee->email,
                    $employee->phone,
                    $employee->department?->name,
                    $employee->job_title,
                    $employee->employment_status->label(),
                    $employee->joining_date->toDateString(),
                    $employee->date_of_birth?->toDateString(),
                ]);
            }

            fclose($handle);
        }, 'employees-'.today()->toDateString().'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Build the filtered directory query shared by the index and export.
     */
    private function filteredQuery(Request $request): Builder
    {
        $query = Employee::query()
            ->with('department')
            ->search($request->string('q')->trim()->toString())
            ->when($request->filled('department'), fn (Builder $query) => $query
                ->where('department_id', $request->integer('department')))
            ->when($request->filled('status'), fn (Builder $query) => $query
                ->where('employment_status', (string) $request->input('status')));

        $sort = $this->sortColumn($request);
        $direction = $this->sortDirection($request);

        if ($sort === 'department') {
            return $query->orderBy(
                Department::query()->select('name')->whereColumn('departments.id', 'employees.department_id'),
                $direction
            );
        }

        $query->orderBy($sort, $direction);

        if ($sort === 'first_name') {
            $query->orderBy('last_name', $direction);
        }

        return $query;
    }

    private function sortColumn(Request $request): string
    {
        $sort = (string) $request->query('sort', 'employee_number');

        return in_array($sort, self::SORTABLE, true) ? $sort : 'employee_number';
    }

    private function sortDirection(Request $request): string
    {
        return $request->query('direction') === 'desc' ? 'desc' : 'asc';
    }

    /**
     * Format a month count as a human friendly tenure string.
     */
    private function formatTenure(int $months): string
    {
        $years = intdiv($months, 12);
        $remainingMonths = $months % 12;

        $parts = array_filter([
            $years > 0 ? $years.' '.str('year')->plural($years) : null,
            $remainingMonths > 0 ? $remainingMonths.' '.str('month')->plural($remainingMonths) : null,
        ]);

        return $parts === [] ? 'Less than a month' : implode(' ', $parts);
    }
}
