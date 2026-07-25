<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
    
    {{-- We'll use a Google Font for a nicer look --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&display=swap" rel="stylesheet">

    <style>
        /* Basic reset and page styling */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f2f5f8;
            color: #3f3f5a;
            /* This centers everything vertically and horizontally */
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

        /* The big "404" text */
        .error-code {
            font-size: 10rem;
            font-weight: 700;
            color: #d1d9e6;
            text-shadow: 2px 2px 0px #ffffff, 5px 5px 0px rgba(0, 0, 0, 0.1);
            line-height: 1;
        }
        
        /* The main title like "Page Not Found" */
        .error-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-top: 20px;
            margin-bottom: 10px;
            color: #3f3f5a;
        }
        
        /* The helper paragraph text */
        .error-description {
            font-size: 1rem;
            margin-bottom: 30px;
            color: #7b7b93;
        }

        /* Container for the buttons */
        .links-container {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap; /* Allows buttons to stack on small screens */
        }

        /* Styling for the link buttons */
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
        
        .links-container a.admin-login { background-color: #17a2b8; }
        .links-container a.parent-login { background-color: #28a745; }
        
        .links-container a:hover {
            background-color: #0056b3;
            transform: translateY(-2px); /* Lifts the button slightly on hover */
        }
        .links-container a.admin-login:hover { background-color: #117a8b; }
        .links-container a.parent-login:hover { background-color: #1e7e34; }

        /* Make font sizes smaller on mobile devices */
        @media (max-width: 600px) {
            .error-code {
                font-size: 8rem;
            }
            .error-title {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="error-code">404</h1>
        <h2 class="error-title">Page Not Found</h2>
        <p class="error-description">
            Sorry, we couldn't find the page you're looking for.
            Please use one of the links below to get back on track.
        </p>

        <div class="links-container">
            {{-- 1. Link to the Home Base URL --}}
            <a href="{{ url('/') }}">Homepage</a>

            {{-- 2. Link to the School Admin Login Page --}}
            <a href="{{ route('login') }}" class="admin-login">School Admin Login</a>

            {{-- 3. Link to the Student/Parent Login Page --}}
            <a href="{{ route('login') }}" class="parent-login">Student/Parent Login</a>
        </div>
    </div>
</body>
</html>