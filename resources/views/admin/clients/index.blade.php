<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel — Shopify WhatsApp Bot SaaS</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f4f6f9;
            color: #1f2937;
            line-height: 1.5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 28px 20px 60px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 24px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #111827;
        }
        .header p {
            margin: 4px 0 0;
            color: #6b7280;
            font-size: 14px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px 24px;
            margin-bottom: 24px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        .card h2 {
            margin: 0 0 16px;
            font-size: 17px;
            color: #111827;
        }
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
        }
        .alert-success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 14px;
        }
        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 5px;
            color: #374151;
        }
        input, select {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            background: #fff;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 8px;
            padding: 9px 15px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.15s ease;
            white-space: nowrap;
        }
        .btn:hover { opacity: 0.9; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-approve { background: #16a34a; color: #fff; }
        .btn-suspend { background: #dc2626; color: #fff; }
        .btn-logout { background: #374151; color: #fff; }
        .btn-sm { padding: 6px 11px; font-size: 12px; }
        .header-actions {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .table-wrap { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        th, td {
            padding: 12px 10px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }
        th {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6b7280;
            background: #f9fafb;
        }
        .badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-expired { background: #fef3c7; color: #92400e; }
        .badge-suspended { background: #fee2e2; color: #991b1b; }
        .webhook-box {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            background: #f3f4f6;
            padding: 4px 7px;
            border-radius: 6px;
            display: inline-block;
            word-break: break-all;
        }
        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .muted { color: #6b7280; font-size: 12px; }
        .empty {
            text-align: center;
            color: #6b7280;
            padding: 28px 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>WhatsApp Bot SaaS — Clients Admin</h1>
                <p>Multi-tenant Shopify &amp; WhatsApp client approval, +30 days renewal, aur Kill Switch panel.</p>
            </div>
            <div class="header-actions">
                <div class="muted">Total Clients: <strong>{{ $clients->count() }}</strong></div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-logout btn-sm">Logout</button>
                </form>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                <strong>Please fix the following errors:</strong>
                <ul style="margin: 6px 0 0; padding-left: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card">
            <h2>Add New Client</h2>
            <form method="POST" action="{{ route('admin.clients.store') }}">
                @csrf
                <div class="form-grid">
                    <div>
                        <label for="business_name">Business Name *</label>
                        <input id="business_name" name="business_name" type="text" value="{{ old('business_name') }}" placeholder="e.g. Royal Fashion Store" required>
                    </div>
                    <div>
                        <label for="owner_phone">Owner Phone *</label>
                        <input id="owner_phone" name="owner_phone" type="text" value="{{ old('owner_phone') }}" placeholder="e.g. 919876543210" required>
                    </div>
                    <div>
                        <label for="plan_name">Plan Name</label>
                        <select id="plan_name" name="plan_name">
                            <option value="basic" @selected(old('plan_name', 'basic') === 'basic')>basic</option>
                            <option value="pro" @selected(old('plan_name') === 'pro')>pro</option>
                            <option value="enterprise" @selected(old('plan_name') === 'enterprise')>enterprise</option>
                        </select>
                    </div>
                    <div>
                        <label for="shopify_domain">Shopify Domain</label>
                        <input id="shopify_domain" name="shopify_domain" type="text" value="{{ old('shopify_domain') }}" placeholder="your-store.myshopify.com">
                    </div>
                    <div>
                        <label for="shopify_access_token">Shopify Access Token</label>
                        <input id="shopify_access_token" name="shopify_access_token" type="password" placeholder="shpat_...">
                    </div>
                    <div>
                        <label for="wa_phone_number_id">WA Phone Number ID</label>
                        <input id="wa_phone_number_id" name="wa_phone_number_id" type="text" value="{{ old('wa_phone_number_id') }}" placeholder="123456789012345">
                    </div>
                    <div>
                        <label for="wa_permanent_token">WA Permanent Token</label>
                        <input id="wa_permanent_token" name="wa_permanent_token" type="password" placeholder="EAA...">
                    </div>
                    <div>
                        <label for="wa_verify_token">WA Verify Token</label>
                        <input id="wa_verify_token" name="wa_verify_token" type="text" value="{{ old('wa_verify_token', 'secret_123') }}" placeholder="secret_123">
                    </div>
                </div>
                <div style="margin-top: 16px;">
                    <button type="submit" class="btn btn-primary">+ Add Client</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>Registered Clients</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID / Business</th>
                            <th>Status</th>
                            <th>Plan &amp; Expiry</th>
                            <th>Webhook &amp; Verify Token</th>
                            <th>WhatsApp / Shopify</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($clients as $client)
                            <tr>
                                <td>
                                    <strong>#{{ $client->id }} {{ $client->business_name }}</strong>
                                    <div class="muted">Owner: {{ $client->owner_phone ?: 'N/A' }}</div>
                                </td>
                                <td>
                                    @if ($client->isPlanActive())
                                        <span class="badge badge-active">ACTIVE (ON)</span>
                                    @elseif ($client->is_approved && $client->isPlanExpired())
                                        <span class="badge badge-expired">EXPIRED</span>
                                    @else
                                        <span class="badge badge-suspended">SUSPENDED / OFF</span>
                                    @endif
                                    @if ($client->expiry_alert_sent)
                                        <div class="muted" style="margin-top: 4px;">Expiry alert sent</div>
                                    @endif
                                </td>
                                <td>
                                    <div><strong>{{ strtoupper($client->plan_name) }}</strong></div>
                                    <div class="muted">
                                        @if ($client->plan_expires_at)
                                            {{ $client->plan_expires_at->format('d M Y, H:i') }}
                                        @else
                                            Not activated yet
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="webhook-box">{{ url('/api/webhook/whatsapp/' . $client->id) }}</div>
                                    <div class="muted" style="margin-top: 4px;">Verify: <code>{{ $client->wa_verify_token }}</code></div>
                                </td>
                                <td>
                                    <div>WA ID: {{ $client->wa_phone_number_id ?: '—' }}</div>
                                    <div class="muted">Shopify: {{ $client->shopify_domain ?: '—' }}</div>
                                </td>
                                <td>
                                    <div class="actions">
                                        <form method="POST" action="{{ route('admin.clients.approve', $client) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-approve btn-sm">Approve (+30 days &amp; ON)</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.clients.suspend', $client) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-suspend btn-sm">Suspend (Kill Switch)</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">Abhi koi client add nahi hai. Upar form se pehla client add karein.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
