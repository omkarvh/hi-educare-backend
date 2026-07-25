{{-- Guide content that syncs with active tab --}}
<div class="guide-content" id="guide-general">
    <p class="mb-1"><strong>Branding:</strong> Update the global name, footer text, and logos for the entire SaaS platform. These are visible on the landing page and superadmin panels.</p>
</div>
<div class="guide-content d-none" id="guide-payments">
    <p class="mb-1"><strong>Default Currency:</strong> Sets the currency for all subscription plans.</p>
    <p class="mb-0"><strong>Payment Mode:</strong> 'Sandbox' is for testing. 'Live' is for real payments. Keys are set in <a href="{{ route('superadmin.gateways.index') }}">Manage Gateways</a>.</p>
</div>
<div class="guide-content d-none" id="guide-subscriptions">
    <p class="mb-0"><strong>Renewals:</strong> Configure reminder intervals and grace periods for school subscriptions. Multi-channel adds SMS/WhatsApp on top of email.</p>
</div>
<div class="guide-content d-none" id="guide-dashboard">
    <p class="mb-0"><strong>Themes:</strong> Control which dashboard styles schools can choose. The default theme is auto-applied to newly created schools.</p>
</div>
<div class="guide-content d-none" id="guide-login">
    <p class="mb-1"><strong>Login Designs:</strong> Sets the design of the central login page on your main domain. Use <em>Live Preview</em> to see any design full-screen before saving.</p>
    <p class="mb-0"><strong>Per-school:</strong> Schools on custom domains have their own design, chosen in Schools &rarr; Edit.</p>
</div>
<div class="guide-content d-none" id="guide-registration">
    <p class="mb-0"><strong>Enable OTP Option:</strong> This master switch makes the OTP feature available for schools to use.</p>
</div>
<div class="guide-content d-none" id="guide-whatsapp">
    <p class="mb-0"><strong>Platform Gateway:</strong> Used for registration notifications and system alerts when a school hasn't configured their own gateway.</p>
</div>
<div class="guide-content d-none" id="guide-mail">
    <p class="mb-0"><strong>SMTP:</strong> Provide your SMTP credentials here to ensure the system can send emails for registrations, notifications, password resets, and OTPs.</p>
</div>
<div class="guide-content d-none" id="guide-fcm">
    <p class="mb-1"><strong>Step 1:</strong> Go to <a href="https://console.firebase.google.com" target="_blank">Firebase Console</a> and create/select a project.</p>
    <p class="mb-1"><strong>Step 2:</strong> Go to <strong>Project Settings → Service Accounts</strong> and generate a new private key.</p>
    <p class="mb-1"><strong>Step 3:</strong> Go to <strong>Your apps</strong>, add Android if needed, and copy the config values.</p>
    <p class="mb-1"><strong>Step 4:</strong> Enable push for each school in its own settings — the platform switch alone is not enough.</p>
    <p class="text-warning mb-2"><i class="fas fa-exclamation-triangle"></i> Keep the Service Account JSON secure.</p>
    <button type="button" class="btn btn-sm btn-outline-danger btn-block" data-toggle="modal" data-target="#fcmGuideModal">
        <i class="fas fa-book-open mr-1"></i> Open Full Setup Guide
    </button>
</div>
<div class="guide-content d-none" id="guide-telegram">
    <p class="mb-1"><strong>Step 1:</strong> Message <a href="https://t.me/BotFather" target="_blank">@BotFather</a> → <code>/newbot</code></p>
    <p class="mb-1"><strong>Step 2:</strong> Copy the <strong>Bot Token</strong>.</p>
    <p class="mb-1"><strong>Step 3:</strong> Get your Chat ID from <a href="https://t.me/userinfobot" target="_blank">@userinfobot</a>.</p>
    <p class="text-muted mb-0"><i class="fas fa-shield-alt"></i> Alerts: 🏫 registrations, 💰 payments, 🔑 logins, 📊 daily summary, ⚠️ expirations.</p>
</div>
