<?php
namespace App\Http\Controllers\Tenant;
use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\Tenant;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    // 43: suppliers CRUD (single page, modal-free simple form)
    public function index(Tenant $tenant)
    {
        return view('tenant.suppliers.index', [
            'tenant' => $tenant,
            'suppliers' => $tenant->suppliers()->withCount('purchaseOrders')->latest()->get(),
        ]);
    }

    public function store(Tenant $tenant, Request $request)
    {
        $data = $this->validated($request);
        $supplier = $tenant->suppliers()->create($data);
        $tenant->logActivity('supplier', "Supplier added: {$supplier->name}");
        return back()->with('success', 'Supplier added.');
    }

    public function update(Tenant $tenant, Request $request, Supplier $supplier)
    {
        abort_unless($supplier->tenant_id === $tenant->id, 404);
        $supplier->update($this->validated($request));
        return back()->with('success', 'Supplier updated.');
    }

    public function destroy(Tenant $tenant, Supplier $supplier)
    {
        abort_unless($supplier->tenant_id === $tenant->id, 404);
        $supplier->delete();
        return back()->with('success', 'Supplier removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:120', 'contact_person' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:20', 'email' => 'nullable|email|max:120',
            'gst_number' => 'nullable|string|max:20', 'address' => 'nullable|string|max:255',
        ]);
    }
}
