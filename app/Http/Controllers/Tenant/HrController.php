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
        $data = $request->validate(['month' => 'required|date_format:Y-m', 'bonus' => 'nullable|array']);
        [$year, $mon] = explode('-', $data['month']);
        $totalDays = (int) date('t', mktime(0, 0, 0, $mon, 1, $year));

        foreach ($tenant->users as $user) {
            $present = $tenant->attendances()->where('user_id', $user->id)
                ->whereYear('date', $year)->whereMonth('date', $mon)
                ->get()->sum(fn ($a) => $a->status === 'present' ? 1 : ($a->status === 'half' ? 0.5 : 0));
            // no attendance marked that month? assume full month (demo friendly)
            if ($present == 0) $present = $totalDays;
            $advance = $tenant->salaryAdvances()->where('user_id', $user->id)
                ->whereYear('date', $year)->whereMonth('date', $mon)
                ->where('status', 'approved')->sum('amount');
            $bonus = (float) ($data['bonus'][$user->id] ?? 0);
            $earned = $user->monthly_salary * $present / $totalDays;
            $tenant->payrolls()->updateOrCreate(
                ['user_id' => $user->id, 'month' => $data['month']],
                ['basic_salary' => $user->monthly_salary, 'present_days' => $present,
                 'total_days' => $totalDays, 'advance_deducted' => $advance, 'bonus' => $bonus,
                 'net_salary' => max(0, round($earned - $advance + $bonus, 2)), 'status' => 'generated']
            );
        }
        $tenant->logActivity('payroll', "Payroll generated for {$data['month']}");
        return back()->with('success', 'Payroll generated for ' . $data['month']);
    }

    public function payPayroll(Tenant $tenant, Payroll $payroll)
    {
        abort_unless($payroll->tenant_id === $tenant->id, 404);
        DB::transaction(function () use ($tenant, $payroll) {
            $payroll->update(['status' => 'paid']);
            $tenant->salaryAdvances()->where('user_id', $payroll->user_id)
                ->where('status', 'approved')
                ->whereYear('date', substr($payroll->month, 0, 4))
                ->whereMonth('date', substr($payroll->month, 5, 2))
                ->update(['status' => 'recovered']);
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
