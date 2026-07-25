{{-- Full Firebase / FCM setup guide — opened from the Push Notifications tab. --}}
<div class="modal fade" id="fcmGuideModal" tabindex="-1" role="dialog" aria-labelledby="fcmGuideModalLabel">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title text-white" id="fcmGuideModalLabel">
                    <i class="fas fa-bell mr-1"></i> Firebase Push Notifications — Complete Setup Guide
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>

            <div class="modal-body fcm-guide">

                {{-- How it works --}}
                <div class="fg-card fg-intro">
                    <h6 class="fg-h"><i class="fas fa-lightbulb mr-1"></i> Read this first — how this platform handles Firebase</h6>
                    <p class="mb-2">You create <strong>one Firebase project for the whole platform</strong>, not one per school. The credentials you enter on this page are used for every school that has push enabled.</p>
                    <p class="mb-2"><strong>The apps do not ship with a <code>google-services.json</code>.</strong> Instead, the mobile app receives the Firebase config from this page <em>at login</em>, over the API, and initialises Firebase at runtime.</p>
                    <div class="fg-good">
                        <i class="fas fa-check-circle mr-1"></i>
                        <strong>What this means for you:</strong> changing these values does <strong>not</strong> require rebuilding or re-publishing the app. Users pick up new config the next time they log in.
                    </div>
                </div>

                {{-- Flow --}}
                <div class="fg-card">
                    <h6 class="fg-h"><i class="fas fa-project-diagram mr-1"></i> The five minutes, end to end</h6>
                    <div class="fg-flow">
                        <div class="fg-step"><span class="fg-n">1</span><div class="fg-t">Create Firebase project</div></div>
                        <div class="fg-ar"><i class="fas fa-arrow-right"></i></div>
                        <div class="fg-step"><span class="fg-n">2</span><div class="fg-t">Register Android app</div><div class="fg-d">package name</div></div>
                        <div class="fg-ar"><i class="fas fa-arrow-right"></i></div>
                        <div class="fg-step"><span class="fg-n">3</span><div class="fg-t">Enable FCM v1 API</div></div>
                        <div class="fg-ar"><i class="fas fa-arrow-right"></i></div>
                        <div class="fg-step"><span class="fg-n">4</span><div class="fg-t">Service account JSON</div><div class="fg-d">upload here</div></div>
                        <div class="fg-ar"><i class="fas fa-arrow-right"></i></div>
                        <div class="fg-step"><span class="fg-n">5</span><div class="fg-t">Copy 4 config values</div></div>
                        <div class="fg-ar"><i class="fas fa-arrow-right"></i></div>
                        <div class="fg-step fg-step-ok"><span class="fg-n">6</span><div class="fg-t">Enable per school</div><div class="fg-d">easy to forget</div></div>
                    </div>
                </div>

                {{-- Step 1 --}}
                <div class="fg-card">
                    <h6 class="fg-h"><span class="fg-num">1</span> Create the Firebase project</h6>
                    <ol class="fg-ol">
                        <li>Go to <a href="https://console.firebase.google.com" target="_blank" rel="noopener">console.firebase.google.com</a> and sign in with a Google account. <strong>Use a company account, not a personal one</strong> — whoever owns this account owns your push notifications.</li>
                        <li>Click <strong>Add project</strong>, give it a name (e.g. <code>my-school-erp</code>), and continue.</li>
                        <li>Google Analytics is <strong>optional</strong> — push notifications work without it. Skip it unless you want analytics.</li>
                        <li>Wait for provisioning, then click <strong>Continue</strong>.</li>
                    </ol>
                    <div class="fg-note"><i class="fas fa-info-circle mr-1"></i> The free <strong>Spark</strong> plan is enough. FCM push notifications are free with no message quota.</div>
                </div>

                {{-- Step 2 --}}
                <div class="fg-card">
                    <h6 class="fg-h"><span class="fg-num">2</span> Register the Android app (this is where the package name matters)</h6>
                    <p>In the project, click the <strong>Android icon</strong> (or <strong>Project Settings → General → Your apps → Add app → Android</strong>).</p>
                    <p class="mb-2">The <strong>Android package name</strong> must match the app exactly. These are the package names for this platform's apps:</p>
                    <table class="fg-table mb-3">
                        <thead><tr><th>App</th><th>Android package name</th><th>Push support</th></tr></thead>
                        <tbody>
                            <tr>
                                <td><strong>Parent app</strong></td>
                                <td><code>com.projectworlds.school_erp_parent_app</code></td>
                                <td><span class="fg-pill fg-pill-ok">Implemented</span></td>
                            </tr>
                            <tr>
                                <td>Staff app</td>
                                <td><code>com.projectworlds.school_erp_staff_app</code></td>
                                <td><span class="fg-pill fg-pill-off">Not yet</span></td>
                            </tr>
                            <tr>
                                <td>Driver app</td>
                                <td><code>com.projectworlds.driver_app</code></td>
                                <td><span class="fg-pill fg-pill-off">Not yet</span></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="fg-warn">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <strong>Register the parent app.</strong> This page holds a <strong>single App ID</strong>, and push notifications are currently implemented in the <strong>parent app only</strong>. The staff and driver apps do not yet receive push. Use the parent app's package name above.
                    </div>
                    <ul class="fg-ul mt-3 mb-0">
                        <li><strong>App nickname</strong> and <strong>SHA-1</strong> are optional — SHA-1 is only needed for Google Sign-In and Dynamic Links, not for push.</li>
                        <li>Firebase will offer you a <strong>google-services.json</strong> download. <strong>You do not need it.</strong> Click through — this platform delivers the config over the API instead. Just don't close the wizard before finishing.</li>
                        <li>If you later publish the app under a different package name, register that one too and update the App ID here.</li>
                    </ul>
                </div>

                {{-- Step 3 --}}
                <div class="fg-card">
                    <h6 class="fg-h"><span class="fg-num">3</span> Enable the Firebase Cloud Messaging API (V1)</h6>
                    <p>This platform uses the <strong>FCM HTTP v1 API</strong>. On some projects it is not switched on by default, and this is the single most common reason a correct-looking setup sends nothing.</p>
                    <ol class="fg-ol mb-0">
                        <li>Go to <strong>Project Settings → Cloud Messaging</strong>.</li>
                        <li>Find <strong>Firebase Cloud Messaging API (V1)</strong>. If it shows <strong>Enabled</strong>, you're done.</li>
                        <li>If it's disabled, use the three-dot menu → <strong>Manage API in Google Cloud Console</strong> → <strong>Enable</strong>.</li>
                        <li>Give it a minute to propagate before testing.</li>
                    </ol>
                    <div class="fg-note mt-3"><i class="fas fa-info-circle mr-1"></i> The old <strong>legacy server key</strong> is <em>not</em> used by this platform and is being retired by Google. If a tutorial tells you to copy a "Server key", you're reading outdated instructions — ignore it.</div>
                </div>

                {{-- Step 4 --}}
                <div class="fg-card">
                    <h6 class="fg-h"><span class="fg-num">4</span> Generate and upload the Service Account JSON</h6>
                    <p>This is the server credential that lets the backend send messages. It is <strong>not</strong> the same as the client config in step 5.</p>
                    <ol class="fg-ol">
                        <li>Go to <strong>Project Settings → Service Accounts</strong>.</li>
                        <li>Click <strong>Generate new private key</strong>, then confirm. A <code>.json</code> file downloads immediately.</li>
                        <li>Come back to this page and upload it under <strong>Service Account JSON File</strong>, then <strong>Save FCM Settings</strong>.</li>
                        <li>You should see a green <strong>Configured</strong> badge with your project ID.</li>
                    </ol>
                    <div class="fg-danger">
                        <i class="fas fa-shield-alt mr-1"></i>
                        <strong>Treat this file like a password.</strong> It contains a private key that can send notifications to every user of your platform. Don't email it, don't commit it to git, and delete your local copy once uploaded. If it ever leaks, generate a new key in Firebase — the old one stops working.
                    </div>
                    <p class="mb-0 mt-3 text-muted small">The file must contain <code>project_id</code>, <code>client_email</code> and <code>private_key</code>. If you upload the wrong JSON (for example a client config), saving will appear to work but sending will silently fail.</p>
                </div>

                {{-- Step 5 --}}
                <div class="fg-card">
                    <h6 class="fg-h"><span class="fg-num">5</span> Copy the four client config values</h6>
                    <p>Go to <strong>Project Settings → General → Your apps</strong>, select your Android app, and look at the config block. Map the values like this:</p>
                    <table class="fg-table">
                        <thead><tr><th>Field on this page</th><th>Firebase name</th><th>Looks like</th></tr></thead>
                        <tbody>
                            <tr><td><strong>API Key</strong> <span class="fg-req">required</span></td><td>Web API Key / <code>apiKey</code></td><td><code>AIzaSy…</code></td></tr>
                            <tr><td><strong>App ID</strong> <span class="fg-req">required</span></td><td>App ID / <code>appId</code></td><td><code>1:123456789:android:abc123…</code></td></tr>
                            <tr><td><strong>Project ID</strong> <span class="fg-req">required</span></td><td>Project ID / <code>projectId</code></td><td><code>my-school-erp</code></td></tr>
                            <tr><td><strong>Messaging Sender ID</strong> <span class="fg-req">required</span></td><td>Sender ID / <code>messagingSenderId</code></td><td><code>123456789</code></td></tr>
                            <tr><td><strong>Storage Bucket</strong> <span class="text-muted small">optional</span></td><td><code>storageBucket</code></td><td><code>my-school-erp.appspot.com</code></td></tr>
                        </tbody>
                    </table>
                    <div class="fg-warn mb-0">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <strong>The App ID must be the <code>:android:</code> one.</strong> If you also registered a Web app, its App ID contains <code>:web:</code> and will not deliver to the mobile app. Check the middle segment before pasting.
                    </div>
                </div>

                {{-- Step 6 --}}
                <div class="fg-card fg-card-accent">
                    <h6 class="fg-h"><span class="fg-num">6</span> Turn it on — both switches</h6>
                    <p>Push delivery requires <strong>two</strong> switches to be on. Missing the second one is the most frequent support ticket.</p>
                    <div class="fg-flow mb-3">
                        <div class="fg-step"><div class="fg-t"><i class="fas fa-toggle-on mr-1"></i> Platform switch</div><div class="fg-d">"Enable FCM Platform-Wide" on this page</div></div>
                        <div class="fg-ar"><i class="fas fa-plus"></i></div>
                        <div class="fg-step fg-step-ok"><div class="fg-t"><i class="fas fa-school mr-1"></i> Per-school switch</div><div class="fg-d">each school's own settings</div></div>
                        <div class="fg-ar"><i class="fas fa-equals"></i></div>
                        <div class="fg-step"><div class="fg-t"><i class="fas fa-bell mr-1"></i> Push works</div></div>
                    </div>
                    <p class="mb-0">A school with push disabled receives <strong>no Firebase config at login at all</strong>, so its app never even registers a device token. If one school works and another doesn't, check that school's switch first — the platform config is fine.</p>
                </div>

                {{-- Verify --}}
                <div class="fg-card">
                    <h6 class="fg-h"><i class="fas fa-vial mr-1"></i> Verify it works</h6>
                    <ol class="fg-ol mb-0">
                        <li>Make sure the school you're testing has push enabled.</li>
                        <li>Log <strong>out and back in</strong> on the parent app — config is delivered at login, and the device token is registered right after.</li>
                        <li>Accept the notification permission prompt (Android 13+ and iOS both ask).</li>
                        <li>Grab the device token from the app's debug log — it logs <code>[FCM] Obtained token</code> on startup.</li>
                        <li>Use <strong>Test Push</strong> on this page, paste the token, and send.</li>
                    </ol>
                </div>

                {{-- Troubleshooting --}}
                <div class="fg-card">
                    <h6 class="fg-h"><i class="fas fa-stethoscope mr-1"></i> Troubleshooting — symptom to cause</h6>
                    <table class="fg-table">
                        <thead><tr><th style="width:34%">Symptom</th><th>Most likely cause &amp; fix</th></tr></thead>
                        <tbody>
                            <tr>
                                <td>Saved everything, still nothing arrives</td>
                                <td>The <strong>per-school switch</strong> is off, or <strong>FCM v1 API</strong> isn't enabled (step 3). Check both before anything else.</td>
                            </tr>
                            <tr>
                                <td>Changes don't seem to take effect</td>
                                <td>Configuration status is cached for <strong>5 minutes</strong> and the Google auth token for <strong>55 minutes</strong>. Wait, or clear the application cache, then retest.</td>
                            </tr>
                            <tr>
                                <td>Works for one school, not another</td>
                                <td>Per-school switch. Platform settings are shared, so it is never the cause of a single-school failure.</td>
                            </tr>
                            <tr>
                                <td>Worked before, stopped suddenly</td>
                                <td>Someone generated a new private key in Firebase (which revokes the old one), or the service account was deleted. Upload a fresh JSON.</td>
                            </tr>
                            <tr>
                                <td>One user gets nothing, others fine</td>
                                <td>Their token was invalidated — app reinstalled, data cleared, or logged out. Invalid tokens are deactivated automatically. Have them log out and back in.</td>
                            </tr>
                            <tr>
                                <td>Test Push says sent, phone shows nothing</td>
                                <td>Notification permission denied at the OS level, battery optimisation killing the app, or an <code>:web:</code> App ID instead of <code>:android:</code>. Check app notification settings on the device.</td>
                            </tr>
                            <tr>
                                <td>No device token in the logs at all</td>
                                <td>The app never received config — the school switch was off at login time. Toggle it on, then log out and back in.</td>
                            </tr>
                            <tr>
                                <td>Nothing on iPhones, Android fine</td>
                                <td>iOS additionally requires an <strong>APNs authentication key</strong> uploaded in <strong>Firebase → Project Settings → Cloud Messaging → Apple app configuration</strong>, plus a paid Apple Developer account. Android needs none of this.</td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="text-muted small mb-0 mt-2">Every send is logged. Search the application log for <code>[FCM]</code> to see per-token results and the exact Google error code.</p>
                </div>

                {{-- Reference --}}
                <div class="fg-card mb-0">
                    <h6 class="fg-h"><i class="fas fa-link mr-1"></i> Quick reference</h6>
                    <table class="fg-table mb-0">
                        <tbody>
                            <tr><td style="width:38%"><strong>Firebase Console</strong></td><td><a href="https://console.firebase.google.com" target="_blank" rel="noopener">console.firebase.google.com</a></td></tr>
                            <tr><td><strong>Service account key</strong></td><td>Project Settings → Service Accounts → Generate new private key</td></tr>
                            <tr><td><strong>Client config values</strong></td><td>Project Settings → General → Your apps → Config</td></tr>
                            <tr><td><strong>Enable v1 API</strong></td><td>Project Settings → Cloud Messaging → Firebase Cloud Messaging API (V1)</td></tr>
                            <tr><td><strong>APNs key (iOS only)</strong></td><td>Project Settings → Cloud Messaging → Apple app configuration</td></tr>
                            <tr><td><strong>Cost</strong></td><td>Free — the Spark plan covers unlimited FCM messages</td></tr>
                        </tbody>
                    </table>
                </div>

            </div>

            <div class="modal-footer">
                <span class="text-muted small mr-auto"><i class="fas fa-print mr-1"></i> Tip: use your browser's print to save this as a PDF for your support team.</span>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Inline (not @push('css')): this partial is included from within the page's
     content section, by which point the layout has already yielded its head CSS. --}}
