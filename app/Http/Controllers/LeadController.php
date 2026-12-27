<?php
namespace App\Http\Controllers;
use App\Models\Lead;
use Illuminate\Http\Request;

/** Public demo-request form on the landing page -> super admin Leads. */
class LeadController extends Controller
{
    public function store(Request $request)
    {
        // honeypot: bots fill every field, humans never see this one
        if ($request->filled('website')) {
            return back()->with('success', 'Thanks! We will call you shortly.');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'business_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120'],
            'business_type' => ['nullable', 'in:bakery,cafe,restaurant,salon,kirana,pharmacy,other'],
            'city' => ['nullable', 'string', 'max:80'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);
        Lead::create($data + ['status' => 'new', 'source' => 'landing']);
        return back()->with('success', 'Demo request received! We will call you shortly.');
    }
}
