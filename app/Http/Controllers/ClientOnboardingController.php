<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\AdminAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClientOnboardingController extends Controller
{
    public function __construct(protected AdminAlertService $adminAlert)
    {
    }

    public function create(): View
    {
        return view('onboarding.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'owner_phone' => ['required', 'string', 'max:20'],
            'shopify_domain' => ['required', 'string', 'max:255'],
            'shopify_access_token' => ['nullable', 'string'],
            'wa_phone_number_id' => ['nullable', 'string'],
            'wa_permanent_token' => ['nullable', 'string'],
            'plan_name' => ['required', 'in:basic,pro'],
        ]);

        $shopifyDomain = rtrim(
            ltrim(preg_replace('#^https?://#i', '', trim($validated['shopify_domain'])) ?? '', '/'),
            '/'
        );

        $client = Client::create([
            'business_name' => trim($validated['business_name']),
            'owner_phone' => trim($validated['owner_phone']),
            'shopify_domain' => $shopifyDomain,
            'shopify_access_token' => isset($validated['shopify_access_token'])
                ? (trim($validated['shopify_access_token']) ?: null)
                : null,
            'wa_phone_number_id' => isset($validated['wa_phone_number_id'])
                ? (trim($validated['wa_phone_number_id']) ?: null)
                : null,
            'wa_permanent_token' => isset($validated['wa_permanent_token'])
                ? (trim($validated['wa_permanent_token']) ?: null)
                : null,
            'wa_verify_token' => Str::random(24),
            'plan_name' => $validated['plan_name'],
            'is_approved' => false,
            'plan_expires_at' => null,
            'expiry_alert_sent' => false,
        ]);

        $this->adminAlert->notify(
            "Naya client signup hua hai: {$client->business_name} ({$client->owner_phone}), Plan: {$client->plan_name}. Admin panel se review karke Approve karein."
        );

        return redirect()
            ->route('onboarding.create')
            ->with('success', 'Request submitted! Verification & approval ke baad aapka bot activate ho jayega.')
            ->with('onboarding_webhook_url', url('/api/webhook/whatsapp/' . $client->id))
            ->with('onboarding_verify_token', $client->wa_verify_token)
            ->with('onboarding_business_name', $client->business_name);
    }
}
