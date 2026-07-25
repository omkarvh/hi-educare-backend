{{-- One-time "what changed" notice for the academic-session scoping rollout
     (plan §8 Step 4 — users must be told why visible numbers shrank).
     Shown once per browser on school-panel pages while the feature flag is on;
     dismissal is stored in localStorage, no backend writes. Bump the KEY at
     the end of this file if the scoping behaviour changes again later. --}}
@if(config('features.academic_context') && request()->routeIs('school.*'))
    <div id="ac-scope-notice" class="alert alert-info alert-dismissible fade show mb-0 rounded-0 d-none" role="alert">
        <div class="d-flex align-items-start">
            <i class="fas fa-calendar-check mr-2 mt-1"></i>
            <div style="font-size: 14px;">
                <strong>New: academic-session scoping.</strong>
                Lists and dashboard numbers (students, exams, assessments, homework, notices…)
                now show the <em>selected academic session</em> only, so totals may look smaller than before — nothing was deleted.
                Use the session switcher in the top bar to view another year,
                the <em>"View all sessions"</em> button on lists to see everything,
                and note that money totals marked <em>"(All Years)"</em> still include every session.
            </div>
        </div>
        <button type="button" class="close" onclick="try{localStorage.setItem('ac-scope-notice-v1','1')}catch(e){};document.getElementById('ac-scope-notice').classList.add('d-none');" aria-label="Dismiss">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <script>
        (function () {
            try {
                if (!localStorage.getItem('ac-scope-notice-v1')) {
                    document.getElementById('ac-scope-notice').classList.remove('d-none');
                }
            } catch (e) { /* storage blocked — stay hidden rather than nag forever */ }
        })();
    </script>
@endif
