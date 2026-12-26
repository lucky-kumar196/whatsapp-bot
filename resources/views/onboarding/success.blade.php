<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bot Activated — Webhook Details</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            padding: 36px 16px 56px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(180deg, #f0fdf4 0%, #f8fafc 45%, #f1f5f9 100%);
            color: #0f172a;
            line-height: 1.5;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .wrap {
            width: 100%;
            max-width: 600px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 30px 26px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
            text-align: center;
        }
        .success-icon {
            width: 56px;
            height: 56px;
            border-radius: 999px;
            background: #dcfce7;
            color: #15803d;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        h1 {
            margin: 0 0 8px;
            font-size: 23px;
            color: #0f172a;
        }
        p.lead {
            margin: 0 0 22px;
            font-size: 14px;
            color: #475569;
        }
        .cred-panel {
            text-align: left;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 20px;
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
        .btn-copy {
            border: none;
            border-radius: 8px;
            padding: 9px 13px;
            background: #0f172a;
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-copy:hover { opacity: 0.9; }
        .meta {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            font-size: 13px;
            color: #334155;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-radius: 10px;
            padding: 11px 14px;
            margin-bottom: 20px;
            text-align: left;
        }
        .hint {
            font-size: 12px;
            color: #64748b;
            margin-top: 12px;
        }
        .btn-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }
        @media (max-width: 520px) {
            body { padding: 20px 12px 40px; }
            .card { padding: 22px 16px; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <div class="success-icon">&#10003;</div>
            <h1>Payment Verified &amp; Bot Activated!</h1>
            <p class="lead">Thank you, <strong>{{ $client->business_name }}</strong>. Aapka <strong>{{ strtoupper($client->plan_name) }}</strong> plan active ho chuka hai.</p>

            <div class="meta">
                <div><strong>Status:</strong> Active</div>
                <div><strong>Payment ID:</strong> {{ $client->razorpay_payment_id }}</div>
                <div><strong>Valid Till:</strong> {{ $client->plan_expires_at?->format('d M Y, H:i') }}</div>
            </div>

            <div class="cred-panel">
                <div class="cred-item">
                    <div class="cred-label">Webhook URL</div>
                    <div class="cred-row">
                        <code class="cred-value" id="webhook-url">{{ $webhookUrl }}</code>
                        <button type="button" class="btn-copy" onclick="copyText('webhook-url', this)">Copy</button>
                    </div>
                </div>
                <div class="cred-item">
                    <div class="cred-label">Verify Token</div>
                    <div class="cred-row">
                        <code class="cred-value" id="verify-token">{{ $verifyToken }}</code>
                        <button type="button" class="btn-copy" onclick="copyText('verify-token', this)">Copy</button>
                    </div>
                </div>
                <div class="hint">
                    In details ko apne Meta WhatsApp Webhook configuration mein save karein. Aapka bot ab incoming messages ka reply dene ke liye ready hai.
                </div>
            </div>

            <a href="{{ route('onboarding.create') }}" class="btn-outline">Onboard Another Store</a>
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
