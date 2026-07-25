<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Unavailable</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f2f5f8;
            color: #3f3f5a;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            text-align: center;
            padding: 20px;
        }

        .container {
            max-width: 600px;
        }

        .error-icon {
            font-size: 5rem;
            margin-bottom: 20px;
        }

        .error-title {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: #3f3f5a;
        }

        .error-description {
            font-size: 1rem;
            margin-bottom: 30px;
            color: #7b7b93;
            line-height: 1.7;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 25px;
        }

        .status-badge.pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-badge.failed {
            background-color: #f8d7da;
            color: #721c24;
        }

        .links-container {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .links-container a {
            display: inline-block;
            padding: 12px 24px;
            background-color: #007bff;
            color: #ffffff;
            font-weight: bold;
            text-decoration: none;
            border-radius: 8px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .links-container a:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
        }

        @media (max-width: 600px) {
            .error-title {
                font-size: 1.6rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="error-icon">🚧</div>
        <h1 class="error-title">Website Unavailable</h1>

        @if($status === 'pending')
            <span class="status-badge pending">Pending Setup</span>
        @else
            <span class="status-badge failed">Domain Verification Failed</span>
        @endif

        <p class="error-description">
            This school website is currently not available.
            @if($status === 'pending')
                The domain setup is still being reviewed by the administrator.
            @else
                The domain verification has failed. Please contact the system administrator for assistance.
            @endif
        </p>

        <div class="links-container">
            <a href="{{ route('login') }}">Go to Login</a>
        </div>
    </div>
</body>
</html>
