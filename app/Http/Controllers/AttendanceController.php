<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentStatus;
use App\Http\Requests\StoreAttendanceRequest;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * Daily attendance overview for managers, monthly history for employees.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AttendanceRecord::class);

        $user = $request->user();

        if ($user->isHr()) {
            return $this->dailyOverview($request);
        }

        return $this->personalHistory($request);
    }

    /**
     * Show the form for recording attendance.
     */
    public function create(): View
    {
        $this->authorize('create', AttendanceRecord::class);

        return view('attendance.create', [
            'employees' => $this->employeeOptions(),
            'statuses' => AttendanceStatus::options(),
        ]);
    }

    /**
     * Store an attendance record.
     */
    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $record = AttendanceRecord::create($request->validated());

        return redirect()
            ->route('attendance.index', ['date' => $record->date->toDateString()])
            ->with('success', "Attendance recorded for {$record->employee->full_name}.");
    }

    /**
     * Show the form for editing an attendance record.
     */
    public function edit(AttendanceRecord $attendanceRecord): View
    {
        $this->authorize('update', $attendanceRecord);

        return view('attendance.edit', [
            'record' => $attendanceRecord,
            'employees' => $this->employeeOptions(),
            'statuses' => AttendanceStatus::options(),
        ]);
    }

    /**
     * Update an attendance record.
     */
    public function update(StoreAttendanceRequest $request, AttendanceRecord $attendanceRecord): RedirectResponse
    {
        $attendanceRecord->update($request->validated());

        return redirect()
            ->route('attendance.index', ['date' => $attendanceRecord->date->toDateString()])
            ->with('success', 'Attendance record updated.');
    }

    /**
     * Delete an attendance record.
     */
    public function destroy(AttendanceRecord $attendanceRecord): RedirectResponse
    {
        $this->authorize('delete', $attendanceRecord);

        $date = $attendanceRecord->date->toDateString();
        $attendanceRecord->delete();

        return redirect()
            ->route('attendance.index', ['date' => $date])
            ->with('success', 'Attendance record deleted.');
    }

    /**
     * Manager view: everyone's records for a single day.
     */
    private function dailyOverview(Request $request): View
    {
        $request->validate([
            'date' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $date = $request->filled('date')
            ? Carbon::parse((string) $request->input('date'))->startOfDay()
            : today();

        $records = AttendanceRecord::query()
            ->with('employee.department')
            ->whereDate('date', $date->toDateString())
            ->when($request->filled('q'), fn ($query) => $query->whereHas(
                'employee',
                fn ($employee) => $employee->search($request->string('q')->trim()->toString())
            ))
            ->orderBy(Employee::query()->select('first_name')->whereColumn('employees.id', 'attendance_records.employee_id'))
            ->paginate(15)
            ->withQueryString();

        $counts = AttendanceRecord::query()
            ->whereDate('date', $date->toDateString())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $activeEmployees = Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->count();

        $recorded = $counts->sum();

        return view('attendance.index-admin', [
            'records' => $records,
            'date' => $date,
            'counts' => $counts,
            'notRecorded' => max(0, $activeEmployees - $recorded),
        ]);
    }

    /**
     * Employee view: personal attendance history for a month.
     */
    private function personalHistory(Request $request): View
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $employee = $request->user()->employee;

        if (! $employee) {
            return view('attendance.index-employee', [
                'employee' => null,
                'records' => null,
                'month' => now()->format('Y-m'),
            ]);
        }

        $month = $request->input('month', now()->format('Y-m'));
        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $records = $employee->attendanceRecords()
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderByDesc('date')
            ->paginate(15)
            ->withQueryString();

        $monthRecords = $employee->attendanceRecords()
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        return view('attendance.index-employee', [
            'employee' => $employee->load('department'),
            'records' => $records,
            'month' => $month,
            'summary' => [
                'present' => $monthRecords->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late])->count(),
                'late' => $monthRecords->where('status', AttendanceStatus::Late)->count(),
                'absent' => $monthRecords->where('status', AttendanceStatus::Absent)->count(),
                'hours' => round((float) $monthRecords->sum(fn (AttendanceRecord $record): float => $record->worked_hours ?? 0), 1),
            ],
        ]);
    }

    /**
     * Employee select options ordered by name.
     */
    private function employeeOptions()
    {
        return Employee::query()
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'employee_number']);
    }
}
