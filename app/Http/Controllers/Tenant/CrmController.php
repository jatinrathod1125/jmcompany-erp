<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;

// Modules 36-38: feedback, WhatsApp, offer campaigns
class CrmController extends Controller
{
    // ---- 36 feedback ----
    public function feedback(Tenant $tenant)
    {
        return view('tenant.crm.feedback', [
            'tenant' => $tenant,
            'feedbacks' => $tenant->feedbacks()->latest()->paginate(20),
            'avg' => round($tenant->feedbacks()->avg('rating') ?? 0, 1),
            'total' => $tenant->feedbacks()->count(),
            'publicUrl' => url('/' . $tenant->slug . '/feedback'),
        ]);
    }

    public function feedbackRead(Tenant $tenant, $feedback)
    {
        $tenant->feedbacks()->findOrFail($feedback)->update(['is_read' => true]);
        return back();
    }

    // public form customers open from QR / link, no login
    public function publicFeedback(string $slug)
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        return view('public.feedback', ['tenant' => $tenant]);
    }

    public function storePublicFeedback(Request $request, string $slug)
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'name' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'rating' => 'required|integer|min:1|max:5',
            'message' => 'nullable|string|max:500',
        ]);

        $customer = !empty($data['phone'])
            ? $tenant->customers()->where('phone', $data['phone'])->first() : null;

        $tenant->feedbacks()->create($data + ['customer_id' => $customer?->id]);

        return view('public.feedback', ['tenant' => $tenant, 'thanks' => true]);
    }

    // ---- 37 WhatsApp templates + wa.me links ----
    public function whatsapp(Tenant $tenant)
    {
        return view('tenant.crm.whatsapp', [
            'tenant' => $tenant,
            'templates' => $this->templates($tenant),
            'customers' => $tenant->customers()->whereNotNull('phone')->orderBy('name')->get(),
        ]);
    }

    public function whatsappSave(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'message' => 'required|string|max:500',
        ]);
        $settings = $tenant->settings ?? [];
        $templates = $settings['whatsapp_templates'] ?? $this->defaultTemplates();
        $templates[$data['name']] = $data['message'];
        $settings['whatsapp_templates'] = $templates;
        $tenant->update(['settings' => $settings]);

        return back()->with('success', 'Template saved.');
    }

    // ---- 38 offer campaigns ----
    public function campaigns(Tenant $tenant)
    {
        return view('tenant.crm.campaigns', [
            'tenant' => $tenant,
            'campaigns' => $tenant->campaigns()->latest()->get(),
            'coupons' => $tenant->coupons()->where('is_active', true)->get(),
            'groups' => $tenant->customers()->distinct()->pluck('group_name'),
            'customers' => $tenant->customers()->whereNotNull('phone')->orderBy('name')->get(),
        ]);
    }

    public function campaignStore(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'title' => 'required|string|max:100',
            'coupon_code' => 'nullable|string|max:30',
            'group_name' => 'nullable|string|max:40',
            'message' => 'required|string|max:500',
        ]);

        $recipients = $tenant->customers()->whereNotNull('phone')
            ->when($data['group_name'] ?? null, fn ($q, $g) => $q->where('group_name', $g))
            ->count();

        $tenant->campaigns()->create($data + ['recipients' => $recipients, 'status' => 'sent']);
        $tenant->logActivity('campaign', 'Offer campaign "' . $data['title'] . '" for ' . $recipients . ' customers');

        return back()->with('success', 'Campaign ready for ' . $recipients . ' customers — tap WhatsApp buttons below to send.');
    }

    private function templates(Tenant $tenant): array
    {
        return $tenant->settings['whatsapp_templates'] ?? $this->defaultTemplates();
    }

    private function defaultTemplates(): array
    {
        return [
            'Order Ready' => 'Hello {name}, your order at {business} is ready! Please collect it. Thank you 🙏',
            'Payment Reminder' => 'Hello {name}, friendly reminder from {business}: ₹{due} is pending. Please pay at your convenience.',
            'Birthday Offer' => 'Happy Birthday {name}! 🎂 Celebrate with us at {business} — special offer only for you today.',
            'New Offer' => 'Hello {name}, new offer at {business}! Use code {coupon} and save. Visit soon!',
            'Thank You' => 'Thank you {name} for visiting {business}. Hope to see you again!',
        ];
    }
}
