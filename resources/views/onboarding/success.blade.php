<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Onboarding Submitted</title>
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
            max-width: 520px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 36px 28px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
            text-align: center;
        }
        .success-icon {
            width: 58px;
            height: 58px;
            border-radius: 999px;
            background: #dcfce7;
            color: #15803d;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 16px;
        }
        h1 {
            margin: 0 0 12px;
            font-size: 24px;
            line-height: 1.3;
            color: #0f172a;
        }
        p.message {
            margin: 0 0 24px;
            font-size: 14px;
            color: #475569;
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
            transition: background 0.15s ease;
        }
        .btn-outline:hover {
            background: #f8fafc;
        }
        @media (max-width: 520px) {
            body { padding: 20px 12px 40px; }
            .card { padding: 28px 18px; }
            h1 { font-size: 21px; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <div class="success-icon">&#10003;</div>
            <h1>Aapke account se autopay chalu ho gaya hai</h1>
            <p class="message">Aapki store details successfully receive ho gayi hain. Verification ke baad aapka WhatsApp assistant jald hi activate kar diya jayega.</p>
            <a href="{{ route('onboarding.create') }}" class="btn-outline">Back to Onboarding</a>
        </div>
    </div>
</body>
</html>
