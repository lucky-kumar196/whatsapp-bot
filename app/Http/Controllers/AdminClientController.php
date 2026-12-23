<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminClientController extends Controller
{
    public function index(): View
    {
        $clients = Client::query()->latest()->get();

        return view('admin.clients.index', compact('clients'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'owner_phone' => ['required', 'string', 'max:30'],
            'shopify_domain' => ['nullable', 'string', 'max:255'],
            'shopify_access_token' => ['nullable', 'string'],
            'wa_phone_number_id' => ['nullable', 'string', 'max:100'],
            'wa_permanent_token' => ['nullable', 'string'],
            'wa_verify_token' => ['nullable', 'string', 'max:255'],
            'plan_name' => ['nullable', 'string', 'max:100'],
        ]);

        $shopifyDomain = isset($validated['shopify_domain']) && trim($validated['shopify_domain']) !== ''
            ? rtrim(ltrim(preg_replace('#^https?://#i', '', trim($validated['shopify_domain'])) ?? '', '/'), '/')
            : null;

        $client = Client::create([
            'business_name' => trim($validated['business_name']),
            'owner_phone' => trim($validated['owner_phone']),
            'shopify_domain' => $shopifyDomain,
            'shopify_access_token' => isset($validated['shopify_access_token']) ? trim($validated['shopify_access_token']) ?: null : null,
            'wa_phone_number_id' => isset($validated['wa_phone_number_id']) ? trim($validated['wa_phone_number_id']) ?: null : null,
            'wa_permanent_token' => isset($validated['wa_permanent_token']) ? trim($validated['wa_permanent_token']) ?: null : null,
            'wa_verify_token' => isset($validated['wa_verify_token']) && trim($validated['wa_verify_token']) !== ''
                ? trim($validated['wa_verify_token'])
                : 'secret_123',
            'plan_name' => isset($validated['plan_name']) && trim($validated['plan_name']) !== ''
                ? trim($validated['plan_name'])
                : 'basic',
            'is_approved' => false,
            'plan_expires_at' => null,
            'expiry_alert_sent' => false,
        ]);

        return redirect()
            ->route('admin.clients.index')
            ->with('success', "Client \"{$client->business_name}\" added! Webhook URL ready hai — approve karke bot activate karein.");
    }

    public function approve(Client $client): RedirectResponse
    {
        $baseDate = ($client->plan_expires_at && $client->plan_expires_at->isFuture())
            ? $client->plan_expires_at->copy()
            : now();

        $client->update([
            'is_approved' => true,
            'plan_expires_at' => $baseDate->addDays(30),
            'expiry_alert_sent' => false,
        ]);

        return redirect()
            ->route('admin.clients.index')
            ->with('success', "Client \"{$client->business_name}\" approved & ON! Valid till {$client->plan_expires_at->format('d M Y, H:i')}.");
    }

    public function suspend(Client $client): RedirectResponse
    {
        $client->update([
            'is_approved' => false,
        ]);

        return redirect()
            ->route('admin.clients.index')
            ->with('success', "Client \"{$client->business_name}\" suspended (Kill Switch ON). Bot replies blocked.");
    }
}
