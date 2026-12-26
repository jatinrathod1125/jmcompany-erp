<?php
namespace App\Http\Controllers\Tenant;
use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HrController extends Controller
{
    // 49: staff list with salary, shift today, attendance this month
    public function staff(Tenant $tenant)
    {
        $staff = $tenant->users()->orderBy('role')->get()->map(function ($u) use ($tenant) {
            $u->present_days = $tenant->attendances()->where('user_id', $u->id)
                ->whereMonth('date', now()->month)->where('status', 'present')->count();
            $u->today_shift = $tenant->shiftAssignments()->with('shift')
                ->where('user_id', $u->id)->whereDate('date', today())->first()?->shift;
            return $u;
        });
        return view('tenant.hr.staff', ['tenant' => $tenant, 'staff' => $staff]);
    }

    public function updateSalary(Tenant $tenant, Request $request, User $user)
    {
        abort_unless($user->tenant_id === $tenant->id, 404);
        $user->update($request->validate([
            'monthly_salary' => 'required|numeric|min:0', 'joining_date' => 'nullable|date',
        ]));
        return back()->with('success', "Salary saved for {$user->name}.");
    }

    // 50: mark today's attendance in one screen
    public function attendance(Tenant $tenant, Request $request)
    {
        $date = $request->date ?? today()->toDateString();
        $marked = $tenant->attendances()->whereDate('date', $date)->get()->keyBy('user_id');
        $history = $tenant->attendances()->with('user')->latest('date')->take(40)->get();
        return view('tenant.hr.attendance', [
            'tenant' => $tenant, 'date' => $date, 'marked' => $marked, 'history' => $history,
            'staff' => $tenant->users()->orderBy('role')->get(),
        ]);
    }

    public function storeAttendance(Tenant $tenant, Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date',
            'status' => 'required|array', 'status.*' => 'in:present,absent,half,leave',
            'check_in' => 'nullable|array', 'check_out' => 'nullable|array',
        ]);
        foreach ($data['status'] as $userId => $status) {
            $user = $tenant->users()->find($userId);
            if (! $user) continue;
            $tenant->attendances()->updateOrCreate(
                ['user_id' => $user->id, 'date' => $data['date']],
                ['status' => $status,
                 'check_in' => $data['check_in'][$userId] ?? null,
                 'check_out' => $data['check_out'][$userId] ?? null]
            );
        }
        return back()->with('success', 'Attendance saved for ' . $data['date']);
    }

    // 51: shifts + assign staff for a date
    public function shifts(Tenant $tenant, Request $request)
    {
        $date = $request->date ?? today()->toDateString();
        return view('tenant.hr.shifts', [
            'tenant' => $tenant, 'date' => $date,
            'shifts' => $tenant->shifts()->orderBy('start_time')->get(),
            'staff' => $tenant->users()->orderBy('role')->get(),
            'assignments' => $tenant->shiftAssignments()->with(['shift','user'])
                ->whereDate('date', $date)->get(),
        ]);
    }

    public function storeShift(Tenant $tenant, Request $request)
    {
        $tenant->shifts()->create($request->validate([
            'name' => 'required|string|max:60', 'start_time' => 'required', 'end_time' => 'required',
        ]));
        return back()->with('success', 'Shift created.');
    }

    public function assignShift(Tenant $tenant, Request $request)
    {
        $data = $request->validate([
            'shift_id' => 'required|integer', 'user_id' => 'required|integer', 'date' => 'required|date',
        ]);
        $tenant->shifts()->findOrFail($data['shift_id']);
        $tenant->users()->findOrFail($data['user_id']);
        $tenant->shiftAssignments()->updateOrCreate(
            ['user_id' => $data['user_id'], 'date' => $data['date']],
            ['shift_id' => $data['shift_id']]
        );
        return back()->with('success', 'Shift assigned.');
    }

    // 52: payroll - generate from attendance + salary - advances
    public function payroll(Tenant $tenant, Request $request)
    {
        $month = $request->month ?? now()->format('Y-m');
        return view('tenant.hr.payroll', [
            'tenant' => $tenant, 'month' => $month,
            'payrolls' => $tenant->payrolls()->with('user')->where('month', $month)->get(),
            'staff' => $tenant->users()->orderBy('role')->get(),
        ]);
    }

    public function generatePayroll(Tenant $tenant, Request $request)
    {
        $data = $request->validate([
            'month' => 'required|date_format:Y-m',
            'bonus' => 'nullable|array',
            'bonus.*' => 'nullable|numeric|min:0',
        ]);
        [$year, $mon] = explode('-', $data['month']);
        $totalDays = (int) date('t', mktime(0, 0, 0, $mon, 1, $year));
        $monthEnd = date('Y-m-t', mktime(0, 0, 0, $mon, 1, $year));
        $skippedPaid = 0;

        DB::transaction(function () use ($tenant, $data, $year, $mon, $totalDays, $monthEnd, &$skippedPaid) {
            foreach ($tenant->users as $user) {
                $existing = $tenant->payrolls()
                    ->where('user_id', $user->id)->where('month', $data['month'])
                    ->lockForUpdate()->first();

                // a paid payroll is final: regenerating must not
                // reopen it or deduct its advances a second time
                if ($existing && $existing->status === 'paid') {
                    $skippedPaid++;
                    continue;
                }

                $present = $tenant->attendances()->where('user_id', $user->id)
                    ->whereYear('date', $year)->whereMonth('date', $mon)
                    ->get()->sum(fn ($a) => $a->status === 'present' ? 1 : ($a->status === 'half' ? 0.5 : 0));
                $present = min((float) $present, (float) $totalDays);

                // 0 present days = 0 pay (no demo full-month assumption,
                // and no bonus on top of zero attendance)
                $bonus = $present > 0 ? (float) ($data['bonus'][$user->id] ?? 0) : 0;
                $earned = $present > 0
                    ? round((float) $user->monthly_salary * $present / $totalDays, 2)
                    : 0;

                $payroll = $existing ?: $tenant->payrolls()->create([
                    'user_id' => $user->id, 'month' => $data['month'],
                    'basic_salary' => $user->monthly_salary, 'present_days' => $present,
                    'total_days' => $totalDays, 'advance_deducted' => 0,
                    'bonus' => $bonus, 'net_salary' => 0, 'status' => 'generated',
                ]);

                // claim this staff member's outstanding advances for
                // this payroll only (unclaimed, dated up to month end,
                // so an unrecovered balance carries forward). An
                // advance claimed by another payroll is never touched,
                // which is what stops double deduction.
                $advances = $tenant->salaryAdvances()
                    ->where('user_id', $user->id)
                    ->where('status', 'approved')
                    ->whereDate('date', '<=', $monthEnd)
                    ->where(fn ($q) => $q->whereNull('payroll_id')
                        ->orWhere('payroll_id', $payroll->id))
                    ->orderBy('date')->lockForUpdate()->get()
                    ->filter(fn ($a) => $a->remaining() > 0);

                $outstanding = round($advances->sum(fn ($a) => $a->remaining()), 2);
                // never deduct more than this month actually pays
                $advanceDeducted = round(min($outstanding, $earned + $bonus), 2);

                // claim only the advances the deduction reaches
                $left = $advanceDeducted;
                foreach ($advances as $advance) {
                    if ($left <= 0) {
                        if ($advance->payroll_id === $payroll->id) {
                            $advance->update(['payroll_id' => null]);
                        }
                        continue;
                    }
                    $advance->update(['payroll_id' => $payroll->id]);
                    $left = round($left - $advance->remaining(), 2);
                }

                $payroll->update([
                    'basic_salary' => $user->monthly_salary,
                    'present_days' => $present,
                    'total_days' => $totalDays,
                    'advance_deducted' => $advanceDeducted,
                    'bonus' => $bonus,
                    'net_salary' => max(0, round($earned - $advanceDeducted + $bonus, 2)),
                    'status' => 'generated',
                ]);
            }
        });

        $tenant->logActivity('payroll', "Payroll generated for {$data['month']}");
        $message = 'Payroll generated for ' . $data['month'];
        if ($skippedPaid > 0) {
            $message .= " ({$skippedPaid} already-paid skipped)";
        }
        return back()->with('success', $message);
    }

    public function payPayroll(Tenant $tenant, Payroll $payroll)
    {
        abort_unless($payroll->tenant_id === $tenant->id, 404);
        if ($payroll->status === 'paid') {
            return back()->with('error', 'This payroll is already paid.');
        }

        DB::transaction(function () use ($tenant, $payroll) {
            $payroll = Payroll::whereKey($payroll->id)->lockForUpdate()->firstOrFail();
            if ($payroll->status === 'paid') {
                return;
            }
            $payroll->update(['status' => 'paid']);

            // recover exactly what this payroll deducted, oldest
            // advance first; a partly recovered advance keeps its
            // remaining balance for a future month
            $left = round((float) $payroll->advance_deducted, 2);
            $advances = $tenant->salaryAdvances()
                ->where('payroll_id', $payroll->id)
                ->orderBy('date')->lockForUpdate()->get();
            foreach ($advances as $advance) {
                $recover = round(min($left, $advance->remaining()), 2);
                if ($recover > 0) {
                    $advance->recovered_amount = round((float) $advance->recovered_amount + $recover, 2);
                    $left = round($left - $recover, 2);
                }
                $advance->status = $advance->remaining() <= 0 ? 'recovered' : 'approved';
                $advance->payroll_id = null;
                $advance->save();
            }
        });
        return back()->with('success', 'Salary marked paid.');
    }

    // 53: salary advances
    public function advances(Tenant $tenant)
    {
        return view('tenant.hr.advances', [
            'tenant' => $tenant,
            'staff' => $tenant->users()->orderBy('role')->get(),
            'advances' => $tenant->salaryAdvances()->with('user')->latest('date')->get(),
        ]);
    }

    public function storeAdvance(Tenant $tenant, Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer', 'amount' => 'required|numeric|min:1',
            'date' => 'required|date', 'reason' => 'nullable|string|max:120',
        ]);
        $tenant->users()->findOrFail($data['user_id']);
        $tenant->salaryAdvances()->create($data + ['status' => 'approved']);
        return back()->with('success', 'Advance recorded, will deduct in payroll.');
    }

    // 54: performance - orders & sales per staff (this month)
    public function performance(Tenant $tenant)
    {
        $rows = $tenant->users()->orderBy('role')->get()->map(function ($u) use ($tenant) {
            $orders = $tenant->orders()->where('user_id', $u->id)
                ->whereMonth('created_at', now()->month)
                ->whereNotIn('status', ['held', 'cancelled']);
            $u->order_count = (clone $orders)->count();
            $u->sales = (clone $orders)->sum('total');
            $u->avg_bill = $u->order_count ? $u->sales / $u->order_count : 0;
            $u->present_days = $tenant->attendances()->where('user_id', $u->id)
                ->whereMonth('date', now()->month)->where('status', 'present')->count();
            return $u;
        })->sortByDesc('sales')->values();
        return view('tenant.hr.performance', ['tenant' => $tenant, 'rows' => $rows]);
    }
}
