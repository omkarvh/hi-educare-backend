<style>
/* Hide the Google translate toolbar completely */
.goog-te-banner-frame.skiptranslate, 
.goog-te-banner-frame,
#goog-gt-tt,
.VIpgJd-Zvi9od-aZ2wEe-wOHMyf,
.VIpgJd-Zvi9od-aZ2wEe-wOHMyf-ti6hGc,
iframe.skiptranslate {
    display: none !important;
}

body {
    top: 0 !important; /* Google pushes body down by 40px — fix it */
}

.goog-te-gadget {
    display: none !important;
}

/* Hide the translated text dotted underlines */
.goog-text-highlight {
    background: none !important;
    box-shadow: none !important;
}
</style>

<!-- Language Switcher Dropdown -->
<li class="nav-item dropdown d-none d-md-block">
    <a class="nav-link dropdown-toggle" data-toggle="dropdown" href="#" aria-expanded="false">
        <i class="fas fa-globe"></i>
        <span id="current-lang">English</span>
    </a>
    <div class="dropdown-menu dropdown-menu-right">
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('en')">🇬🇧 English</a>
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('hi')">🇮🇳 Hindi</a>
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('mr')">महाराष्ट्र Marathi</a>
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('gu')">ગુજરાત Gujarati</a>
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('ta')">தமிழ் Tamil</a>
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('te')">తెలుగు Telugu</a>
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('bn')">বাংলা Bengali</a>
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('pa')">ਪੰਜਾਬੀ Punjabi</a>
        <div class="dropdown-divider"></div>
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('sw')">🇰🇪 Swahili</a>
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('ha')">🇳🇬 Hausa</a>
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('yo')">🇳🇬 Yoruba</a>
        <a class="dropdown-item" href="javascript:void(0)" onclick="switchLang('ig')">🇳🇬 Igbo</a>
    </div>
</li>

<!-- Hidden Google widget (engine only) -->
<div id="google_translate_element" style="display:none;"></div>

<script>
// Initialize Google Translate silently
function googleTranslateElementInit() {
    new google.translate.TranslateElement({
        pageLanguage: 'en',
        autoDisplay: false, // KEY — stops it auto-showing the bar
        layout: google.translate.TranslateElement.InlineLayout.SIMPLE
    }, 'google_translate_element');
}

// Custom language switcher logic
function switchLang(langCode) {
    if (langCode === 'en') {
        // Aggressively clear the cookie across ALL domain levels (handles subdomains perfectly)
        var hostParts = window.location.hostname.split('.');
        var paths = ['/', window.location.pathname];

        for (var i = 0; i < hostParts.length; i++) {
            var domain = hostParts.slice(i).join('.');
            paths.forEach(function(p) {
                document.cookie = "googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=" + p + "; domain=" + domain;
                document.cookie = "googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=" + p + "; domain=." + domain;
                document.cookie = "googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=" + p + ";";
            });
        }

        // Also try to trigger Google's native restore if the widget is active
        var gtSelect = document.querySelector('.goog-te-combo');
        if (gtSelect) {
            gtSelect.value = '';
            gtSelect.dispatchEvent(new Event('change'));
        }

        // Force a hard reload from the server (bypassing cache) to guarantee English
        setTimeout(function() {
            window.location.href = window.location.href.split('#')[0];
        }, 150);
        return;
    }

    // 1. Update cookie that Google Translate reads
    var date = new Date();
    date.setTime(date.getTime() + (30 * 24 * 60 * 60 * 1000)); // 30 days
    var expires = "expires=" + date.toUTCString();
    
    // Set Google's translation cookie on root path
    document.cookie = "googtrans=/en/" + langCode + "; " + expires + "; path=/";
    
    // Set on domain as well to be safe
    document.cookie = "googtrans=/en/" + langCode + "; " + expires + "; path=/; domain=" + window.location.hostname;
    
    // Only set dot-domain cookie if not on localhost (IP addresses break cookie domains)
    if (window.location.hostname !== '127.0.0.1' && window.location.hostname !== 'localhost') {
        document.cookie = "googtrans=/en/" + langCode + "; " + expires + "; path=/; domain=." + window.location.hostname;
    }
    
    // 2. Update navbar label immediately
    var labels = {
        'en': 'English', 'hi': 'Hindi', 'mr': 'Marathi',
        'gu': 'Gujarati', 'ta': 'Tamil', 'te': 'Telugu',
        'bn': 'Bengali', 'pa': 'Punjabi',
        'sw': 'Swahili', 'ha': 'Hausa', 'yo': 'Yoruba', 'ig': 'Igbo'
    };
    var el = document.getElementById('current-lang');
    if (el) el.textContent = labels[langCode];
    
    // 3. Trigger Google Translate dynamically without reload
    var gtSelect = document.querySelector('.goog-te-combo');
    if (gtSelect) {
        gtSelect.value = langCode;
        gtSelect.dispatchEvent(new Event('change'));
    } else {
        // Fallback if the Google Translate widget hasn't fully initialized yet
        window.location.reload();
    }
}

// On page load
document.addEventListener('DOMContentLoaded', function() {
    // Restore saved language label from cookie
    var match = document.cookie.match(/googtrans=\/en\/([a-z]+)/);
    if (match) {
        var labels = {
            'en': 'English', 'hi': 'Hindi', 'mr': 'Marathi',
            'gu': 'Gujarati', 'ta': 'Tamil', 'te': 'Telugu',
            'bn': 'Bengali', 'pa': 'Punjabi',
            'sw': 'Swahili', 'ha': 'Hausa', 'yo': 'Yoruba', 'ig': 'Igbo'
        };
        var el = document.getElementById('current-lang');
        if (el && labels[match[1]]) {
            el.textContent = labels[match[1]];
        }
        
        // Dynamically load native, beautiful fonts for the selected language
        var langFonts = {
            'hi': 'Noto Sans Devanagari',
            'mr': 'Noto Sans Devanagari',
            'bn': 'Noto Sans Bengali',
            'ta': 'Noto Sans Tamil',
            'te': 'Noto Sans Telugu',
            'gu': 'Noto Sans Gujarati',
            'pa': 'Noto Sans Gurmukhi'
        };
        
        if (langFonts[match[1]]) {
            var fontName = langFonts[match[1]];
            
            // Load the Google Font
            var link = document.createElement('link');
            link.href = 'https://fonts.googleapis.com/css2?family=' + fontName.replace(/ /g, '+') + ':wght@400;500;600;700&display=swap';
            link.rel = 'stylesheet';
            document.head.appendChild(link);
            
            // Apply it globally
            var style = document.createElement('style');
            style.innerHTML = 'body, h1, h2, h3, h4, h5, h6, p, a, div, span, button, input, select, textarea, .nav-link, .brand-text { font-family: "' + fontName + '", "Source Sans Pro", sans-serif !important; }';
            document.head.appendChild(style);
        }
    }

    // Load Google Translate Script Asynchronously to absolutely prevent render blocking/flicker
    setTimeout(function() {
        var script = document.createElement('script');
        script.type = 'text/javascript';
        script.src = '//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
        script.async = true;
        document.body.appendChild(script);
    }, 50);
});
</script>
