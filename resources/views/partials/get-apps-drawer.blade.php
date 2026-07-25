{{--
    "Get the Apps" drawer — shell.
    Injected by vendor/adminlte/page.blade.php for superadmin/school panel
    users when at least one app is downloadable for their audience.

    Opens from the topnav download icon (a `#get-apps` menu item added in
    BuildMenuListener) or any element with [data-apps-open] / href="#get-apps".
    Content (the app cards) is lazy-loaded from route('get-apps.drawer') on
    first open. Namespaced `pw-apps-*` to avoid colliding with the settings
    hub (`pw-hub-*`) and gateway (`gwd-*`) drawers.
--}}

{{-- Critical hidden-state CSS — MUST precede the markup. The full stylesheet is
     below the markup; during a streaming render the browser can paint the drawer
     before reaching it, flashing the whole drawer as page content. These rules
     mirror the closed-state values in the main block below. --}}
<style>
    .pw-apps-overlay{position:fixed;inset:0;opacity:0;pointer-events:none;z-index:1050;}
    .pw-apps{position:fixed;top:0;right:0;bottom:0;width:520px;max-width:96vw;transform:translateX(102%);z-index:1051;overflow:hidden;}
</style>

<div id="pwAppsOverlay" class="pw-apps-overlay"></div>

<aside id="pwAppsDrawer" class="pw-apps" aria-hidden="true"
       data-content-url="{{ route('get-apps.drawer') }}">

    <header class="pw-apps-head">
        <div class="pw-apps-brand">
            <span class="pw-apps-brand-ico"><i class="fas fa-mobile-alt"></i></span>
            <div>
                <h4>Get the Apps</h4>
                <span class="pw-apps-brand-sub">Install on your phone or PC</span>
            </div>
        </div>
        <button type="button" class="pw-apps-close" data-apps-close aria-label="Close">&times;</button>
    </header>

    <div class="pw-apps-body" id="pwAppsBody">
        <div class="pw-apps-skel">
            <div class="pw-apps-skel-card"></div>
            <div class="pw-apps-skel-card"></div>
        </div>
    </div>
</aside>

