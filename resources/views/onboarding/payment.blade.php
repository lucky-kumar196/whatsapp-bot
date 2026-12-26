<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Payment — WhatsApp Bot Activation</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            padding: 36px 16px 56px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(180deg, #f0f9ff 0%, #f8fafc 45%, #f1f5f9 100%);
            color: #0f172a;
            line-height: 1.5;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .wrap {
            width: 100%;
            max-width: 480px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 28px 24px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background: #fef3c7;
            color: #92400e;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 12px;
        }
        h1 {
            margin: 0 0 6px;
            font-size: 22px;
            color: #0f172a;
        }
        p.subtitle {
            margin: 0 0 20px;
            font-size: 13px;
            color: #475569;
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
        .summary {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 8px 0;
            font-size: 14px;
        }
        .summary-row + .summary-row {
            border-top: 1px solid #e2e8f0;
        }
        .summary-label {
            color: #64748b;
            font-weight: 500;
        }
        .summary-value {
            color: #0f172a;
            font-weight: 700;
            text-align: right;
        }
        .amount-value {
            font-size: 20px;
            color: #0284c7;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            border: none;
            border-radius: 10px;
            padding: 13px 18px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: opacity 0.15s ease;
        }
        .btn:hover { opacity: 0.92; }
        .btn-pay {
            background: #0284c7;
            color: #ffffff;
        }
        .btn-outline {
            margin-top: 10px;
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            font-size: 13px;
            font-weight: 600;
            padding: 10px 16px;
        }
        .note {
            margin: 14px 0 0;
            font-size: 12px;
            color: #64748b;
            text-align: center;
        }
        @media (max-width: 480px) {
            body { padding: 20px 12px 40px; }
            .card { padding: 22px 16px; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <span class="badge">Step 2 of 2 — Payment Pending</span>
            <h1>Complete Your Payment</h1>
            <p class="subtitle">Payment complete &amp; verify hote hi aapka bot 30 days ke liye automatically activate ho jayega aur Webhook URL + Verify Token unlock ho jayenge.</p>

            @if (!empty($paymentError))
                <div class="alert-error">{{ $paymentError }}</div>
            @endif

            @if ($client)
                <div class="summary">
                    <div class="summary-row">
                        <span class="summary-label">Business Name</span>
                        <span class="summary-value">{{ $client->business_name }}</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Plan</span>
                        <span class="summary-value">{{ strtoupper($client->plan_name) }} (30 Days)</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Amount Payable</span>
                        <span class="summary-value amount-value">&#8377;{{ $displayAmount }}</span>
                    </div>
                </div>

                <form id="razorpay-verify-form" method="POST" action="{{ route('onboarding.verify-payment') }}" style="display: none;">
                    @csrf
                    <input type="hidden" name="razorpay_order_id" id="razorpay_order_id" value="{{ $orderId }}">
                    <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
                    <input type="hidden" name="razorpay_signature" id="razorpay_signature">
                </form>

                <button type="button" id="pay-now-btn" class="btn btn-pay">Pay Now — &#8377;{{ $displayAmount }}</button>
                <a href="{{ route('onboarding.create') }}" class="btn btn-outline">Cancel &amp; Go Back</a>

                <p class="note">Secured by Razorpay Checkout (UPI, Cards, Netbanking).</p>

                <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
                <script>
                    (function () {
                        const payButton = document.getElementById('pay-now-btn');
                        if (!payButton) {
                            return;
                        }

                        const options = {
                            key: @json($keyId),
                            amount: @json($amount),
                            currency: 'INR',
                            name: @json($client->business_name),
                            description: @json(strtoupper($client->plan_name) . ' Plan — 30 Days WhatsApp Bot'),
                            order_id: @json($orderId),
                            prefill: {
                                contact: @json($client->owner_phone ?? ''),
                            },
                            theme: {
                                color: '#0284c7',
                            },
                            handler: function (response) {
                                document.getElementById('razorpay_order_id').value = response.razorpay_order_id;
                                document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
                                document.getElementById('razorpay_signature').value = response.razorpay_signature;
                                document.getElementById('razorpay-verify-form').submit();
                            },
                        };

                        payButton.addEventListener('click', function () {
                            if (typeof Razorpay === 'undefined') {
                                alert('Razorpay Checkout load nahi ho saka. Please refresh karke dobara try karein.');
                                return;
                            }
                            const rzp = new Razorpay(options);
                            rzp.open();
                        });
                    })();
                </script>
            @else
                <a href="{{ route('onboarding.create') }}" class="btn btn-pay">Start Onboarding Again</a>
            @endif
        </div>
    </div>
</body>
</html>
