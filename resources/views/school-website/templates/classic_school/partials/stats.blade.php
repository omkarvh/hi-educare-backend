{{-- Classic School - Stats Section --}}
<section class="sw-section sw-section-alt" id="stats">
    <div class="container">
        <div class="row g-4">
            <div class="col-6 col-md-3">
                <div class="sw-stat-card">
                    <div class="sw-stat-number" data-target="{{ $stats['students'] ?? 0 }}">0</div>
                    <div class="sw-stat-label">Students</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sw-stat-card">
                    <div class="sw-stat-number" data-target="{{ $stats['staff'] ?? 0 }}">0</div>
                    <div class="sw-stat-label">Faculty Members</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sw-stat-card">
                    <div class="sw-stat-number" data-target="{{ $stats['classes'] ?? 0 }}">0</div>
                    <div class="sw-stat-label">Classes</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sw-stat-card">
                    <div class="sw-stat-number" data-target="{{ ($albums ?? collect())->count() }}">0</div>
                    <div class="sw-stat-label">Photo Albums</div>
                </div>
            </div>
        </div>
    </div>
</section>

@push('template_scripts_extra')
<script>
// Counter animation
const counters = document.querySelectorAll('.sw-stat-number');
const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            const el = entry.target;
            const target = parseInt(el.dataset.target);
            let current = 0;
            const increment = Math.ceil(target / 60);
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) { current = target; clearInterval(timer); }
                el.textContent = current.toLocaleString();
            }, 25);
            observer.unobserve(el);
        }
    });
}, { threshold: 0.5 });
counters.forEach(c => observer.observe(c));
</script>
@endpush
