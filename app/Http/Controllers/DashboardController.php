<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentStatus;
use App\Enums\LeaveStatus;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the dashboard for the signed-in user's role.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->isHr()) {
            return $this->adminDashboard();
        }

        return $this->employeeDashboard($request);
    }

    /**
     * Organisation-wide dashboard for HR and super admins.
     */
    private function adminDashboard(): View
    {
        $monthStart = today()->startOfMonth();

        $totalEmployees = Employee::query()->count();
        $activeEmployees = Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->count();
        $departmentCount = Department::query()->count();

        $onLeaveToday = Employee::query()
            ->whereHas('leaveRequests', function ($query): void {
                $query->where('status', LeaveStatus::Approved)
                    ->whereDate('start_date', '<=', today())
                    ->whereDate('end_date', '>=', today());
            })
            ->count();

        $previousTotal = Employee::query()
            ->whereDate('joining_date', '<', $monthStart)
            ->count();
        $previousActive = Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->whereDate('joining_date', '<', $monthStart)
            ->count();

        $stats = [
            [
                'label' => 'Total employees',
                'value' => $totalEmployees,
                'icon' => 'users',
                'change' => $totalEmployees - $previousTotal,
                'caption' => ($totalEmployees - $previousTotal) === 0
                    ? 'No change this month'
                    : (($totalEmployees - $previousTotal) > 0 ? '+' : '').($totalEmployees - $previousTotal).' vs last month',
            ],
            [
                'label' => 'Active employees',
                'value' => $activeEmployees,
                'icon' => 'user-check',
                'change' => $activeEmployees - $previousActive,
                'caption' => $totalEmployees > 0
                    ? round($activeEmployees / $totalEmployees * 100).'% of the workforce'
                    : 'No employees yet',
            ],
            [
                'label' => 'Departments',
                'value' => $departmentCount,
                'icon' => 'building-2',
                'change' => null,
                'caption' => Department::query()->whereDate('created_at', '>=', $monthStart)->count().' added this month',
            ],
            [
                'label' => 'On leave today',
                'value' => $onLeaveToday,
                'icon' => 'calendar-off',
                'change' => null,
                'caption' => LeaveRequest::query()->where('status', LeaveStatus::Pending)->count().' requests awaiting review',
            ],
        ];

        $growth = collect(range(5, 0))->map(function (int $offset): array {
            $month = today()->startOfMonth()->subMonths($offset);

            return [
                'label' => $month->format('M'),
                'full_label' => $month->format('F Y'),
                'value' => Employee::query()
                    ->whereDate('joining_date', '<=', $month->copy()->endOfMonth())
                    ->count(),
            ];
        })->values();

        $departments = Department::query()
            ->withCount('employees')
            ->orderByDesc('employees_count')
            ->orderBy('name')
            ->get();

        $distributionMax = max(1, (int) $departments->max('employees_count'));

        $recentEmployees = Employee::query()
            ->with('department')
            ->latest()
            ->take(5)
            ->get();

        $recentActivity = LeaveRequest::query()
            ->with(['employee', 'reviewer'])
            ->latest('updated_at')
            ->take(6)
            ->get();

        $birthdays = $this->upcomingBirthdays();

        return view('dashboard.admin', compact(
            'stats',
            'growth',
            'departments',
            'distributionMax',
            'recentEmployees',
            'recentActivity',
            'birthdays',
        ));
    }

    /**
     * Personal dashboard for employees.
     */
    private function employeeDashboard(Request $request): View
    {
        $employee = $request->user()->employee()
            ->with('department')
            ->first();

        if (! $employee) {
            return view('dashboard.employee', ['employee' => null]);
        }

        $monthStart = today()->startOfMonth();

        $monthRecords = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereDate('date', '>=', $monthStart)
            ->get();

        $stats = [
            [
                'label' => 'Days present',
                'value' => $monthRecords->whereIn('status', ['present', 'late'])->count(),
                'caption' => 'This month',
                'icon' => 'calendar-check',
            ],
            [
                'label' => 'Late arrivals',
                'value' => $monthRecords->where('status', 'late')->count(),
                'caption' => 'This month',
                'icon' => 'clock',
            ],
            [
                'label' => 'Hours logged',
                'value' => round((float) $monthRecords->sum(fn (AttendanceRecord $record): float => $record->worked_hours ?? 0), 1),
                'caption' => 'This month',
                'icon' => 'timer',
            ],
            [
                'label' => 'Pending leave',
                'value' => $employee->leaveRequests()->where('status', LeaveStatus::Pending)->count(),
                'caption' => 'Awaiting approval',
                'icon' => 'calendar-days',
            ],
        ];

        $todayRecord = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereDate('date', today())
            ->first();

        $recentAttendance = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->latest('date')
            ->take(5)
            ->get();

        $recentLeaves = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->latest('start_date')
            ->take(5)
            ->get();

        $approvedDaysThisYear = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', LeaveStatus::Approved)
            ->whereYear('start_date', today()->year)
            ->get()
            ->sum(fn (LeaveRequest $leave): int => $leave->days_requested);

        return view('dashboard.employee', compact(
            'employee',
            'stats',
            'todayRecord',
            'recentAttendance',
            'recentLeaves',
            'approvedDaysThisYear',
        ));
    }

    /**
     * The next five birthdays within the coming 30 days.
     *
     * @return Collection<int, array{employee: Employee, date: Carbon, days: int}>
     */
    private function upcomingBirthdays(): Collection
    {
        return Employee::query()
            ->with('department')
            ->whereNotNull('date_of_birth')
            ->where('employment_status', EmploymentStatus::Active)
            ->get()
            ->map(function (Employee $employee): array {
                $next = $employee->date_of_birth->copy()->year(today()->year);

                if ($next->lt(today())) {
                    $next->addYear();
                }

                return [
                    'employee' => $employee,
                    'date' => $next,
                    'days' => (int) today()->diffInDays($next),
                ];
            })
            ->filter(fn (array $birthday): bool => $birthday['days'] <= 30)
            ->sortBy('days')
            ->take(5)
            ->values();
    }
}
