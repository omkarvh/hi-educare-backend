@extends('adminlte::auth.login')

@section('title', 'Student/Parent Login')

@section('auth_header')
    {{-- 1. Google Fonts --}}
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    {{-- 2. FontAwesome (Ensuring icons load) --}}
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">

    <style>
        /* RESET & LAYOUT */
        body, html {
            height: 100%;
            margin: 0;
            font-family: 'Poppins', sans-serif !important;
            overflow-x: hidden;
            background: #ffffff;
        }

        /* HIDE DEFAULT ADMINLTE ELEMENTS */
        .login-logo, .card-header, .login-box-msg { display: none !important; }
        .login-page { background: transparent !important; padding: 0 !important; height: 100vh; display: block !important;}
        .login-box { width: 100% !important; max-width: 100% !important; margin: 0 !important; height: 100%; }
        .card { border: none; box-shadow: none; margin: 0; height: 100%; background: transparent; }
        .card-body { padding: 0 !important; height: 100%; }
        .card-footer { display: none !important; }

        /* SPLIT SCREEN CONTAINER */
        .split-container {
            display: flex;
            height: 100vh;
            width: 100vw;
        }

        /* --- LEFT SIDE: ANIMATION --- */
        .illustration-side {
            width: 55%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); /* Modern Purple/Blue */
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
            color: white;
        }

        /* Animated Background Icons */
        .bg-icon {
            position: absolute;
            color: rgba(255, 255, 255, 0.1);
            z-index: 1;
            animation: floatBackground 8s ease-in-out infinite;
        }
        .icon-1 { top: 10%; left: 10%; font-size: 4rem; animation-delay: 0s; }
        .icon-2 { bottom: 15%; right: 10%; font-size: 6rem; animation-delay: 1s; }
        .icon-3 { top: 20%; right: 15%; font-size: 3rem; animation-delay: 2s; }
        .icon-4 { bottom: 20%; left: 15%; font-size: 4rem; animation-delay: 3s; }
        
        @keyframes floatBackground {
            0% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-30px) rotate(10deg); }
            100% { transform: translateY(0px) rotate(0deg); }
        }

        /* MAIN VECTOR ILLUSTRATION WRAPPER */
        .vector-wrapper {
            z-index: 2;
            width: 80%;
            max-width: 500px;
            text-align: center;
            position: relative;
        }

        /* SVG Animation Classes */
        .svg-float { animation: floatMain 6s ease-in-out infinite; }
        .svg-float-delayed { animation: floatMain 7s ease-in-out infinite; animation-delay: 1s; }
        .svg-pulse { animation: pulseGlow 4s infinite; }

        @keyframes floatMain {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }
        @keyframes pulseGlow {
            0% { opacity: 0.8; }
            50% { opacity: 1; filter: drop-shadow(0 0 10px rgba(255,255,255,0.4)); }
            100% { opacity: 0.8; }
        }

        .welcome-text { margin-top: 30px; position: relative; z-index: 3; }
        .welcome-text h1 { font-weight: 700; font-size: 2.5rem; margin-bottom: 5px; text-shadow: 0 4px 10px rgba(0,0,0,0.2); }
        .welcome-text p { font-size: 1.1rem; opacity: 0.9; font-weight: 300; }

        /* --- RIGHT SIDE: FORM --- */
        .form-side {
            width: 45%;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 0 8%;
            position: relative;
        }

        .form-header { margin-bottom: 40px; }
        .form-header h2 { color: #333; font-weight: 700; font-size: 2.2rem; margin: 0; }
        .form-header span { color: #764ba2; }
        .form-header p { color: #888; margin-top: 10px; font-size: 1rem; }

        /* Custom Input Styling */
        .custom-field {
            position: relative;
            margin-bottom: 25px;
        }
        
        .custom-field input {
            width: 100%;
            padding: 18px 18px 18px 55px; 
            border: 2px solid #f0f0f0;
            border-radius: 12px;
            background: #f8f9fa;
            font-size: 1rem;
            color: #333;
            transition: all 0.3s;
            box-sizing: border-box;
        }

        .custom-field input:focus {
            border-color: #764ba2;
            background: #fff;
            outline: none;
            box-shadow: 0 5px 15px rgba(118, 75, 162, 0.1);
        }

        .custom-field i.field-icon {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #bbb;
            font-size: 1.2rem;
            transition: 0.3s;
            pointer-events: none;
        }
        
        .custom-field input:focus + i.field-icon { color: #764ba2; }

        .toggle-pass {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
            cursor: pointer;
            z-index: 10;
        }
        .toggle-pass:hover { color: #764ba2; }

        /* Button */
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 18px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            width: 100%;
            border: none;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 10px 20px rgba(118, 75, 162, 0.2);
            margin-top: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(118, 75, 162, 0.3);
        }

        .error-msg {
            color: #e74c3c;
            font-size: 0.85rem;
            margin-top: 5px;
            display: block;
            font-weight: 500;
        }

        /* Checkbox */
        .custom-checkbox {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
            cursor: pointer;
        }
        .custom-checkbox input { display: none; }
        .checkmark {
            width: 22px;
            height: 22px;
            border: 2px solid #ddd;
            border-radius: 6px;
            margin-right: 12px;
            position: relative;
            transition: 0.2s;
        }
        .custom-checkbox input:checked + .checkmark {
            background: #764ba2;
            border-color: #764ba2;
        }
        .custom-checkbox input:checked + .checkmark::after {
            content: '';
            position: absolute;
            left: 7px;
            top: 3px;
            width: 5px;
            height: 11px;
            border: solid white;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }
        .checkbox-label { color: #666; font-size: 1rem; }

        @media (max-width: 900px) {
            .illustration-side { display: none; }
            .form-side { width: 100%; padding: 0 30px; }
        }
    </style>
@endsection

@section('auth_body')

<div class="split-container">
    
    <!-- LEFT SIDE: ANIMATED SVG & BACKGROUND -->
    <div class="illustration-side">
        
        <!-- Moving Background Icons (FontAwesome) -->
        <i class="fas fa-book bg-icon icon-1"></i>
        <i class="fas fa-graduation-cap bg-icon icon-2"></i>
        <i class="fas fa-atom bg-icon icon-3"></i>
        <i class="fas fa-pencil-alt bg-icon icon-4"></i>

        <div class="vector-wrapper">
            <!-- 
                PURE SVG ILLUSTRATION (No External Dependencies) 
                This will never 404. It scales perfectly.
            -->
            <svg viewBox="0 0 500 400" xmlns="http://www.w3.org/2000/svg" class="svg-float">
                <defs>
                    <linearGradient id="grad1" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" style="stop-color:#ffffff;stop-opacity:0.2" />
                        <stop offset="100%" style="stop-color:#ffffff;stop-opacity:0" />
                    </linearGradient>
                </defs>
                
                <!-- Floating Elements (Books/Papers) -->
                <g class="svg-float-delayed">
                    <rect x="50" y="50" width="60" height="80" rx="5" fill="#fff" opacity="0.3" transform="rotate(-15 80 90)" />
                    <rect x="380" y="80" width="50" height="60" rx="5" fill="#fff" opacity="0.3" transform="rotate(20 405 110)" />
                    <circle cx="400" cy="300" r="15" fill="#FFD700" opacity="0.8" />
                    <circle cx="80" cy="280" r="10" fill="#FFD700" opacity="0.6" />
                </g>

                <!-- Student/Person Illustration (Abstract) -->
                <g transform="translate(100, 50)">
                    <!-- Shadow -->
                    <ellipse cx="150" cy="320" rx="120" ry="15" fill="#000" opacity="0.2" />
                    
                    <!-- Stack of Books -->
                    <rect x="50" y="280" width="200" height="40" rx="5" fill="#f1c40f" /> <!-- Yellow Book -->
                    <rect x="50" y="280" width="200" height="10" rx="2" fill="#f39c12" /> <!-- Spine -->
                    <rect x="60" y="240" width="180" height="40" rx="5" fill="#e74c3c" /> <!-- Red Book -->
                    <rect x="60" y="240" width="180" height="10" rx="2" fill="#c0392b" /> <!-- Spine -->
                    
                    <!-- Character Body -->
                    <path d="M150,240 C190,240 210,210 210,180 L210,140 C210,120 190,100 150,100 C110,100 90,120 90,140 L90,180 C90,210 110,240 150,240 Z" fill="#fff" />
                    <!-- Head -->
                    <circle cx="150" cy="80" r="45" fill="#ffccaa" /> 
                    <!-- Hair -->
                    <path d="M105,80 C105,40 130,20 150,20 C170,20 195,40 195,80" fill="#333" />
                    
                    <!-- Laptop -->
                    <path d="M70,200 L230,200 L210,260 L90,260 Z" fill="#bdc3c7" /> <!-- Base -->
                    <path d="M80,130 L220,130 L230,200 L70,200 Z" fill="#ecf0f1" /> <!-- Screen Back -->
                    <rect x="90" y="140" width="120" height="50" fill="#3498db" class="svg-pulse" /> <!-- Screen Glow -->
                </g>
            </svg>

            <div class="welcome-text">
                <h1>Student / Parent  Portal</h1>
                <p>Login to view your academic dashboard.</p>
            </div>
        </div>
    </div>

    <!-- RIGHT SIDE: FORM -->
    <div class="form-side">
        <div class="form-header">
            <h2>Welcome <span>Back!</span></h2>
            <p>Enter your credentials to access your account.</p>
        </div>

        <form action="{{ route('parent.login.submit') }}" method="post">
            @csrf

            <div class="custom-field">
                <input type="text" name="email" value="{{ old('email') }}" placeholder="Email or Username" required autofocus>
                <i class="fas fa-user field-icon"></i>
                @error('email')
                    <span class="error-msg">{{ $message }}</span>
                @enderror
            </div>

            <div class="custom-field">
                <input type="password" name="password" id="password" placeholder="Password" required>
                <i class="fas fa-lock field-icon"></i>
                <i class="fas fa-eye toggle-pass" onclick="togglePasswordVisibility()"></i>
                @error('password')
                    <span class="error-msg">{{ $message }}</span>
                @enderror
            </div>

            <label class="custom-checkbox">
                <input type="checkbox" name="remember" id="remember">
                <span class="checkmark"></span>
                <span class="checkbox-label">Remember Me</span>
            </label>

            <button type="submit" class="btn-login">
                LOG IN
            </button>
        </form>
    </div>

</div>

@stop

@section('auth_footer')
@stop

@push('js')
<script>
    function togglePasswordVisibility() {
        var passwordInput = document.getElementById("password");
        if (passwordInput.type === "password") {
            passwordInput.type = "text";
        } else {
            passwordInput.type = "password";
        }
    }
</script>
@endpush