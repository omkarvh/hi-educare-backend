<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thank you · {{ $survey->title }}</title>
    <style>
        :root { --primary: #4f46e5; --bg: #f4f5fb; --card: #fff; --text: #1f2430; --muted: #6b7280; --border: #e5e7eb; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--bg); color: var(--text); }
        .wrap { max-width: 520px; margin: 0 auto; padding: 60px 16px; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 14px; padding: 48px 28px; text-align: center; box-shadow: 0 8px 30px rgba(0,0,0,.05); }
        .check { width: 64px; height: 64px; border-radius: 50%; background: #ecfdf5; color: #059669; font-size: 34px; line-height: 64px; margin: 0 auto 16px; }
        h1 { font-size: 20px; margin: 0 0 8px; }
        p { color: var(--muted); margin: 0; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <div class="check">✓</div>
            <h1>{{ ($alreadyDone ?? false) ? 'You have already responded' : 'Thank you!' }}</h1>
            <p>Your response to “{{ $survey->title }}” has been recorded.</p>
        </div>
    </div>
</body>
</html>
