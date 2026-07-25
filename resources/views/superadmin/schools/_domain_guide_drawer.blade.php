{{--
    Custom Domain Setup Guide — slide-in drawer (right side).
    Opened via any element with [data-sdg-open]. Code snippets substitute the
    live value of the #custom_domain input (fallback: school.example.com).
--}}
@php
    // Best-effort hints for the DNS records; the superadmin swaps in the real
    // public IP when the app runs behind a proxy / local dev.
    $sdgIp   = request()->server('SERVER_ADDR') ?: 'YOUR_SERVER_IP';
    if (in_array($sdgIp, ['127.0.0.1', '::1'], true)) { $sdgIp = 'YOUR_SERVER_IP'; }
    $sdgHost = parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost();
@endphp

<div class="sdg-overlay" id="sdg-overlay"></div>
<aside class="sdg-drawer" id="sdg-drawer" role="dialog" aria-modal="true" aria-labelledby="sdg-title">
    <div class="sdg-head">
        <div class="d-flex align-items-center" style="gap:12px;">
            <span class="sdg-head-ico"><i class="fas fa-globe"></i></span>
            <div>
                <h4 id="sdg-title" class="sdg-head-title">Custom Domain Setup Guide</h4>
                <p class="sdg-head-sub">Everything needed to put this school on <span class="sdg-domain">school.example.com</span></p>
            </div>
        </div>
        <button type="button" class="sdg-close" id="sdg-close" aria-label="Close guide"><i class="fas fa-times"></i></button>
    </div>

    <div class="sdg-steps">
        <span class="sdg-flow"><b>1</b> DNS</span><i class="fas fa-chevron-right"></i>
        <span class="sdg-flow"><b>2</b> Web server</span><i class="fas fa-chevron-right"></i>
        <span class="sdg-flow"><b>3</b> SSL</span><i class="fas fa-chevron-right"></i>
        <span class="sdg-flow"><b>4</b> Set status <span class="sce-chip sce-chip-green ml-1">Active</span></span>
    </div>

    <div class="sdg-body">
        <div class="sdg-tabs" role="tablist">
            <button type="button" class="sdg-tab active" data-pane="dns"><i class="fas fa-network-wired mr-1"></i> DNS Records</button>
            <button type="button" class="sdg-tab" data-pane="nginx"><i class="fas fa-server mr-1"></i> Nginx</button>
            <button type="button" class="sdg-tab" data-pane="apache"><i class="fas fa-feather-alt mr-1"></i> Apache</button>
            <button type="button" class="sdg-tab" data-pane="wildcard"><i class="fas fa-asterisk mr-1"></i> Wildcard</button>
            <button type="button" class="sdg-tab" data-pane="shared"><i class="fas fa-cloud mr-1"></i> Shared Hosting</button>
            <button type="button" class="sdg-tab" data-pane="ssl"><i class="fas fa-lock mr-1"></i> SSL / HTTPS</button>
        </div>

        {{-- ============ DNS ============ --}}
        <div class="sdg-pane active" data-pane="dns">
            <p class="sdg-p">The school (or you) must point the domain at this server from their domain registrar's DNS panel (GoDaddy, Namecheap, Cloudflare, etc.). Add <b>one</b> of these records:</p>

            <div class="sdg-kv-head">Option A — root or subdomain via A record (recommended)</div>
            <div class="sdg-kv">
                <div><span class="sdg-kv-label">Type</span><code>A</code></div>
                <div><span class="sdg-kv-label">Host / Name</span><code class="sdg-domain-host">@</code></div>
                <div class="sdg-kv-copy"><span class="sdg-kv-label">Value</span><code>{{ $sdgIp }}</code>
                    <button type="button" class="sdg-copy-mini" data-copy="{{ $sdgIp }}" title="Copy"><i class="far fa-copy"></i></button>
                </div>
            </div>

            <div class="sdg-kv-head">Option B — subdomain via CNAME</div>
            <div class="sdg-kv">
                <div><span class="sdg-kv-label">Type</span><code>CNAME</code></div>
                <div><span class="sdg-kv-label">Host / Name</span><code>portal</code> <small class="text-muted">(the subdomain part)</small></div>
                <div class="sdg-kv-copy"><span class="sdg-kv-label">Value</span><code>{{ $sdgHost }}</code>
                    <button type="button" class="sdg-copy-mini" data-copy="{{ $sdgHost }}" title="Copy"><i class="far fa-copy"></i></button>
                </div>
            </div>

            @if($sdgIp === 'YOUR_SERVER_IP')
            <div class="sdg-note"><i class="fas fa-info-circle mr-1"></i> Replace <b>YOUR_SERVER_IP</b> with this server's public IPv4 address (run <code>curl ifconfig.me</code> on the server).</div>
            @endif

            <div class="sdg-note"><i class="far fa-clock mr-1"></i> DNS propagation usually takes 5–30 minutes but can take up to 48 hours. Verify with:</div>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>nslookup <span class="sdg-domain">school.example.com</span></pre></div>
            <p class="sdg-p">When it returns this server's IP, move to the <b>Web server</b> tab (or <b>Shared Hosting</b> if on cPanel).</p>
        </div>

        {{-- ============ NGINX ============ --}}
        <div class="sdg-pane" data-pane="nginx">
            <div class="sdg-note sdg-note-green"><i class="fas fa-magic mr-1"></i> <b>Catch-all shortcut:</b> if this app's Nginx server block uses <code>server_name _;</code> (default catch-all), the domain works as soon as DNS points here — skip to the <b>SSL</b> tab.</div>
            <p class="sdg-p">Otherwise, either add the domain to the existing server block:</p>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>server_name {{ $sdgHost }} <span class="sdg-domain">school.example.com</span>;</pre></div>
            <p class="sdg-p">…or create a dedicated vhost <code>/etc/nginx/sites-available/<span class="sdg-domain">school.example.com</span></code>. <b>Block order matters</b> — see the numbered comments:</p>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>server {
    listen 80;
    server_name <span class="sdg-domain">school.example.com</span>;

    root /var/www/school-erp/public;   # same root as the main app
    index index.php;

    # 1. CRITICAL: private media (student documents, certificates, ID cards)
    #    is served through Laravel with signed URLs — it must NEVER be treated
    #    as a static file. ^~ makes this win over the regex cache rule below.
    location ^~ /media/private/ {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # 2. Main Laravel routing
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # 3. Static file caching — must come AFTER the private-media exclusion
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 30d;
        access_log off;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }
}</pre></div>
            <div class="sdg-note"><i class="fas fa-exclamation-triangle mr-1"></i> <b>Panel-managed servers (aaPanel, CyberPanel, Forge):</b> the panel's default config already contains an image-caching regex rule. If the <code>location ^~ /media/private/</code> block is missing (or placed below it), private files — student documents, certificates, ID cards — return <b>404</b> because Nginx looks for a physical file in <code>public/</code> and never reaches Laravel. Add block #1 <b>above</b> the static rules in the panel's vhost file.</div>
            <p class="sdg-p">Running <b>Laravel Octane</b>? Proxy that block to the Octane port instead:</p>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>location ^~ /media/private/ {
    proxy_pass http://127.0.0.1:8000;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
}</pre></div>
            <p class="sdg-p">Enable and reload:</p>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>sudo ln -s /etc/nginx/sites-available/<span class="sdg-domain">school.example.com</span> /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx</pre></div>
        </div>

        {{-- ============ APACHE ============ --}}
        <div class="sdg-pane" data-pane="apache">
            <p class="sdg-p">Simplest: add a <code>ServerAlias</code> to the app's existing VirtualHost:</p>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>ServerAlias <span class="sdg-domain">school.example.com</span></pre></div>
            <p class="sdg-p">Or a dedicated vhost <code>/etc/apache2/sites-available/<span class="sdg-domain">school.example.com</span>.conf</code>:</p>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>&lt;VirtualHost *:80&gt;
    ServerName <span class="sdg-domain">school.example.com</span>
    DocumentRoot /var/www/school-erp/public

    &lt;Directory /var/www/school-erp/public&gt;
        AllowOverride All
        Require all granted
    &lt;/Directory&gt;
