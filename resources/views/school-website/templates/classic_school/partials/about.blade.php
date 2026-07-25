{{-- Classic School - About Section --}}
<section class="sw-section" id="about">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <h6 class="sw-text-primary fw-bold text-uppercase ls-1 mb-2">About Our School</h6>
                <h2 class="sw-section-title">{{ $school->name }}</h2>
                @if($config->about_content)
                    <div class="sw-about-content">{!! nl2br(e($config->about_content)) !!}</div>
                @else
                    <p class="sw-about-content">
                        Welcome to {{ $school->name }}. We are committed to providing quality education
                        and holistic development for every student. Our dedicated faculty and modern
                        infrastructure create an environment where students can excel academically
                        and grow as responsible individuals.
                    </p>
                @endif

                <div class="mt-4 d-flex flex-wrap gap-3">
                    @if($school->school_code)
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-id-badge sw-text-primary"></i>
                        <span class="fw-600">Code: {{ $school->school_code }}</span>
                    </div>
                    @endif
                    @if($school->affiliated_by)
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-certificate sw-text-primary"></i>
                        <span class="fw-600">{{ $school->affiliated_by }}</span>
                    </div>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="row g-3">
                    @if($school->principal_name)
                    <div class="col-12">
                        <div class="sw-card p-4 text-center">
                            <div class="mb-3">
                                <i class="fas fa-user-tie fa-2x sw-text-primary"></i>
                            </div>
                            <h6 class="fw-bold">{{ $school->principal_name }}</h6>
                            <p class="sw-text-muted mb-0 small">Principal</p>
                        </div>
                    </div>
                    @endif
                    <div class="col-6">
                        <div class="sw-card p-3 text-center">
                            <i class="fas fa-user-graduate fa-lg sw-text-primary mb-2"></i>
                            <h5 class="fw-bold mb-0">{{ $stats['students'] ?? '—' }}</h5>
                            <small class="sw-text-muted">Students</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="sw-card p-3 text-center">
                            <i class="fas fa-chalkboard-teacher fa-lg sw-text-primary mb-2"></i>
                            <h5 class="fw-bold mb-0">{{ $stats['staff'] ?? '—' }}</h5>
                            <small class="sw-text-muted">Staff Members</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