<style>
    :root{ --pwa-line:#e5eaf1; --pwa-ink:#1e2a3a; --pwa-mut:#6b7a90; --pwa-primary:#2f7fe0; }

    .pw-apps-overlay{position:fixed;inset:0;background:rgba(15,23,42,.45);opacity:0;pointer-events:none;
                     transition:opacity .22s;z-index:1050;backdrop-filter:blur(2px);}
    .pw-apps-overlay.open{opacity:1;pointer-events:auto;}

    .pw-apps{position:fixed;top:0;right:0;bottom:0;width:520px;max-width:96vw;background:#f7f9fc;z-index:1051;
             transform:translateX(102%);transition:transform .26s cubic-bezier(.4,0,.2,1);
             display:flex;flex-direction:column;box-shadow:-12px 0 40px rgba(15,23,42,.18);}
    .pw-apps.open{transform:none;}

    .pw-apps-head{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;
                  background:#fff;border-bottom:1px solid var(--pwa-line);}
    .pw-apps-brand{display:flex;align-items:center;gap:12px;}
    .pw-apps-brand h4{margin:0;font-size:17px;font-weight:700;color:var(--pwa-ink);}
    .pw-apps-brand-sub{font-size:12px;color:var(--pwa-mut);}
    .pw-apps-brand-ico{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;
                       background:linear-gradient(135deg,#eaf2fe,#eeecfd);color:var(--pwa-primary);font-size:17px;}
    .pw-apps-close{background:none;border:none;font-size:26px;line-height:1;color:var(--pwa-mut);cursor:pointer;padding:2px 8px;}
    .pw-apps-close:hover{color:var(--pwa-ink);}

    .pw-apps-body{flex:1;overflow-y:auto;padding:18px;}

    /* Cards (markup comes from the lazy-loaded content partial) */
    .pw-apps-card{background:#fff;border:1px solid var(--pwa-line);border-radius:14px;padding:16px;margin-bottom:14px;
                  box-shadow:0 2px 10px rgba(20,30,50,.04);}
    .pw-apps-card-head{display:flex;align-items:center;gap:12px;margin-bottom:4px;}
    .pw-apps-logo{width:44px;height:44px;border-radius:11px;object-fit:contain;background:#f2f6fc;padding:5px;flex:0 0 44px;}
    .pw-apps-logo-fa{width:44px;height:44px;border-radius:11px;display:flex;align-items:center;justify-content:center;
                     background:#f2f6fc;color:var(--pwa-primary);font-size:19px;flex:0 0 44px;}
    .pw-apps-card-head h5{margin:0;font-size:15px;font-weight:700;color:var(--pwa-ink);}
    .pw-apps-card-head .pw-apps-ver{font-size:12px;color:var(--pwa-mut);}
    .pw-apps-blurb{font-size:12.5px;color:var(--pwa-mut);margin:6px 0 10px;}
    .pw-apps-notes{font-size:12px;color:var(--pwa-mut);background:#f7f9fc;border-radius:8px;padding:7px 10px;margin-bottom:10px;}

    .pw-apps-row{display:flex;gap:14px;align-items:center;}
    .pw-apps-actions{flex:1;display:flex;flex-direction:column;gap:8px;min-width:0;}
    .pw-apps-btn{display:flex;align-items:center;justify-content:center;gap:8px;border-radius:9px;padding:8px 12px;
                 font-size:13px;font-weight:600;text-decoration:none !important;border:1px solid transparent;transition:filter .12s;}
    .pw-apps-btn:hover{filter:brightness(.94);}
    .pw-apps-btn-apk{background:var(--pwa-primary);color:#fff !important;}
    .pw-apps-btn-exe{background:#0e7490;color:#fff !important;}
    .pw-apps-btn-play{background:#101418;color:#fff !important;}
    .pw-apps-btn-ios{background:#000;color:#fff !important;}
    .pw-apps-btn small{font-weight:400;opacity:.8;}

    .pw-apps-qr{flex:0 0 auto;text-align:center;}
    .pw-apps-qr svg{width:106px;height:106px;border:1px solid var(--pwa-line);border-radius:10px;padding:6px;background:#fff;}
    .pw-apps-qr-label{display:block;font-size:10.5px;color:var(--pwa-mut);margin-top:4px;max-width:110px;}

    .pw-apps-empty{text-align:center;color:var(--pwa-mut);padding:40px 10px;font-size:13.5px;}
    .pw-apps-empty i{font-size:30px;display:block;margin-bottom:10px;opacity:.4;}

    .pw-apps-skel-card{height:150px;border-radius:14px;background:linear-gradient(90deg,#eef1f6 25%,#f6f8fb 37%,#eef1f6 63%);
                       background-size:400% 100%;animation:pwAppsShimmer 1.3s infinite;margin-bottom:14px;}
    @keyframes pwAppsShimmer{0%{background-position:100% 0;}100%{background-position:0 0;}}

    /* Topnav launcher icon (menu item added in BuildMenuListener) */
    .nav-link.pw-apps-navicon{
        font-size:0 !important;padding:0 !important;margin:0 6px;cursor:pointer;
        display:flex !important;align-items:center;justify-content:center;align-self:center;
        width:34px;height:34px;border-radius:50%;position:relative;
        background:linear-gradient(135deg,#e7f7ef,#eaf2fe);
    }
    .nav-link.pw-apps-navicon i{font-size:16px !important;line-height:1;color:#12925e;transition:transform .3s;}
    .nav-link.pw-apps-navicon:hover{background:linear-gradient(135deg,#d8f1e4,#dbe9ff);}
    .nav-link.pw-apps-navicon:hover i{transform:translateY(2px);}

    /* Desktop-only in the admin panels: the topbar is crowded on small
       screens and the QR handoff makes no sense on the phone itself.
       The parent portal opts back in with -mobile (a parent on their phone
       installs the app directly). */
    @media (max-width: 991.98px){
        .nav-link.pw-apps-navicon:not(.pw-apps-navicon-mobile){display:none !important;}
    }

    @media (max-width: 575.98px){
        .pw-apps{width:100vw;max-width:100vw;}
        .pw-apps-row{flex-direction:column;}
        .pw-apps-qr{display:none;}
    }
</style>

<script>
(function(){
    var drawer  = document.getElementById('pwAppsDrawer');
    if (!drawer) return;
    var overlay = document.getElementById('pwAppsOverlay'),
        body    = document.getElementById('pwAppsBody'),
        loaded  = false;

    function open(){
        drawer.classList.add('open'); overlay.classList.add('open');
        drawer.setAttribute('aria-hidden','false');
        if (!loaded){
            loaded = true;
            fetch(drawer.getAttribute('data-content-url'), { headers: { 'X-Requested-With':'XMLHttpRequest' } })
                .then(function(r){ if(!r.ok) throw new Error(r.status); return r.text(); })
                .then(function(html){ body.innerHTML = html; })
                .catch(function(){
                    loaded = false;
                    body.innerHTML = '<div class="pw-apps-empty"><i class="fas fa-plug"></i>Could not load the app list. Close and try again.</div>';
                });
        }
    }
    function close(){
        drawer.classList.remove('open'); overlay.classList.remove('open');
        drawer.setAttribute('aria-hidden','true');
        if (location.hash === '#get-apps'){ history.replaceState(null,'',location.pathname+location.search); }
    }

    document.addEventListener('click', function(e){
        var t = e.target.closest('[data-apps-open], a[href="#get-apps"]');
        if (t){ e.preventDefault(); history.replaceState(null,'','#get-apps'); open(); return; }
        if (e.target.closest('[data-apps-close]') || e.target === overlay){ close(); }
    });
    document.addEventListener('keydown', function(e){
        if (e.key === 'Escape' && drawer.classList.contains('open')) close();
    });
    window.addEventListener('hashchange', function(){ if (location.hash === '#get-apps') open(); });
    if (location.hash === '#get-apps') open();
})();
</script>
