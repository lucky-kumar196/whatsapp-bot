<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Onboarding — WhatsApp Bot Setup</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            padding: 32px 16px 56px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(180deg, #f0f9ff 0%, #f8fafc 45%, #f1f5f9 100%);
            color: #0f172a;
            line-height: 1.5;
        }
        .wrap {
            max-width: 680px;
            margin: 0 auto;
        }
        .hero {
            text-align: center;
            margin-bottom: 24px;
        }
        .hero-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background: #e0f2fe;
            color: #0369a1;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.03em;
            margin-bottom: 10px;
        }
        .hero h1 {
            margin: 0;
            font-size: 26px;
            color: #0f172a;
            letter-spacing: -0.02em;
        }
        .hero p {
            margin: 8px auto 0;
            max-width: 520px;
            color: #475569;
            font-size: 14px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 26px 24px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
        }
        .section-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin: 22px 0 12px;
            padding-top: 16px;
            border-top: 1px solid #f1f5f9;
        }
        .section-title:first-child {
            margin-top: 0;
            padding-top: 0;
            border-top: none;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        .full { grid-column: 1 / -1; }
        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 5px;
        }
        .req { color: #dc2626; }
        .hint {
            font-size: 11px;
            color: #64748b;
            margin-top: 4px;
        }
        input, select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            color: #0f172a;
            background: #fff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14);
        }
        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 18px;
            font-size: 13px;
        }
        .alert-error ul {
            margin: 6px 0 0;
            padding-left: 18px;
        }
        .success-box {
            text-align: center;
        }
        .success-icon {
            width: 52px;
            height: 52px;
            border-radius: 999px;
            background: #dcfce7;
            color: #15803d;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        .success-box h2 {
            margin: 0 0 8px;
            font-size: 21px;
            color: #0f172a;
        }
        .success-box p.lead {
            margin: 0 0 22px;
            color: #475569;
            font-size: 14px;
        }
        .cred-panel {
            text-align: left;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 18px;
        }
        .cred-item + .cred-item {
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
        }
        .cred-label {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 6px;
        }
        .cred-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .cred-value {
            flex: 1;
            min-width: 200px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 9px 10px;
            word-break: break-all;
            color: #0f172a;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.15s ease;
            text-decoration: none;
        }
        .btn:hover { opacity: 0.92; }
        .btn-primary {
            width: 100%;
            padding: 12px 18px;
            background: #0284c7;
            color: #ffffff;
            margin-top: 22px;
        }
        .btn-copy {
            padding: 8px 12px;
            background: #0f172a;
            color: #ffffff;
            font-size: 12px;
            border-radius: 8px;
            white-space: nowrap;
        }
        .btn-outline {
            padding: 10px 18px;
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            font-size: 13px;
        }
        .note {
            margin-top: 14px;
            font-size: 12px;
            color: #64748b;
            text-align: center;
        }
        @media (max-width: 600px) {
            body { padding: 20px 12px 40px; }
            .card { padding: 20px 16px; }
            .grid { grid-template-columns: 1fr; }
            .hero h1 { font-size: 22px; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="hero">
            <span class="hero-badge">Shopify + WhatsApp Automation</span>
            <h1>Apna Store Onboard Karein</h1>
            <p>Neeche apni store details submit karein. Verification ke baad aapka WhatsApp assistant activate kar diya jayega.</p>
        </div>

        <div class="card">
            @if (session('success'))
                <div class="success-box">
                    <div class="success-icon">&#10003;</div>
                    <h2>Submission Successful</h2>
                    <p class="lead">{{ session('success') }}</p>

                    <div class="cred-panel">
                        <div class="cred-item">
                            <div class="cred-label">Webhook URL</div>
                            <div class="cred-row">
                                <code class="cred-value" id="webhook-url">{{ session('onboarding_webhook_url') }}</code>
                                <button type="button" class="btn btn-copy" onclick="copyText('webhook-url', this)">Copy</button>
                            </div>
                        </div>
                        <div class="cred-item">
                            <div class="cred-label">Verify Token</div>
                            <div class="cred-row">
                                <code class="cred-value" id="verify-token">{{ session('onboarding_verify_token') }}</code>
                                <button type="button" class="btn btn-copy" onclick="copyText('verify-token', this)">Copy</button>
                            </div>
                        </div>
                        <div class="hint" style="margin-top: 12px;">
                            In details ko Meta WhatsApp Webhook configuration mein save karein. Activation confirmation aapko jaldi mil jayega.
                        </div>
                    </div>

                    <a href="{{ route('onboarding.create') }}" class="btn btn-outline">Submit Another Store</a>
                </div>
            @else
                @if ($errors->any())
                    <div class="alert-error">
                        <strong>Please check the highlighted details:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('onboarding.store') }}">
                    @csrf

                    <div class="section-title">Business &amp; Plan Details</div>
                    <div class="grid">
                        <div class="full">
                            <label for="business_name">Business / Store Name <span class="req">*</span></label>
                            <input id="business_name" name="business_name" type="text" maxlength="150" value="{{ old('business_name') }}" placeholder="e.g. Royal Fashion Store" required>
                        </div>
                        <div>
                            <label for="owner_phone">Owner WhatsApp Number <span class="req">*</span></label>
                            <input id="owner_phone" name="owner_phone" type="text" maxlength="20" value="{{ old('owner_phone') }}" placeholder="e.g. 919876543210" required>
                            <div class="hint">Country code ke sath (without +).</div>
                        </div>
                        <div>
                            <label for="plan_name">Select Plan <span class="req">*</span></label>
                            <select id="plan_name" name="plan_name" required>
                                <option value="basic" @selected(old('plan_name', 'basic') === 'basic')>Basic Plan — &#8377;{{ number_format((int) config('services.razorpay.price_basic', 49900) / 100, 0) }} / 30 days</option>
                                <option value="pro" @selected(old('plan_name') === 'pro')>Pro Plan — &#8377;{{ number_format((int) config('services.razorpay.price_pro', 99900) / 100, 0) }} / 30 days</option>
                            </select>
                        </div>
                    </div>

                    <div class="section-title">Shopify Store Connection</div>
                    <div class="grid">
                        <div class="full">
                            <label for="shopify_domain">Shopify Domain <span class="req">*</span></label>
                            <input id="shopify_domain" name="shopify_domain" type="text" maxlength="255" value="{{ old('shopify_domain') }}" placeholder="e.g. your-store.myshopify.com" required>
                            <div class="hint">Aapka primary `.myshopify.com` domain ya store URL.</div>
                        </div>
                        <div class="full">
                            <label for="shopify_access_token">Shopify Access Token <span class="hint">(Optional — baad mein bhi add kar sakte hain)</span></label>
                            <input id="shopify_access_token" name="shopify_access_token" type="password" placeholder="shpat_...">
                        </div>
                    </div>

                    <div class="section-title">WhatsApp Cloud API Details <span style="font-weight: 500; text-transform: none;">(Optional)</span></div>
                    <div class="grid">
                        <div class="full">
                            <label for="wa_phone_number_id">WhatsApp Phone Number ID</label>
                            <input id="wa_phone_number_id" name="wa_phone_number_id" type="text" value="{{ old('wa_phone_number_id') }}" placeholder="e.g. 123456789012345">
                        </div>
                        <div class="full">
                            <label for="wa_permanent_token">WhatsApp Permanent Access Token</label>
                            <input id="wa_permanent_token" name="wa_permanent_token" type="password" placeholder="EAA...">
                            <div class="hint">Aapke credentials securely store kiye jate hain.</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Continue to Payment</button>
                    <p class="note">Payment verify hone ke baad aapka bot activate hoga aur Webhook URL &amp; Verify Token unlock honge.</p>
                </form>
            @endif
        </div>
    </div>

    <script>
        function copyText(elementId, button) {
            const el = document.getElementById(elementId);
            if (!el || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(el.textContent.trim()).then(function () {
                const original = button.textContent;
                button.textContent = 'Copied!';
                setTimeout(function () {
                    button.textContent = original;
                }, 1500);
            });
        }
    </script>
</body>
</html>