&lt;/VirtualHost&gt;</pre></div>
            <p class="sdg-p">Enable and reload:</p>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>sudo a2ensite <span class="sdg-domain">school.example.com</span>.conf
sudo systemctl reload apache2</pre></div>
            <div class="sdg-note"><i class="fas fa-exclamation-triangle mr-1"></i> <b>Private media on Apache:</b> if caching modules (<code>mod_expires</code>, <code>mod_cache</code>) or custom rules intercept image/PDF extensions before <code>mod_rewrite</code>, private files (student documents, certificates, ID cards) return <b>404</b>. Force them through Laravel with this rule at the <b>top</b> of <code>public/.htaccess</code>:</div>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>&lt;IfModule mod_rewrite.c&gt;
    RewriteEngine On

    # CRITICAL: force private media through Laravel (before all other rules)
    RewriteCond %{REQUEST_URI} ^/media/private/
    RewriteRule ^ index.php [L]

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
&lt;/IfModule&gt;</pre></div>
        </div>

        {{-- ============ WILDCARD ============ --}}
        <div class="sdg-pane" data-pane="wildcard">
            <p class="sdg-p">To give <b>every school its own subdomain</b> of your platform domain (e.g. <code>school1.{{ $sdgHost }}</code>, <code>school2.{{ $sdgHost }}</code>) without touching DNS per school:</p>
            <div class="sdg-kv-head">1 &nbsp;One wildcard DNS record on <code>{{ $sdgHost }}</code></div>
            <div class="sdg-kv">
                <div><span class="sdg-kv-label">Type</span><code>A</code></div>
                <div><span class="sdg-kv-label">Host / Name</span><code>*</code></div>
                <div class="sdg-kv-copy"><span class="sdg-kv-label">Value</span><code>{{ $sdgIp }}</code>
                    <button type="button" class="sdg-copy-mini" data-copy="{{ $sdgIp }}" title="Copy"><i class="far fa-copy"></i></button>
                </div>
            </div>
            <div class="sdg-kv-head">2 &nbsp;Wildcard server name (Nginx)</div>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>server_name {{ $sdgHost }} *.{{ $sdgHost }};</pre></div>
            <div class="sdg-kv-head">3 &nbsp;Wildcard SSL (requires a DNS-01 challenge)</div>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>sudo certbot certonly --manual --preferred-challenges dns \
  -d "{{ $sdgHost }}" -d "*.{{ $sdgHost }}"</pre></div>
            <div class="sdg-note"><i class="fas fa-info-circle mr-1"></i> Certbot will ask you to add a <code>_acme-challenge</code> TXT record. If your DNS is on Cloudflare, use the <code>certbot-dns-cloudflare</code> plugin to automate renewal.</div>
            <p class="sdg-p">Then set each school's custom domain to <code>theirname.{{ $sdgHost }}</code> — no per-school DNS or SSL needed.</p>
        </div>

        {{-- ============ SHARED HOSTING ============ --}}
        <div class="sdg-pane" data-pane="shared">
            <p class="sdg-p">On shared hosting (cPanel / hPanel), there's no server config to edit — you attach the domain to the account instead:</p>
            <ol class="sdg-ol">
                <li>In <b>cPanel</b>, open <b>Domains → Aliases</b> (older cPanel: "Parked Domains") or <b>Domains → Create a New Domain</b>.</li>
                <li>Add <b><span class="sdg-domain">school.example.com</span></b> and point its <b>Document Root</b> to the same folder as this app (the <code>public</code> directory).</li>
                <li>Make sure the school added the DNS records from the <b>DNS Records</b> tab first, or cPanel will refuse to attach the domain.</li>
                <li>Run <b>SSL/TLS Status → AutoSSL</b> so the new domain gets a free certificate.</li>
            </ol>
            <div class="sdg-note"><i class="fas fa-info-circle mr-1"></i> Some hosts require domain ownership verification before adding an alias — the school may need to complete that on their registrar.</div>
        </div>

        {{-- ============ SSL ============ --}}
        <div class="sdg-pane" data-pane="ssl">
            <p class="sdg-p">Once DNS resolves to this server, issue a free Let's Encrypt certificate (auto-configures the web server and HTTP→HTTPS redirect):</p>
            <div class="sdg-kv-head">Nginx</div>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>sudo certbot --nginx -d <span class="sdg-domain">school.example.com</span></pre></div>
            <div class="sdg-kv-head">Apache</div>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>sudo certbot --apache -d <span class="sdg-domain">school.example.com</span></pre></div>
            <div class="sdg-kv-head">Verify auto-renewal</div>
            <div class="sdg-code"><button type="button" class="sdg-copy" title="Copy"><i class="far fa-copy"></i></button><pre>sudo certbot renew --dry-run</pre></div>
            <div class="sdg-note sdg-note-green"><i class="fas fa-flag-checkered mr-1"></i> <b>Final step:</b> load <code>https://<span class="sdg-domain">school.example.com</span></code> in a browser — you should see this school's branded login. Also open a page with a student photo or document to confirm <b>private media</b> loads (if it 404s, revisit the private-media rule in the Nginx/Apache tab). Then set <b>Domain Status</b> to <b>Active (Live)</b> and save.</div>
        </div>
    </div>