<style>
    .fcm-guide { font-size: 0.9rem; color: #334155; max-height: 74vh; overflow-y: auto; }
    .fcm-guide .fg-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px 18px; margin-bottom: 16px; }
    .fcm-guide .fg-card-accent { border-color: #fbbf24; background: #fffdf5; }
    .fcm-guide .fg-intro { background: #f8fafc; }
    .fcm-guide .fg-h { font-weight: 700; color: #0f172a; font-size: 0.98rem; margin-bottom: 12px; }
    .fcm-guide .fg-num { display: inline-flex; width: 24px; height: 24px; border-radius: 50%; background: #dc3545; color: #fff; align-items: center; justify-content: center; font-size: 0.78rem; margin-right: 8px; }
    .fcm-guide .fg-ol, .fcm-guide .fg-ul { padding-left: 20px; margin-bottom: 0; }
    .fcm-guide .fg-ol li, .fcm-guide .fg-ul li { margin-bottom: 7px; }
    .fcm-guide code { background: #f1f5f9; color: #be123c; padding: 1px 5px; border-radius: 4px; font-size: 0.84rem; word-break: break-all; }
    .fcm-guide .fg-table { width: 100%; font-size: 0.86rem; border: 1px solid #e2e8f0; border-radius: 6px; }
    .fcm-guide .fg-table th { background: #f8fafc; color: #0f172a; font-size: 0.72rem; text-transform: uppercase; letter-spacing: .4px; padding: 8px 12px; border-bottom: 1px solid #e2e8f0; }
    .fcm-guide .fg-table td { padding: 8px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
    .fcm-guide .fg-table tr:last-child td { border-bottom: none; }
    .fcm-guide .fg-note   { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; border-radius: 8px; padding: 9px 13px; font-size: 0.85rem; }
    .fcm-guide .fg-warn   { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 8px; padding: 9px 13px; font-size: 0.85rem; }
    .fcm-guide .fg-danger { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 8px; padding: 9px 13px; font-size: 0.85rem; }
    .fcm-guide .fg-good   { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; border-radius: 8px; padding: 9px 13px; font-size: 0.85rem; }
    .fcm-guide .fg-req { display: inline-block; background: #fee2e2; color: #b91c1c; border-radius: 10px; padding: 1px 7px; font-size: 0.68rem; font-weight: 600; margin-left: 4px; }
    .fcm-guide .fg-pill { display: inline-block; padding: 2px 9px; border-radius: 20px; font-size: 0.72rem; font-weight: 600; }
    .fcm-guide .fg-pill-ok  { background: #dcfce7; color: #15803d; }
    .fcm-guide .fg-pill-off { background: #f1f5f9; color: #64748b; }
    .fcm-guide .fg-flow { display: flex; flex-wrap: wrap; align-items: stretch; }
    .fcm-guide .fg-step { flex: 1; min-width: 118px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 8px; text-align: center; background: #fff; }
    .fcm-guide .fg-step-ok { border-color: #86efac; background: #f0fdf4; }
    .fcm-guide .fg-n { display: inline-flex; width: 20px; height: 20px; border-radius: 50%; background: #e2e8f0; color: #475569; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 700; margin-bottom: 5px; }
    .fcm-guide .fg-t { font-weight: 700; font-size: 0.78rem; color: #0f172a; }
    .fcm-guide .fg-d { font-size: 0.7rem; color: #64748b; margin-top: 2px; }
    .fcm-guide .fg-ar { display: flex; align-items: center; color: #cbd5e1; padding: 0 5px; }
    @media (max-width: 768px) {
        .fcm-guide .fg-ar { transform: rotate(90deg); width: 100%; padding: 3px 0; }
        .fcm-guide .fg-step { width: 100%; flex: 0 0 100%; }
    }
</style>
