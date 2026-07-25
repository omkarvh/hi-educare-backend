<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>School Directory - {{ config('app.name', 'School ERP') }}</title>

    <!-- Google Fonts (Same as Welcome Page) -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    
    <!-- Bootstrap 5 CSS -->
    <link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.min.css') }}" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}" />

    <!-- Custom Pro Styles (Merged) -->
    <style>
        body { font-family: 'Instrument Sans', sans-serif; background-color: #ffffff; color: #444; }
        
        /* Navbar Matching Welcome Page */
        .navbar { background-color: #fff !important; box-shadow: 0 2px 10px rgba(0,0,0,.05); padding: 1rem 0; }
        .navbar-brand { font-weight: 700; font-size: 1.5rem; }
        .nav-link { font-weight: 500; color: #444; }
        .nav-link:hover, .nav-link.active { color: #0d6efd; }

        /* Directory Specific Hero */
        .directory-hero { background-color: #f8f9fa; padding: 80px 0 100px; text-align: center; position: relative; }
        .section-title { font-weight: 700; font-size: 2.5rem; margin-bottom: 15px; color: #212529; }
        .section-subtitle { font-size: 1.1rem; color: #6c757d; max-width: 600px; margin: 0 auto; }

        /* Floating Search Box */
        .search-box-wrapper { margin-top: -50px; position: relative; z-index: 10; margin-bottom: 60px; }
        .search-box { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 15px 40px rgba(0,0,0,0.08); border: 1px solid rgba(0,0,0,0.02); }
        .form-control-lg { border-radius: 8px; font-size: 1rem; padding: 12px 20px; border: 1px solid #dee2e6; }
        .form-control-lg:focus { box-shadow: 0 0 0 4px rgba(13,110,253,0.1); border-color: #0d6efd; }
        .btn-search { padding: 12px 30px; font-weight: 600; border-radius: 8px; }

        /* School Cards */
        .school-card { border: 1px solid #f0f0f0; border-radius: 12px; transition: all 0.3s ease; background: white; height: 100%; overflow: hidden; box-shadow: 0 2px 15px rgba(0,0,0,0.03); }
        .school-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.08); border-color: #e9ecef; }
        
        .school-logo-wrapper { height: 160px; display: flex; align-items: center; justify-content: center; background-color: #fff; border-bottom: 1px solid #f8f9fa; padding: 20px; position: relative; }
        .school-logo { max-height: 100px; max-width: 120px; object-fit: contain; transition: transform 0.3s; }
        .school-card:hover .school-logo { transform: scale(1.05); }
        
        .card-body { padding: 25px; }
        .school-title { font-weight: 700; font-size: 1.25rem; margin-bottom: 15px; color: #212529; }
        
        .school-meta { font-size: 0.95rem; color: #6c757d; margin-bottom: 8px; display: flex; align-items: center; }
        .school-meta i { width: 24px; color: #0d6efd; text-align: center; margin-right: 8px; }
        
        .btn-apply { background-color: #0d6efd; color: white; width: 100%; padding: 12px; border-radius: 8px; font-weight: 600; margin-top: 20px; border: none; transition: 0.2s; }
        .btn-apply:hover { background-color: #0b5ed7; color: white; }

        /* Footer Matching Welcome Page */
        .footer { background-color: #212529; color: #adb5bd; padding: 60px 0 20px 0; margin-top: 80px; }
        .footer p { margin-bottom: 0; }
    </style>
</head>
<body class="antialiased">

    <!-- Header / Navbar -->
    <header class="sticky-top">
        <nav class="navbar navbar-expand-lg navbar-light bg-white">
            <div class="container">
                <a class="navbar-brand" href="{{ url('/') }}">{{ config('app.name', 'Projectworlds School SaaS') }}</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    {{-- DYNAMIC MENU --}}
                    <ul class="navbar-nav mx-auto">
                        @foreach($menuItems->where('is_button', false) as $item)
                            <li class="nav-item">
                                <a class="nav-link {{ request()->url() == url($item->url) ? 'active' : '' }}" 
                                   href="{{ url($item->url) }}" 
                                   target="{{ $item->target ?? '_self' }}">
                                   {{ $item->title }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="d-flex align-items-center">
                        @foreach($menuItems->where('is_button', true) as $item)
                            <a href="{{ url($item->url) }}" class="btn btn-primary me-2">{{ $item->title }}</a>
                        @endforeach
                        @auth
                            <a href="{{ url('/dashboard') }}" class="btn btn-outline-primary">Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-outline-primary px-4">Log in</a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <!-- Hero Section -->
        <section class="directory-hero">
            <div class="container">
                <h1 class="section-title">Participating Schools</h1>
                <p class="section-subtitle">Browse our premium network of educational institutions and apply for admission instantly online.</p>
            </div>
        </section>

        <!-- Search Box -->
        <div class="container search-box-wrapper">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="search-box">
                        <form action="{{ route('public.schools.index') }}" method="GET">
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <input type="text" name="search" class="form-control form-control-lg" placeholder="Search by School Name or ID..." value="{{ request('search') }}">
                                </div>
                                <div class="col-md-5">
                                    <input type="text" name="location" class="form-control form-control-lg" placeholder="Search by City or Address..." value="{{ request('location') }}">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary btn-lg w-100 btn-search">
                                        <i class="fas fa-search me-2"></i> Find
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- School List -->
        <div class="container pb-5">
            <div class="row g-4">
                @forelse($schools as $school)
                <div class="col-md-6 col-lg-4">
                    <div class="school-card">
                        <div class="school-logo-wrapper">
                            @if($school->logo)
                                <img src="{{ $school->logo_url }}" alt="{{ $school->name }}" class="school-logo">
                            @else
                                <div class="text-secondary opacity-25"><i class="fas fa-university fa-4x"></i></div>
                            @endif
                        </div>
                        <div class="card-body">
                            <h5 class="school-title text-truncate" title="{{ $school->name }}">{{ $school->name }}</h5>
                            
                            <div class="school-meta text-truncate">
                                <i class="fas fa-map-marker-alt"></i> {{ $school->address ?? 'Address not available' }}
                            </div>
                            <div class="school-meta">
                                <i class="fas fa-phone"></i> {{ $school->phone ?? 'N/A' }}
                            </div>
                            <div class="school-meta text-truncate">
                                <i class="fas fa-envelope"></i> {{ $school->email }}
                            </div>

                            <a href="{{ route('public.admission.show', $school->slug) }}" class="btn btn-apply">
                                <i class="fas fa-pen-nib me-2"></i> Apply for Admission
                            </a>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-12 text-center py-5">
                    <div class="text-muted mb-3 opacity-50"><i class="fas fa-search fa-4x"></i></div>
                    <h3 class="fw-bold text-secondary">No schools found.</h3>
                    <p class="text-muted">Try adjusting your search criteria or clear filters.</p>
                    <a href="{{ route('public.schools.index') }}" class="btn btn-outline-secondary mt-2">Clear Filters</a>
                </div>
                @endforelse
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-5">
                {{ $schools->links() }} 
                {{-- Ensure your AppServiceProvider uses Bootstrap 5 pagination --}}
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container text-center">
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.bundle.min.js') }}"></script>
</body>
</html>