</aside>

<style>
    .sdg-overlay {
        position: fixed; inset: 0; background: rgba(15,23,42,.45); z-index: 1050;
        opacity: 0; pointer-events: none; transition: opacity .2s ease;
    }
    .sdg-overlay.open { opacity: 1; pointer-events: auto; }
    .sdg-drawer {
        position: fixed; top: 0; right: 0; bottom: 0; width: min(620px, 96vw);
        background: #fff; z-index: 1051; display: flex; flex-direction: column;
        transform: translateX(105%); transition: transform .25s ease;
        box-shadow: -12px 0 40px rgba(15,23,42,.18);
    }
    .sdg-drawer.open { transform: none; }
    .sdg-head {
        display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
        padding: 16px 20px; border-bottom: 1px solid #f3f4f6;
        background: linear-gradient(135deg, var(--tpl-primary-soft), #faf5ff);
    }
    .sdg-head-ico {
        flex-shrink: 0; width: 38px; height: 38px; border-radius: 10px;
        background: linear-gradient(135deg, var(--tpl-primary-2), #8b5cf6); color: #fff;
        display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;
        box-shadow: 0 4px 10px color-mix(in srgb, var(--tpl-primary-2) 30%, transparent);
    }
    .sdg-head-title { font-size: 1rem; font-weight: 700; color: #111827; margin: 0; }
    .sdg-head-sub { font-size: .76rem; color: #6b7280; margin: 2px 0 0; }
    .sdg-head-sub .sdg-domain { color: var(--tpl-primary); font-weight: 600; }
    .sdg-close {
        flex-shrink: 0; width: 30px; height: 30px; border-radius: 8px; border: none;
        background: rgba(255,255,255,.7); color: #6b7280; cursor: pointer;
        transition: background-color .15s ease, color .15s ease;
    }
    .sdg-close:hover { background: #fff; color: #111827; }
    .sdg-steps {
        display: flex; align-items: center; flex-wrap: wrap; gap: 8px;
        padding: 10px 20px; border-bottom: 1px solid #f3f4f6; background: #fafafa;
        font-size: .74rem; color: #6b7280;
    }
    .sdg-steps > i { font-size: .6rem; color: #d1d5db; }
    .sdg-flow { display: inline-flex; align-items: center; gap: 6px; font-weight: 600; color: #4b5563; }
    .sdg-flow b {
        width: 18px; height: 18px; border-radius: 999px; background: var(--tpl-primary-soft); color: var(--tpl-primary);
        font-size: 10.5px; display: inline-flex; align-items: center; justify-content: center;
    }
    .sdg-body { flex: 1; overflow-y: auto; padding: 16px 20px 24px; }
    .sdg-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px; }
    .sdg-tab {
        border: 1px solid #e5e7eb; background: #fff; color: #4b5563; cursor: pointer;
        border-radius: 999px; padding: 6px 13px; font-size: .76rem; font-weight: 600;
        transition: all .15s ease;
    }
    .sdg-tab:hover { border-color: var(--tpl-primary-border); color: var(--tpl-primary); }
    .sdg-tab.active { background: linear-gradient(135deg, var(--tpl-primary-2), var(--tpl-primary)); border-color: transparent; color: #fff; box-shadow: 0 2px 8px color-mix(in srgb, var(--tpl-primary) 30%, transparent); }
    .sdg-pane { display: none; }
    .sdg-pane.active { display: block; animation: sdgFade .18s ease; }
    @keyframes sdgFade { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: none; } }
    .sdg-p { font-size: .82rem; color: #374151; line-height: 1.55; }
    .sdg-p code, .sdg-note code, .sdg-ol code { background: #f3f4f6; color: var(--tpl-primary); border-radius: 4px; padding: 1px 5px; font-size: .76rem; }
    .sdg-kv-head {
        font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em;
        color: #6b7280; margin: 14px 0 6px;
    }
    .sdg-kv {
        display: grid; grid-template-columns: auto auto 1fr; gap: 8px 18px; align-items: center;
        background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 10px; padding: 10px 14px;
        font-size: .8rem;
    }
    @media (max-width: 520px) { .sdg-kv { grid-template-columns: 1fr; gap: 6px; } }
    .sdg-kv-label { display: block; font-size: .64rem; font-weight: 700; text-transform: uppercase; color: #9ca3af; letter-spacing: .04em; }
    .sdg-kv code { background: #fff; border: 1px solid #e5e7eb; border-radius: 5px; padding: 2px 7px; color: #111827; font-size: .78rem; }
    .sdg-kv-copy { display: flex; align-items: flex-end; gap: 6px; flex-wrap: wrap; }
    .sdg-kv-copy .sdg-kv-label { width: 100%; }
    .sdg-copy-mini {
        border: 1px solid #e5e7eb; background: #fff; color: #6b7280; border-radius: 5px;
        font-size: .7rem; padding: 2px 7px; cursor: pointer; transition: all .15s ease;
    }
    .sdg-copy-mini:hover { color: var(--tpl-primary); border-color: var(--tpl-primary-border); }
    .sdg-note {
        font-size: .76rem; color: #92400e; background: #fffbeb; border: 1px solid #fde68a;
        border-radius: 8px; padding: 8px 12px; margin: 12px 0; line-height: 1.5;
    }
    .sdg-note-green { color: #065f46; background: #ecfdf5; border-color: #a7f3d0; }
    .sdg-code {
        position: relative; background: #0f172a; border-radius: 10px;
        margin: 8px 0 14px; overflow: hidden;
    }
    .sdg-code pre {
        margin: 0; padding: 13px 46px 13px 15px; color: #e2e8f0;
        font-size: .74rem; line-height: 1.6; overflow-x: auto;
        font-family: SFMono-Regular, Menlo, Consolas, monospace; white-space: pre;
    }
    .sdg-code .sdg-domain { color: #7dd3fc; font-weight: 600; }
    .sdg-copy {
        position: absolute; top: 8px; right: 8px; border: 1px solid #334155;
        background: #1e293b; color: #94a3b8; border-radius: 6px; font-size: .72rem;
        padding: 3px 8px; cursor: pointer; transition: all .15s ease; z-index: 2;
    }
    .sdg-copy:hover { color: #e2e8f0; border-color: #475569; }
    .sdg-copy.copied { color: #34d399; border-color: #065f46; }
    .sdg-ol { font-size: .82rem; color: #374151; line-height: 1.7; padding-left: 20px; }
    .sdg-ol li { margin-bottom: 6px; }
</style>

<script>
(function () {
    var drawer  = document.getElementById('sdg-drawer');
    var overlay = document.getElementById('sdg-overlay');

    function syncDomain() {
        var input = document.getElementById('custom_domain');
        var val = (input && input.value.trim()) || 'school.example.com';
        document.querySelectorAll('.sdg-domain').forEach(function (el) { el.textContent = val; });
        // "@" host only applies to root domains; subdomains use their own label.
        var parts = val.split('.');
        var isSub = parts.length > 2 && parts[0] !== 'www';
        document.querySelectorAll('.sdg-domain-host').forEach(function (el) {
            el.textContent = isSub ? parts[0] : '@';
        });
    }

    function openDrawer() {
        syncDomain();
        drawer.classList.add('open');
        overlay.classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function closeDrawer() {
        drawer.classList.remove('open');
        overlay.classList.remove('open');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-sdg-open]').forEach(function (btn) {
        btn.addEventListener('click', function (e) { e.preventDefault(); openDrawer(); });
    });
    document.getElementById('sdg-close').addEventListener('click', closeDrawer);
    overlay.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer.classList.contains('open')) closeDrawer();
    });

    // Tabs
    drawer.querySelectorAll('.sdg-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            drawer.querySelectorAll('.sdg-tab').forEach(function (t) { t.classList.remove('active'); });
            drawer.querySelectorAll('.sdg-pane').forEach(function (p) { p.classList.remove('active'); });
            tab.classList.add('active');
            drawer.querySelector('.sdg-pane[data-pane="' + tab.dataset.pane + '"]').classList.add('active');
        });
    });

    // Copy buttons
    function copyText(text, btn) {
        function done() {
            var prev = btn.innerHTML;
            btn.classList.add('copied');
            btn.innerHTML = '<i class="fas fa-check"></i>';
            setTimeout(function () { btn.classList.remove('copied'); btn.innerHTML = prev; }, 1400);
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
        } else {
            var ta = document.createElement('textarea');
            ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); done(); } catch (e) {}
            document.body.removeChild(ta);
        }
    }
    drawer.querySelectorAll('.sdg-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var pre = btn.parentElement.querySelector('pre');
            if (pre) copyText(pre.textContent, btn);
        });
    });
    drawer.querySelectorAll('.sdg-copy-mini').forEach(function (btn) {
        btn.addEventListener('click', function () { copyText(btn.dataset.copy, btn); });
    });
})();
</script>
