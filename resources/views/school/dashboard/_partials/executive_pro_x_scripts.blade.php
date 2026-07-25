<script>
    window.aiDashboardConvId = null;

    function sendDashboardAI(message) {
        if (!message || message.trim() === '') return;
        localStorage.setItem('pending_full_ai_query', message);
        window.location.href = "{{ route('school.knowledge-base.chatbot.index') }}";
    }

    document.addEventListener('DOMContentLoaded', function() {
        const CSRF = '{{ csrf_token() }}';

        // 1. Clock
        const clockEl = document.getElementById('ep-clock');
        if (clockEl) {
            setInterval(() => {
                clockEl.textContent = new Date().toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
            }, 60000);
        }

        // 2. Quick-action client search
        const searchInput = document.getElementById('epGlobalSearch');
        const defaultView = document.getElementById('epRecommendedApps');
        const searchView = document.getElementById('epSearchResults');
        const searchGrid = document.getElementById('epSearchGrid');
        let actionDB = [];
        document.querySelectorAll('#epAllAppsGrid .ep-action-card').forEach(item => {
            let colorClass = Array.from(item.classList).find(c => c.startsWith('ac-')) || 'ac-blue';
            actionDB.push({
                name: item.getAttribute('data-name'),
                text: item.querySelector('.ep-ac-text').innerText,
                url: item.getAttribute('href'),
                route: item.getAttribute('data-route'),
                icon: item.querySelector('i').className,
                colorClass: colorClass
            });
        });
        if (searchInput) {
            searchInput.addEventListener('keyup', function(e) {
                const term = e.target.value.toLowerCase().trim();
                if (term.length > 0) {
                    defaultView.style.display = 'none';
                    searchView.style.display = 'block';
                    const results = actionDB.filter(a => a.name.includes(term) || a.text.toLowerCase().includes(term));
                    searchGrid.innerHTML = '';
                    if (results.length > 0) {
                        results.forEach(a => {
                            const aTag = document.createElement('a');
                            aTag.href = a.url;
                            aTag.className = `ep-action-card ${a.colorClass} track-usage`;
                            aTag.setAttribute('data-route', a.route);
                            aTag.innerHTML = `<div class="ep-ac-icon-wrap"><i class="${a.icon}"></i></div><span class="ep-ac-text">${a.text}</span>`;
                            aTag.addEventListener('click', trackAction);
                            searchGrid.appendChild(aTag);
                        });
                    } else {
                        searchGrid.innerHTML = `<div class="col-12 text-muted text-sm px-2">No actions found.</div>`;
                    }
                } else {
                    defaultView.style.display = 'block';
                    searchView.style.display = 'none';
                }
            });
        }

        // 3. Usage tracking
        function trackAction() {
            const route = this.getAttribute('data-route');
            if (!route) return;
            fetch('{{ route("school.dashboard.log-action") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ route_name: route })
            }).catch(() => {});
        }
        document.querySelectorAll('.track-usage').forEach(el => el.addEventListener('click', trackAction));

        // 4. Charts
        const financeCanvas = document.getElementById('epFinanceChart');
        if (financeCanvas && typeof Chart !== 'undefined') {
            const ctx = financeCanvas.getContext('2d');
            const dataLabels = @json($feeChartLabels ?? []);
            const dataValues = @json($feeChartData ?? []);
            let gradient = ctx.createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, 'rgba(99, 102, 241, 0.4)');
            gradient.addColorStop(1, 'rgba(99, 102, 241, 0.01)');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: (dataLabels.length > 0) ? dataLabels : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
                    datasets: [{
                        label: 'Income Collection',
                        data: (dataValues.length > 0) ? dataValues : [0, 0, 0, 0, 0],
                        borderColor: '#6366f1', backgroundColor: gradient, borderWidth: 2,
                        pointBackgroundColor: '#fff', pointBorderColor: '#6366f1', pointBorderWidth: 2,
                        pointRadius: 4, pointHoverRadius: 6, fill: true, tension: 0.3
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { cornerRadius: 8, padding: 10 } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#f0eeeb', borderDash: [5, 5] }, border: { display: false } },
                        x: { grid: { display: false }, border: { display: false }, ticks: { color: '#8b8685' } }
                    }
                }
            });
        }

        const attendanceCanvas = document.getElementById('epAttendanceChart');
        if (attendanceCanvas && typeof Chart !== 'undefined') {
            const ctxAtt = attendanceCanvas.getContext('2d');
            const attLabels = @json($attendanceChartLabels ?? []);
            const attValues = @json($attendanceChartData ?? []);
            let attGradient = ctxAtt.createLinearGradient(0, 0, 0, 300);
            attGradient.addColorStop(0, 'rgba(16, 185, 129, 0.8)');
            attGradient.addColorStop(1, 'rgba(16, 185, 129, 0.2)');
            new Chart(ctxAtt, {
                type: 'bar',
                data: {
                    labels: (attLabels.length > 0) ? attLabels : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
                    datasets: [{
                        label: 'Attendance %',
                        data: (attValues.length > 0) ? attValues : [0, 0, 0, 0, 0],
                        backgroundColor: attGradient,
                        borderRadius: 6,
                        barPercentage: 0.6
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { cornerRadius: 8, padding: 10, callbacks: { label: function(c){ return c.raw + '%'; } } } },
                    scales: {
                        y: { beginAtZero: true, max: 100, grid: { color: '#f0eeeb', borderDash: [5, 5] }, border: { display: false }, ticks: { callback: function(v){return v+'%'} } },
                        x: { grid: { display: false }, border: { display: false }, ticks: { color: '#8b8685' } }
                    }
                }
            });
        }

        const feeDonutCanvas = document.getElementById('epFeeDonut');
        if (feeDonutCanvas && typeof Chart !== 'undefined') {
            const donutData = @json($feeDonutData ?? ['paid' => 0, 'pending' => 0]);
            new Chart(feeDonutCanvas, {
                type: 'doughnut',
                data: {
                    labels: ['Paid', 'Pending'],
                    datasets: [{
                        data: [donutData.paid || 0, donutData.pending || 0],
                        backgroundColor: ['#10b981', '#f59e0b'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    cutout: '75%',
                    plugins: {
                        legend: { display: false },
                        tooltip: { cornerRadius: 8, padding: 10 }
                    }
                }
            });
        }

        // 5. Live data polling
        function pollLiveData() {
            fetch("{{ route('school.dashboard.realtime-stats') }}", { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.json())
            .then(data => {
                const badge = document.querySelector('.ep-card-header .ep-badge-live');
                if (badge) { badge.textContent = 'LIVE'; }
                const feeNode = document.getElementById('ep-live-fees');
                if (feeNode && data.fees_today) feeNode.textContent = data.fees_today;
                const attNode = document.getElementById('ep-live-attendance');
                if (attNode && data.attendance_percent !== undefined) attNode.textContent = data.attendance_percent + '%';
                
                // Update Snapshot panel
                const snapUsers = document.getElementById('snap-active-users');
                if (snapUsers && data.active_users !== undefined) snapUsers.textContent = data.active_users;
                const snapAtt = document.getElementById('snap-attendance');
                if (snapAtt && data.attendance_percent !== undefined) snapAtt.textContent = data.attendance_percent + '%';
                const snapFees = document.getElementById('snap-fees');
                if (snapFees && data.fees_today) snapFees.textContent = data.fees_today;

                const streamNode = document.getElementById('ep-log-stream');
                if (streamNode && data.logs && data.logs.length > 0) {
                    streamNode.innerHTML = '';
                    data.logs.forEach(log => {
                        const typeClass = log.type === 'success' ? 'ep-feed-success' : 'ep-feed-info';
                        streamNode.insertAdjacentHTML('beforeend', `<div class="ep-feed-item ${typeClass}"><div class="ep-feed-time">${log.time}</div><div class="ep-feed-msg">${log.msg}</div></div>`);
                    });
                } else if (streamNode) {
                    streamNode.innerHTML = '<div class="p-4 text-center text-muted text-sm">System idle. Waiting for events...</div>';
                }
            })
            .catch(() => {
                const badge = document.querySelector('.ep-card-header .ep-badge-live');
                if (badge) { badge.textContent = 'OFFLINE'; badge.classList.remove('blink-soft'); }
            });
        }
        setTimeout(pollLiveData, 500);
        setInterval(pollLiveData, 10000);

        // 6. Module Intelligence — lazy rich-card loading (server-rendered HTML)
        const STATS_URL = "{{ route('school.dashboard.module-stats') }}";
        function loadCard(card) {
            const body = card.querySelector('.epx-rc-body');
            if (!body || body.getAttribute('data-loaded') === '1') return;
            body.setAttribute('data-loaded', '1');
            const moduleKey = card.getAttribute('data-id') || card.getAttribute('data-module');
            fetch(`${STATS_URL}?module=${encodeURIComponent(moduleKey)}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(res => res.ok ? res.json() : Promise.reject(res))
                .then(data => { body.innerHTML = data.html || '<div class="epx-empty">No data available.</div>'; })
                .catch(() => {
                    body.setAttribute('data-loaded', '0'); // allow retry on next show
                    body.innerHTML = '<div class="epx-empty">Unavailable right now.</div>';
                });
        }
        const cards = Array.from(document.querySelectorAll('.epx-rich-card'));
        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver((entries, obs) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting && !entry.target.classList.contains('epx-hidden')) {
                        loadCard(entry.target);
                        obs.unobserve(entry.target);
                    }
                });
            }, { rootMargin: '150px' });
            cards.forEach(c => { if (!c.classList.contains('epx-hidden')) io.observe(c); });
        } else {
            cards.forEach(c => { if (!c.classList.contains('epx-hidden')) loadCard(c); });
        }

        // In-card tabs (delegated; scoped to the clicked card)
        document.addEventListener('click', function(e) {
            const tab = e.target.closest('.epx-tab');
            if (!tab) return;
            const card = tab.closest('.epx-rich-card');
            if (!card) return;
            const pane = tab.getAttribute('data-pane');
            card.querySelectorAll('.epx-tab').forEach(t => t.classList.toggle('active', t === tab));
            card.querySelectorAll('.epx-pane').forEach(p => p.classList.toggle('active', p.getAttribute('data-pane') === pane));
        });

        // 7. Customize mode (reorder per section + hide), persisted
        const dash = document.querySelector('.epx-dashboard');
        const grids = [document.getElementById('epxUniversalGrid')].filter(Boolean);
        const custBtn = document.getElementById('epxCustomizeBtn');
        const saveBtn = document.getElementById('epxSavePrefs');
        const toolbar = document.querySelector('.epx-cust-toolbar');
        const emptyNote = document.querySelector('.epx-empty-note');
        const allItems = () => Array.from(document.querySelectorAll('#epxUniversalGrid > .epx-item'));
        let sortables = [];

        // Apply saved unified order on load
        const savedUnifiedOrder = @json($unifiedOrder ?? []);
        const uGrid = document.getElementById('epxUniversalGrid');
        if (savedUnifiedOrder.length && uGrid) {
            const byId = {};
            uGrid.querySelectorAll(':scope > .epx-item').forEach(el => { byId[el.getAttribute('data-id')] = el; });
            savedUnifiedOrder.forEach(id => { if (byId[id]) uGrid.appendChild(byId[id]); });
        }

        function refreshEmptyNote() {
            if (!emptyNote) return;
            const anyVisible = allItems().some(c => !c.classList.contains('epx-hidden') && !c.classList.contains('epx-widget-hidden'));
            emptyNote.style.display = anyVisible ? 'none' : 'block';
        }
        refreshEmptyNote();

        if (custBtn) {
            custBtn.addEventListener('click', function() {
                const entering = !dash.classList.contains('epx-customizing');
                dash.classList.toggle('epx-customizing', entering);
                if (toolbar) toolbar.style.display = entering ? 'flex' : 'none';
                custBtn.querySelector('.epx-cust-label').textContent = entering ? 'Customizing…' : 'Customize';
                if (entering && !sortables.length && typeof Sortable !== 'undefined' && grids.length) {
                    sortables = grids.map(g => Sortable.create(g, {
                        handle: '.epx-drag-handle, .epx-wg-handle',
                        draggable: '.epx-item',
                        group: 'universal-items',
                        animation: 150,
                        ghostClass: 'epx-sortable-ghost',
                        forceFallback: true,
                        fallbackClass: 'epx-sortable-fallback',
                        fallbackOnBody: true,
                        swapThreshold: 0.65
                    }));
                }
            });
        }

        // Hide / show toggle — module cards and lower widgets (delegated)
        document.addEventListener('click', function(e) {
            const cardBtn = e.target.closest('.epx-toggle-btn');
            if (cardBtn) {
                const card = cardBtn.closest('.epx-rich-card');
                if (!card) return;
                const nowHidden = !card.classList.contains('epx-hidden');
                card.classList.toggle('epx-hidden', nowHidden);
                cardBtn.querySelector('i').className = 'fas ' + (nowHidden ? 'fa-eye' : 'fa-eye-slash');
                if (!nowHidden) loadCard(card);
                return;
            }
            const wgBtn = e.target.closest('.epx-wg-toggle');
            if (wgBtn) {
                const wg = wgBtn.closest('.epx-widget');
                if (!wg) return;
                const nowHidden = !wg.classList.contains('epx-widget-hidden');
                wg.classList.toggle('epx-widget-hidden', nowHidden);
                wgBtn.querySelector('i').className = 'fas ' + (nowHidden ? 'fa-eye' : 'fa-eye-slash');
            }
        });

        if (saveBtn) {
            saveBtn.addEventListener('click', function() {
                const ordered = allItems();
                const unified_order = ordered.map(c => c.getAttribute('data-id'));
                const unified_hidden = ordered.filter(c => c.classList.contains('epx-hidden') || c.classList.contains('epx-widget-hidden')).map(c => c.getAttribute('data-id'));
                saveBtn.disabled = true;
                fetch('{{ route("school.dashboard.preferences") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({ unified_order, unified_hidden })
                })
                .then(res => res.json())
                .then(() => {
                    dash.classList.remove('epx-customizing');
                    if (toolbar) toolbar.style.display = 'none';
                    custBtn.querySelector('.epx-cust-label').textContent = 'Customize';
                    refreshEmptyNote();
                })
                .catch(() => {})
                .finally(() => { saveBtn.disabled = false; });
            });
        }
    });
</script>
