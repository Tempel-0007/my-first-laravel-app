<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Monthly attendance and leave report.
     */
    public function index(Request $request): View
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $month = (string) $request->input('month', now()->format('Y-m'));
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $attendanceRows = $this->attendanceRows($start, $end);

        $rows = new LengthAwarePaginator(
            $attendanceRows->forPage(Paginator::resolveCurrentPage(), 12)->values(),
            $attendanceRows->count(),
            12,
            Paginator::resolveCurrentPage(),
            ['path' => route('reports.index'), 'query' => $request->query()],
        );

        $leaves = LeaveRequest::query()
            ->with(['employee', 'reviewer'])
            ->whereBetween('start_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('start_date')
            ->get();

        $leaveByType = $leaves
            ->groupBy(fn (LeaveRequest $leave): string => $leave->leave_type->label())
            ->map(fn (Collection $group): int => $group->count())
            ->sortDesc();

        return view('reports.index', [
            'month' => $month,
            'monthLabel' => $start->format('F Y'),
            'rows' => $rows,
            'summary' => [
                'recorded' => $attendanceRows->sum('days_recorded'),
                'hours' => round($attendanceRows->sum('hours'), 1),
                'leaveDays' => $leaves->where('status', LeaveStatus::Approved)
                    ->sum(fn (LeaveRequest $leave): int => $leave->days_requested),
                'pending' => $leaves->where('status', LeaveStatus::Pending)->count(),
            ],
            'leaveStatusCounts' => [
                'pending' => $leaves->where('status', LeaveStatus::Pending)->count(),
                'approved' => $leaves->where('status', LeaveStatus::Approved)->count(),
                'rejected' => $leaves->where('status', LeaveStatus::Rejected)->count(),
            ],
            'leaveByType' => $leaveByType,
            'leaveTypeMax' => max(1, (int) $leaveByType->max()),
        ]);
    }

    /**
     * Export the monthly attendance report.
     */
    public function exportAttendance(Request $request): StreamedResponse
    {
        [$start, $end] = $this->monthRange($request);
        $rows = $this->attendanceRows($start, $end);

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Employee ID', 'Employee', 'Department', 'Days recorded', 'Present', 'Late', 'Half day', 'Absent', 'On leave', 'Hours logged',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['employee']->employee_number,
                    $row['employee']->full_name,
                    $row['employee']->department?->name,
                    $row['days_recorded'],
                    $row['present'],
                    $row['late'],
                    $row['half_day'],
                    $row['absent'],
                    $row['on_leave'],
                    $row['hours'],
                ]);
            }

            fclose($handle);
        }, "attendance-{$start->format('Y-m')}.csv", ['Content-Type' => 'text/csv']);
    }

    /**
     * Export the monthly leave report.
     */
    public function exportLeaves(Request $request): StreamedResponse
    {
        [$start, $end] = $this->monthRange($request);

        $leaves = LeaveRequest::query()
            ->with('employee')
            ->whereBetween('start_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('start_date')
            ->get();

        return response()->streamDownload(function () use ($leaves): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Employee ID', 'Employee', 'Leave type', 'Start date', 'End date', 'Days', 'Status', 'Reason']);

            foreach ($leaves as $leave) {
                fputcsv($handle, [
                    $leave->employee->employee_number,
                    $leave->employee->full_name,
                    $leave->leave_type->label(),
                    $leave->start_date->toDateString(),
                    $leave->end_date->toDateString(),
                    $leave->days_requested,
                    $leave->status->label(),
                    $leave->reason,
                ]);
            }

            fclose($handle);
        }, "leave-{$start->format('Y-m')}.csv", ['Content-Type' => 'text/csv']);
    }

    /**
     * Aggregate attendance for every employee with records in the month.
     *
     * @return Collection<int, array{employee: Employee, days_recorded: int, present: int, late: int, half_day: int, absent: int, on_leave: int, hours: float}>
     */
    private function attendanceRows(Carbon $start, Carbon $end): Collection
    {
        return AttendanceRecord::query()
            ->with('employee.department')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->groupBy('employee_id')
            ->map(function (Collection $records): array {
                $employee = $records->first()->employee;

                return [
                    'employee' => $employee,
                    'days_recorded' => $records->count(),
                    'present' => $records->where('status', AttendanceStatus::Present)->count(),
                    'late' => $records->where('status', AttendanceStatus::Late)->count(),
                    'half_day' => $records->where('status', AttendanceStatus::HalfDay)->count(),
                    'absent' => $records->where('status', AttendanceStatus::Absent)->count(),
                    'on_leave' => $records->where('status', AttendanceStatus::OnLeave)->count(),
                    'hours' => round((float) $records->sum(fn (AttendanceRecord $record): float => $record->worked_hours ?? 0), 1),
                ];
            })
            ->sortBy(fn (array $row): string => strtolower($row['employee']->full_name))
            ->values();
    }

    /**
     * Resolve the requested month range.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function monthRange(Request $request): array
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $start = Carbon::createFromFormat('Y-m', (string) $request->input('month', now()->format('Y-m')))->startOfMonth();

        return [$start, $start->copy()->endOfMonth()];
    }
}
