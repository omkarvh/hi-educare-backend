<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Mode - {{ $school->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">
    <style>
        :root {
            --primary-color: #4f46e5;
            --text-color: #1f2937;
            --bg-color: #f9fafb;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-color);
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
            text-align: center;
        }

        .container {
            max-width: 600px;
            padding: 2rem;
            background: white;
            border-radius: 1.5rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .logo {
            max-height: 80px;
            margin-bottom: 2rem;
        }

        .icon-box {
            font-size: 4rem;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            animation: pulse 2s infinite;
        }

        h1 {
            font-weight: 800;
            font-size: 2.25rem;
            margin-bottom: 1rem;
            letter-spacing: -0.025em;
        }

        p {
            font-size: 1.125rem;
            color: #4b5563;
            line-height: 1.75;
            margin-bottom: 2rem;
        }

        .footer {
            margin-top: 3rem;
            font-size: 0.875rem;
            color: #9ca3af;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
                opacity: 1;
            }

            50% {
                transform: scale(1.1);
                opacity: 0.8;
            }

            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .btn {
            display: inline-block;
            background-color: var(--primary-color);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.2s;
        }

        .btn:hover {
            background-color: #4338ca;
        }
    </style>
</head>

<body>
    <div class="container">
        @if($school->logo)
        <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }}" class="logo">
        @endif

        <div class="icon-box">
            <i class="fas fa-tools"></i>
        </div>

        <h1>Under Maintenance</h1>
        <p>
            Hello! We are currently performing some scheduled maintenance to improve your experience at <strong>{{ $school->name }}</strong>.
            We'll be back online shortly. Thank you for your patience!
        </p>

        <div class="contact-info">
            <p class="small">Need urgent assistance? <br> Reach out to us at <strong>{{ $school->email }}</strong></p>
        </div>

        <div class="footer">
            &copy; {{ date('Y') }} {{ $school->name }}. Powered by Projectworlds School SAAS.
        </div>
    </div>
</body>

</html>