<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Http\Requests\StoreLeaveRequest;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    /**
     * Leave request history, scoped by role.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', LeaveRequest::class);

        $request->validate([
            'status' => ['nullable', 'string'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected'], true)
            ? $request->query('status')
            : null;

        $baseQuery = LeaveRequest::query()
            ->when(! $user->isHr(), fn ($query) => $query
                ->where('employee_id', $user->employee?->id ?? 0));

        $counts = (clone $baseQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $leaves = (clone $baseQuery)
            ->with(['employee.department', 'reviewer'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($user->isHr() && $request->filled('q'), fn ($query) => $query->whereHas(
                'employee',
                fn ($employee) => $employee->search($request->string('q')->trim()->toString())
            ))
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('leave-requests.index', [
            'leaves' => $leaves,
            'counts' => $counts,
            'status' => $status,
            'leaveTypes' => LeaveType::options(),
        ]);
    }

    /**
     * Show the leave request form.
     */
    public function create(): View
    {
        $this->authorize('create', LeaveRequest::class);

        return view('leave-requests.create', [
            'leaveTypes' => LeaveType::options(),
            'employees' => Employee::query()
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name', 'employee_number']),
            'employee' => request()->user()->employee,
        ]);
    }

    /**
     * Store a new leave request.
     */
    public function store(StoreLeaveRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['status'] = LeaveStatus::Pending;

        $leave = LeaveRequest::create($validated);

        return redirect()
            ->route('leaves.show', $leave)
            ->with('success', 'Your leave request has been submitted for approval.');
    }

    /**
     * Display a leave request.
     */
    public function show(LeaveRequest $leave): View
    {
        $this->authorize('view', $leave);

        $leave->load(['employee.department', 'reviewer']);

        return view('leave-requests.show', [
            'leave' => $leave,
        ]);
    }

    /**
     * Approve a pending request.
     */
    public function approve(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $this->authorize('review', $leave);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $leave->update([
            'status' => LeaveStatus::Approved,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $validated['review_note'] ?? null,
        ]);

        return back()->with('success', "Leave request from {$leave->employee->full_name} approved.");
    }

    /**
     * Reject a pending request.
     */
    public function reject(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $this->authorize('review', $leave);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $leave->update([
            'status' => LeaveStatus::Rejected,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $validated['review_note'] ?? null,
        ]);

        return back()->with('success', "Leave request from {$leave->employee->full_name} rejected.");
    }

    /**
     * Withdraw a pending leave request.
     */
    public function destroy(LeaveRequest $leave): RedirectResponse
    {
        $this->authorize('delete', $leave);

        DB::transaction(fn () => $leave->delete());

        return redirect()
            ->route('leaves.index')
            ->with('success', 'Leave request withdrawn.');
    }
}
