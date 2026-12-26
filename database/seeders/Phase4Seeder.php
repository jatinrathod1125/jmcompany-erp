<?php
namespace Database\Seeders;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

/** Phase 4 demo: suppliers, PO, stock, attendance, shifts, payroll. Idempotent. */
class Phase4Seeder extends Seeder
{
    public function run(): void
    {
        foreach (Tenant::all() as $tenant) {
            if ($tenant->suppliers()->exists()) continue;
            $products = $tenant->products()->get();
            if ($products->isEmpty()) continue;

            // barcode + alert level for every product, some low stock
            foreach ($products as $i => $p) {
                $p->update([
                    'barcode' => 'JM' . str_pad($tenant->id, 3, '0', STR_PAD_LEFT) . str_pad($p->id, 6, '0', STR_PAD_LEFT),
                    'low_stock_alert' => 8,
                    'stock_qty' => $p->stock_qty ?? (12 + $i * 7),
                ]);
            }
            $products->first()?->update(['stock_qty' => 3]); // one low-stock alert demo

            $supplierRows = $tenant->business_type === 'salon' ? [
                ['name' => 'Glow Beauty Supplies', 'contact_person' => 'Kiran Patel', 'phone' => '9879001122', 'gst_number' => '24AAKCS1234F1Z5', 'address' => 'GIDC, Morbi'],
                ['name' => 'Lakme Salon Distributor', 'contact_person' => 'Ravi Shah', 'phone' => '9825003344', 'gst_number' => '24BBKCS5678F1Z6', 'address' => 'Market Yard, Rajkot'],
                ['name' => 'Hair Care Wholesale', 'contact_person' => 'Meena Joshi', 'phone' => '9909005566', 'address' => 'Station Road, Morbi'],
            ] : [
                ['name' => 'Shree Tea Traders', 'contact_person' => 'Kiran Patel', 'phone' => '9879001122', 'gst_number' => '24AAKCS1234F1Z5', 'address' => 'GIDC, Morbi'],
                ['name' => 'Fresh Daily Supplies', 'contact_person' => 'Ravi Shah', 'phone' => '9825003344', 'gst_number' => '24BBKCS5678F1Z6', 'address' => 'Market Yard, Rajkot'],
                ['name' => 'Quality Foods Wholesale', 'contact_person' => 'Meena Joshi', 'phone' => '9909005566', 'address' => 'Station Road, Morbi'],
            ];
            $suppliers = collect($supplierRows)->map(fn ($s) => $tenant->suppliers()->create($s));

            // one received PO + one ordered PO
            foreach ([['received', 4], ['ordered', 0]] as $idx => [$status, $daysAgo]) {
                $po = $tenant->purchaseOrders()->create([
                    'supplier_id' => $suppliers[$idx]->id, 'po_no' => 'PO-' . (1001 + $idx),
                    'status' => $status, 'expected_date' => now()->addDays(2),
                    'received_at' => $status === 'received' ? now()->subDays($daysAgo) : null,
                ]);
                $total = 0;
                foreach ($products->take(3) as $p) {
                    $qty = 20; $cost = max(10, round($p->price * 0.55));
                    $po->items()->create(['product_id' => $p->id, 'name' => $p->name, 'qty' => $qty,
                        'received_qty' => $status === 'received' ? $qty : 0, 'cost_price' => $cost]);
                    $total += $qty * $cost;
                    if ($status === 'received') {
                        $tenant->stockMovements()->create(['product_id' => $p->id, 'type' => 'purchase',
                            'qty' => $qty, 'balance_after' => $p->stock_qty, 'reason' => "Goods received {$po->po_no}"]);
                    }
                }
                $po->update(['total' => $total]);
            }

            $first = $products->first();
            $tenant->wastageLogs()->create(['product_id' => $first->id, 'qty' => 2,
                'reason' => 'Expired', 'cost_loss' => 2 * max(10, $first->cost_price)]);
            $tenant->stockTransfers()->create(['product_id' => $first->id, 'qty' => 5,
                'from_branch' => 'Main Store', 'to_branch' => 'Branch 2', 'status' => 'completed']);

            // staff salary by role
            $salary = ['owner' => 25000, 'manager' => 18000, 'cashier' => 12000, 'kitchen' => 10000];
            $staff = $tenant->users()->get();
            foreach ($staff as $u) {
                $u->update(['monthly_salary' => $salary[$u->role] ?? 10000,
                    'joining_date' => now()->subMonths(8)]);
            }

            // shifts + today assignment + last 10 days attendance
            $morning = $tenant->shifts()->create(['name' => 'Morning', 'start_time' => '08:00', 'end_time' => '16:00']);
            $evening = $tenant->shifts()->create(['name' => 'Evening', 'start_time' => '16:00', 'end_time' => '23:00']);
            foreach ($staff as $i => $u) {
                $tenant->shiftAssignments()->create(['shift_id' => $i % 2 ? $evening->id : $morning->id,
                    'user_id' => $u->id, 'date' => today()]);
                for ($d = 9; $d >= 0; $d--) {
                    $date = today()->subDays($d);
                    if ($date->isSunday()) continue;
                    $tenant->attendances()->create(['user_id' => $u->id, 'date' => $date,
                        'status' => ($d === 3 && $i === 1) ? 'absent' : 'present',
                        'check_in' => '09:02', 'check_out' => '18:05']);
                }
            }

            // advance + last month payroll (paid)
            if ($staff->count() > 1) {
                $tenant->salaryAdvances()->create(['user_id' => $staff[1]->id, 'amount' => 3000,
                    'date' => today()->subDays(5), 'reason' => 'Home repair', 'status' => 'approved']);
            }
            $lastMonth = now()->subMonth()->format('Y-m');
            foreach ($staff as $u) {
                $tenant->payrolls()->create(['user_id' => $u->id, 'month' => $lastMonth,
                    'basic_salary' => $u->monthly_salary, 'present_days' => 26, 'total_days' => 30,
                    'advance_deducted' => 0, 'bonus' => 1000,
                    'net_salary' => round($u->monthly_salary * 26 / 30 + 1000, 2), 'status' => 'paid']);
            }

            // performance: give demo orders to staff round-robin
            $orders = $tenant->orders()->whereNull('user_id')->get();
            foreach ($orders as $i => $order) {
                if ($staff->isNotEmpty()) $order->update(['user_id' => $staff[$i % $staff->count()]->id]);
            }
        }
    }
}
