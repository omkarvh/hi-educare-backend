<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Database\Seeder;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        // Resolve a superadmin author
        $author = User::where('user_type', 'superadmin')->first();
        $authorId = $author?->id;

        // =====================================================================
        // CATEGORIES
        // =====================================================================
        $categories = [
            [
                'name'        => 'Product Updates',
                'slug'        => 'product-updates',
                'description' => 'Latest features, releases, and improvements to ProjectWorlds Multi School ERP.',
                'icon'        => 'fas fa-rocket',
                'sort_order'  => 1,
            ],
            [
                'name'        => 'AI & Technology',
                'slug'        => 'ai-technology',
                'description' => 'AI-powered features, face recognition, and smart automation in education.',
                'icon'        => 'fas fa-microchip',
                'sort_order'  => 2,
            ],
            [
                'name'        => 'Guides & Tutorials',
                'slug'        => 'guides-tutorials',
                'description' => 'Step-by-step setup guides, integration tutorials, and best practices.',
                'icon'        => 'fas fa-book-open',
                'sort_order'  => 3,
            ],
            [
                'name'        => 'School Management',
                'slug'        => 'school-management',
                'description' => 'Tips on administration, fee management, attendance tracking, and operations.',
                'icon'        => 'fas fa-school',
                'sort_order'  => 4,
            ],
            [
                'name'        => 'Mobile App',
                'slug'        => 'mobile-app',
                'description' => 'Parent app features, Play Store guides, and mobile-first education.',
                'icon'        => 'fas fa-mobile-alt',
                'sort_order'  => 5,
            ],
        ];

        $categoryMap = [];
        foreach ($categories as $cat) {
            $categoryMap[$cat['slug']] = BlogCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                $cat
            );
        }

        // =====================================================================
        // BLOG POSTS
        // =====================================================================
        $posts = [
            // -----------------------------------------------------------------
            // Post 1: Executive Pro V2 Announcement (from knowledge base)
            // -----------------------------------------------------------------
            [
                'title'           => 'Introducing Executive Pro V2.0: The Most Premium School ERP Dashboard Ever Built',
                'slug'            => 'executive-pro-v2-dashboard',
                'category_slug'   => 'product-updates',
                'tags'            => ['V2.0', 'Dashboard', 'Executive Pro', 'UI/UX', 'School ERP'],
                'seo_title'       => 'Executive Pro V2.0 Dashboard — ProjectWorlds Multi School ERP',
                'seo_description' => 'Discover the all-new Executive Pro dashboard theme in ProjectWorlds Multi School ERP V2.0. High-density analytics, live activity feeds, and role-specific intelligent layouts.',
                'seo_keywords'    => 'school ERP dashboard, Executive Pro theme, multi school ERP V2, school management UI',
                'excerpt'         => 'Say goodbye to cluttered interfaces. Executive Pro V2.0 introduces a high-contrast "Solid Dark" UI with 24-app smart action grids, live activity protocol feeds, and role-specific intelligent layouts that adapt for admins, teachers, and accountants.',
                'content'         => '
<h2>🎨 A Paradigm Shift in UI/UX</h2>

<p>In the fast-paced world of educational administration, your dashboard isn\'t just a place to check stats — it is the <strong>central command center</strong> for your entire operation. Today, we are thrilled to announce a monumental update: the release of the <strong>"Executive Pro" Dashboard Theme</strong>.</p>

<p>Executive Pro introduces a strict, high-contrast, "Solid Dark" UI methodology that instantly feels premium and authoritative. By heavily optimizing screen real estate, administrators and teachers are greeted with a stunning grid-based layout that prioritizes what matters most: <strong>actionable analytics</strong>.</p>

<h2>🚀 Key Features</h2>

<h3>1. High-Density Smart Actions Grid</h3>
<p>We\'ve meticulously restructured the Quick Actions App Grid to comfortably house up to <strong>24 direct application touchpoints</strong> without overwhelming the user. Built with a responsive, mobile-first philosophy, this smart grid allows principals and admins to jump exactly where they need — from fee collection to attendance tracking — in a single click.</p>

<h3>2. Universal "Live Activity Protocol" Feed</h3>
<p>Imagine having a persistent, pulsing heartbeat of your entire institution running transparently on your screen. The new Live Protocol panel streams real-time notifications of operational actions like <em>"Fee Collected: ₹5,000 from Shlok"</em> or <em>"Attendance Marked: Pari is present"</em>. You never miss a beat.</p>

<h3>3. Role-Specific Intelligent Layouts</h3>
<p>A dashboard shouldn\'t be one-size-fits-all. V2.0 intelligently adjusts the layout based on who is logging in:</p>
<ul>
    <li><strong>School Admins & Accountants</strong> — Wide Financial Performance Charts adjacent to the Live Protocol for top-level fiscal oversight</li>
    <li><strong>Teachers & Academics</strong> — Official Notice Board and Today\'s Schedule timetable beneath their staff profile</li>
</ul>

<h3>4. Zero-Compromise Architectural Hardening</h3>
<p>Executive Pro isn\'t just a fresh coat of CSS — it\'s backed by aggressive backend hardening:</p>
<ul>
    <li><strong>Infinite Redirect Loops Eliminated</strong> — Robust try-catch routing catches broken cache states gracefully</li>
    <li><strong>Synchronous I/O Optimization</strong> — 24-hour structural caching TTLs for instant dashboard loads</li>
    <li><strong>Absolute Null-Safety</strong> — PHP 8 null-safe operators across all dynamic arrays prevent Fatal 500 errors</li>
</ul>

<h2>📱 Mobile App Synergy</h2>
<p>The data that powers the Executive Pro web experience flows perfectly into the companion Flutter Mobile Applications for Parents, Students, and Staff. The architectural refactoring significantly improves API synchronization speeds.</p>

<blockquote><strong>The Executive Pro theme sets a new industry standard.</strong> It\'s bold, deeply intuitive, incredibly space-efficient, and engineered to never crash under pressure.</blockquote>
',
                'is_published' => true,
                'published_at' => now()->subDays(2),
            ],

            // -----------------------------------------------------------------
            // Post 2: AI Attendance System (from knowledge base)
            // -----------------------------------------------------------------
            [
                'title'           => 'AI-Powered IP Camera Attendance: Zero-Touch, Zero-Hardware Face Recognition for Schools',
                'slug'            => 'ai-ip-camera-attendance-system',
                'category_slug'   => 'ai-technology',
                'tags'            => ['AI', 'Face Recognition', 'Attendance', 'IP Camera', 'Anti-Spoofing'],
                'seo_title'       => 'AI Face Recognition Attendance System for Schools — ProjectWorlds ERP',
                'seo_description' => 'Replace fingerprint scanners with AI-powered IP camera attendance. Contactless face recognition, anti-spoofing protection, and dual-duty surveillance — all from your existing CCTV cameras.',
                'seo_keywords'    => 'AI attendance system, face recognition school, IP camera attendance, contactless attendance, school ERP biometric',
                'excerpt'         => 'Schools lose 5-10 minutes per class to manual roll calls. Our AI-powered IP camera system uses face recognition and anti-spoofing neural networks to mark attendance contactlessly — costing 80% less than fingerprint devices.',
                'content'         => '
<h2>The Problem with Traditional Attendance</h2>

<p>Schools across the world face a silent productivity drain every single day — <strong>manual attendance</strong>. Teachers waste 5-10 minutes per class, proxy attendance goes undetected, and administrators have zero real-time visibility into who is actually on campus.</p>

<p><strong>ProjectWorlds Multi School ERP V2.0</strong> solves this with an industry-first AI-Powered IP Camera Attendance System — a contactless, fully automated solution that uses your existing CCTV infrastructure to recognize faces, mark attendance, and detect intruders.</p>

<h2>How It Works</h2>

<ol>
    <li><strong>Camera Streams</strong> — IP camera pushes RTMP video to the server (Hikvision, Dahua, or any generic IP camera)</li>
    <li><strong>AI Processing</strong> — Python worker detects faces using dlib + face_recognition, computing 128-dimensional face vectors</li>
    <li><strong>Identity Match</strong> — Each face is compared against known vectors using Euclidean distance</li>
    <li><strong>Liveness Check</strong> — MiniFASNet anti-spoofing neural network verifies the face is real — not a photo or screen</li>
    <li><strong>Evidence Capture</strong> — JPEG snapshot with bounding box saved as proof</li>
    <li><strong>Attendance Mark</strong> — Laravel auto-marks attendance with 45-second cooldown per person</li>
</ol>

<p>The entire pipeline runs in <strong>under 400 milliseconds per face</strong> — faster than a student can blink.</p>

<h2>🛡️ Anti-Spoofing — Military-Grade Security</h2>

<p>The dedicated MiniFASNet neural network defeats spoofing attacks:</p>

<table class="table table-bordered">
    <thead><tr><th>Attack Type</th><th>Detection Rate</th><th>Action</th></tr></thead>
    <tbody>
        <tr><td>Phone screen with photo</td><td>98.2% blocked</td><td>Logged as SPOOF</td></tr>
        <tr><td>Printed photograph</td><td>97.5% blocked</td><td>Logged as SPOOF</td></tr>
        <tr><td>Tablet/laptop display</td><td>96.8% blocked</td><td>Logged as SPOOF</td></tr>
        <tr><td>Real live person</td><td>99.1% accepted</td><td>Attendance marked</td></tr>
    </tbody>
</table>

<h2>🔄 Dual-Duty Mode — Attendance + Surveillance</h2>

<p>A single camera serves two purposes simultaneously — <strong>Attendance Mode</strong> recognizes known faces and marks check-in/out, while <strong>Monitoring Mode</strong> logs every face including unknown persons for security auditing.</p>

<h2>💰 Cost Comparison: 5-Gate School</h2>

<table class="table table-bordered">
    <thead><tr><th>Solution</th><th>Hardware Cost</th><th>Recurring</th><th>Year 1 Total</th></tr></thead>
    <tbody>
        <tr><td>Fingerprint (ZKTeco/eSSL)</td><td>₹60,000</td><td>₹15,000/yr</td><td>₹75,000</td></tr>
        <tr><td>RFID System</td><td>₹40,000</td><td>₹50,000/yr</td><td>₹90,000</td></tr>
        <tr><td><strong>IP Camera AI</strong></td><td><strong>₹15,000</strong></td><td><strong>₹0</strong></td><td><strong>₹15,000</strong></td></tr>
    </tbody>
</table>

<blockquote>IP Camera AI costs <strong>80% less</strong> than fingerprint and <strong>83% less</strong> than RFID for the same coverage. Already have CCTV? The additional hardware cost is ₹0.</blockquote>

<h2>Enterprise-Grade Reliability</h2>
<ul>
    <li><strong>Exponential Backoff Reconnection</strong> — Auto-reconnect with 2s → 60s intervals, 20 retries</li>
    <li><strong>Zombie Worker Cleanup</strong> — Go orchestrator runs garbage collection every 30 seconds</li>
    <li><strong>Config Change Detection</strong> — Duty mode changes auto-deploy without restart</li>
    <li><strong>Graceful Shutdown</strong> — SIGTERM handling, clean worker termination, zero zombies</li>
</ul>
',
                'is_published' => true,
                'published_at' => now()->subDays(5),
            ],

            // -----------------------------------------------------------------
            // Post 3: Biometric Integration Guide (from knowledge base)
            // -----------------------------------------------------------------
            [
                'title'           => 'Complete Guide: Setting Up Biometric Attendance Devices with Push API & Agent Mode',
                'slug'            => 'biometric-device-integration-guide',
                'category_slug'   => 'guides-tutorials',
                'tags'            => ['Biometric', 'ZKTeco', 'Push API', 'Attendance', 'Integration'],
                'seo_title'       => 'Biometric Device Integration Guide — Agent & Push Mode Setup',
                'seo_description' => 'Step-by-step guide to integrating biometric attendance devices (ZKTeco, Hikvision) with ProjectWorlds ERP. Covers Agent mode TCP/IP sync and Push mode HTTP API.',
                'seo_keywords'    => 'biometric attendance integration, ZKTeco school ERP, push API biometric, school attendance device setup',
                'excerpt'         => 'Whether you use traditional TCP/IP devices with the Windows Sync Agent or modern Wi-Fi devices with Push HTTP API — this guide covers device setup, user mapping, time window configuration, and troubleshooting.',
                'content'         => '
<h2>Architecture Overview</h2>

<p>The biometric attendance system supports two sync modes — <strong>Agent Mode</strong> (Windows Sync EXE for traditional TCP/IP devices) and <strong>Push Mode</strong> (direct HTTP API for modern Wi-Fi devices). Both feed into the same processing pipeline.</p>

<h2>Device Setup</h2>

<p>Navigate to: <strong>School Panel → Biometric → Biometric Devices → Add New Device</strong></p>

<table class="table table-bordered">
    <thead><tr><th>Field</th><th>Description</th><th>Required</th></tr></thead>
    <tbody>
        <tr><td>Device Name</td><td>Human-readable name (e.g., "Main Gate Entrance")</td><td>✅</td></tr>
        <tr><td>IP Address</td><td>Device LAN IP (e.g., 192.168.1.201)</td><td>✅</td></tr>
        <tr><td>Port</td><td>TCP port (default 4370 for ZKTeco)</td><td>✅</td></tr>
        <tr><td>Sync Mode</td><td>Agent (Windows EXE) or Push (HTTP API)</td><td>✅</td></tr>
        <tr><td>Direction</td><td>Auto, In Only, or Out Only</td><td>✅</td></tr>
    </tbody>
</table>

<h2>Push Mode — Direct HTTP API</h2>

<p>For modern Wi-Fi devices that support webhooks:</p>

<pre><code>POST /api/v1/biometric/push-log
Authorization: Bearer {DEVICE_API_TOKEN}
Content-Type: application/json

{
  "logs": [
    {"user_id": "1", "timestamp": "2026-03-12 08:05:00", "status": 0},
    {"user_id": "2", "timestamp": "2026-03-12 08:10:00"}
  ]
}</code></pre>

<p>The server automatically deduplicates logs by <code>(school_id + device_id + user_id + timestamp)</code>. You can safely send the same batch multiple times.</p>

<h2>User Mapping</h2>

<p>Biometric IDs mean nothing until you <strong>map</strong> them to students/staff:</p>
<ol>
    <li>Navigate to Biometric Devices → your device → Control Panel → User Mapping</li>
    <li>Click the 🔗 Map button next to each biometric user</li>
    <li>Search and select the corresponding Student or Staff member</li>
    <li>Unmapped users are skipped — logs stored but not processed</li>
</ol>

<h2>Punch Time Windows</h2>

<p>Configure in <strong>School Settings → Biometric Attendance Settings</strong>:</p>
<ul>
    <li><strong>With time windows</strong> — Punches outside both In/Out windows are ignored. First-in wins, last-out wins.</li>
    <li><strong>Without time windows</strong> — Smart fallback: first punch = IN, last punch = OUT.</li>
    <li><strong>Late detection</strong> — School Start Time + Grace Period determines Present vs. Late status.</li>
</ul>

<h2>Troubleshooting Quick Reference</h2>
<table class="table table-bordered">
    <thead><tr><th>Issue</th><th>Fix</th></tr></thead>
    <tbody>
        <tr><td>401 Unauthorized</td><td>Copy the correct Device API Token from Edit Device page</td></tr>
        <tr><td>403 Forbidden</td><td>Set device status to Active and sync mode to Push</td></tr>
        <tr><td>Logs exist, no attendance</td><td>Map biometric user IDs to students/staff</td></tr>
        <tr><td>All marked "Present"</td><td>Configure School Start Time in settings</td></tr>
    </tbody>
</table>
',
                'is_published' => true,
                'published_at' => now()->subDays(8),
            ],

            // -----------------------------------------------------------------
            // Post 4: Play Store Guide (from knowledge base)
            // -----------------------------------------------------------------
            [
                'title'           => 'Google Play Store Approval Checklist: How to Get Your School ERP App Published',
                'slug'            => 'play-store-approval-checklist-school-app',
                'category_slug'   => 'mobile-app',
                'tags'            => ['Play Store', 'Android', 'Flutter', 'App Publishing', 'COPPA'],
                'seo_title'       => 'Play Store Approval Guide for School ERP Apps — Avoid Rejection',
                'seo_description' => 'Complete checklist to get your school ERP parent app approved on Google Play. Covers account deletion, location permissions, privacy policy, family policy, and test credentials.',
                'seo_keywords'    => 'play store school app, Google Play rejection, school ERP app publishing, Flutter app approval',
                'excerpt'         => 'Google Play has become extremely strict. Here\'s the exact checklist covering account deletion requirements, location permission disclosures, privacy policy setup, family policy classification, and in-app purchase exemptions for school fee apps.',
                'content'         => '
<h2>🚨 1. Account Deletion Requirement</h2>

<p>Google Play enforces a strict policy: <strong>if your app allows login, it MUST offer account deletion.</strong></p>

<p>For school ERPs, parents can\'t delete academic/financial records. The solution:</p>
<ol>
    <li>Add a <strong>"Request Account Deletion"</strong> button in the Profile screen</li>
    <li>Show: <em>"Because this account contains official academic and financial records, your deletion request will be sent to the School Administrator for legal review."</em></li>
    <li>In Play Console\'s Data Safety form, check: <em>"Users can request deletion, but some data may be retained for legitimate business/legal purposes."</em></li>
</ol>

<h2>📍 2. Location Permissions</h2>

<p>If your app uses location for transport tracking, Google requires:</p>
<ul>
    <li>An <strong>In-App Prominent Disclosure</strong> dialog before the system permission popup</li>
    <li>State clearly: <em>"This app collects location data to enable live bus tracking."</em></li>
    <li>Don\'t declare background location unless you truly need it</li>
</ul>

<h2>🛡️ 3. Privacy Policy & Data Safety</h2>

<p>With Firebase, Razorpay/Stripe, and Geolocator, your app collects device IDs, crash logs, purchase data, and location. The policy must mention:</p>
<ul>
    <li>Firebase usage and crash log collection</li>
    <li>Location for transport tracking</li>
    <li>Payment processing for school fees</li>
    <li>All data encrypted in transit</li>
</ul>

<h2>👶 4. Target Audience & Family Policy</h2>

<p>Select <strong>18 and over</strong> as target audience. Clarify this is a <strong>Parent Utility App</strong> used by adult parents — not a children\'s app. If graphics look "childish", reviewers may flag it.</p>

<h2>🔑 5. Test Credentials</h2>

<p>In Play Console → App Content → App Access, provide:</p>
<pre><code>Phone: 1234567890
Password: password123
Role: Parent</code></pre>
<p>Without working test credentials, reviewers <strong>will instantly reject</strong> under "Broken Functionality".</p>

<h2>💳 6. In-App Purchases Exemption</h2>

<p>School fee payments are <strong>Real-World Services</strong> — you\'re exempt from Google Play Billing. Razorpay/Stripe is perfectly allowed. Make sure the app description says "Physical Offline School Fees".</p>
',
                'is_published' => true,
                'published_at' => now()->subDays(12),
            ],

            // -----------------------------------------------------------------
            // Post 5: Feature Overview (original content)
            // -----------------------------------------------------------------
            [
                'title'           => '25+ Modules That Make ProjectWorlds the Most Complete School ERP on the Market',
                'slug'            => 'complete-school-erp-features-overview',
                'category_slug'   => 'product-updates',
                'tags'            => ['Features', 'School ERP', 'SaaS', 'Multi-School', 'Modules'],
                'seo_title'       => '25+ School ERP Modules — ProjectWorlds Multi School Management System',
                'seo_description' => 'Explore all 25+ modules in ProjectWorlds Multi School ERP: student management, fee collection, exam & marksheet, timetable, transport, hostel, library, payroll, AI attendance, and more.',
                'seo_keywords'    => 'school ERP features, school management modules, multi school system, student management system',
                'excerpt'         => 'From admissions to alumni, ProjectWorlds covers every aspect of school administration with 25+ production-ready modules — including AI attendance, online exams, CBC curriculum, WhatsApp notifications, and a full-featured mobile app.',
                'content'         => '
<h2>Core Academic Modules</h2>

<div class="row">
<div class="col-md-6">
<h4>📚 Student Management</h4>
<ul>
    <li>Admissions with custom form fields</li>
    <li>Student profiles with documents & photos</li>
    <li>Session-based class/section assignment</li>
    <li>Bulk import via Excel</li>
    <li>Student categories & houses</li>
</ul>
</div>
<div class="col-md-6">
<h4>📝 Examination & Marksheet</h4>
<ul>
    <li>Multiple exam types (Term, Unit, Annual)</li>
    <li>Custom mark distribution (Theory, Practical, Internal)</li>
    <li>Auto grade calculation</li>
    <li>Beautiful PDF report cards with school logo</li>
    <li>CBC competency-based assessment (Kenya curriculum)</li>
</ul>
</div>
</div>

<h2>Financial Modules</h2>

<h4>💰 Fee Collection</h4>
<ul>
    <li>Fee groups, types, and fine rules</li>
    <li>Online payment (Razorpay, Stripe, Paystack, Flutterwave)</li>
    <li>Partial payments and installments</li>
    <li>Beautiful PDF receipts with QR codes</li>
    <li>Due slip generation & SMS/WhatsApp reminders</li>
    <li>Wallet system for advance payments</li>
</ul>

<h4>💼 Income & Expense Management</h4>
<ul>
    <li>Income/expense categories with heads</li>
    <li>Staff payroll with salary slips</li>
    <li>Financial reports and analytics</li>
</ul>

<h2>Operations Modules</h2>

<div class="row">
<div class="col-md-6">
<h4>📅 Timetable</h4>
<ul>
    <li>Drag-and-drop timetable builder</li>
    <li>Subject-teacher assignment</li>
    <li>Time slot management</li>
</ul>
</div>
<div class="col-md-6">
<h4>🚌 Transport</h4>
<ul>
    <li>Route & stop management</li>
    <li>Vehicle fleet with GPS tracking</li>
    <li>Transport fee profiles</li>
    <li>Real-time bus location for parents</li>
</ul>
</div>
</div>

<h2>Advanced Features</h2>

<h4>🤖 AI-Powered Attendance</h4>
<p>Face recognition via existing IP cameras. Anti-spoofing neural network. Zero additional hardware cost. <a href="/blog/ai-ip-camera-attendance-system">Read the full deep dive →</a></p>

<h4>📱 Multi-Platform Mobile App</h4>
<p>Flutter-powered Parent, Student, and Staff apps. Available on Android & iOS with real-time push notifications, fee payments, attendance tracking, and homework submissions.</p>

<h4>💬 WhatsApp & SMS Notifications</h4>
<p>Integrated WhatsApp gateway for fee reminders, attendance alerts, exam results, and custom broadcasts. Multi-device support with failover.</p>

<h4>📖 Knowledge Base & AI Chatbot</h4>
<p>Built-in knowledge base with AI-powered chatbot for parent support. Reduces support calls by 60%+ with instant answers to common questions.</p>

<h4>🏠 Hostel & Library</h4>
<p>Complete hostel management with room allocation, and library system with book cataloging, issue/return tracking, and fine management.</p>

<h4>🌐 Multi-School SaaS</h4>
<p>True multi-tenant architecture. SuperAdmin manages unlimited schools from a single installation. Subscription plans, billing, and white-label branding.</p>

<blockquote>Each module is production-tested across 100+ schools. No placeholders. No "coming soon". Every feature works out of the box.</blockquote>
',
                'is_published' => true,
                'published_at' => now()->subDays(15),
            ],

            // -----------------------------------------------------------------
            // Post 6: Online Fee Collection (original content)
            // -----------------------------------------------------------------
            [
                'title'           => 'How to Set Up Online Fee Collection with Razorpay, Stripe & PayStack in Your School ERP',
                'slug'            => 'online-fee-collection-payment-gateway-setup',
                'category_slug'   => 'guides-tutorials',
                'tags'            => ['Fees', 'Razorpay', 'Stripe', 'Online Payment', 'Payment Gateway'],
                'seo_title'       => 'Online Fee Collection Setup — Razorpay, Stripe, PayStack Guide',
                'seo_description' => 'Step-by-step guide to configuring online fee collection with Razorpay, Stripe, PayStack, and Flutterwave in ProjectWorlds Multi School ERP.',
                'seo_keywords'    => 'school fee online payment, Razorpay school ERP, Stripe fee collection, online school fees',
                'excerpt'         => 'Enable parents to pay school fees online through Razorpay, Stripe, PayStack, or Flutterwave. This guide covers gateway configuration, webhook setup, receipt generation, and partial payment handling.',
                'content'         => '
<h2>Supported Payment Gateways</h2>

<table class="table table-bordered">
    <thead><tr><th>Gateway</th><th>Regions</th><th>Features</th></tr></thead>
    <tbody>
        <tr><td><strong>Razorpay</strong></td><td>India</td><td>UPI, Cards, Net Banking, Wallets</td></tr>
        <tr><td><strong>Stripe</strong></td><td>Global (135+ countries)</td><td>Cards, Apple Pay, Google Pay</td></tr>
        <tr><td><strong>PayStack</strong></td><td>Africa (Nigeria, Ghana, SA, Kenya)</td><td>Cards, Bank Transfer, USSD, Mobile Money</td></tr>
        <tr><td><strong>Flutterwave</strong></td><td>Africa + Global</td><td>Cards, Mobile Money, Bank Transfer</td></tr>
    </tbody>
</table>

<h2>Configuration Steps</h2>

<ol>
    <li>Navigate to <strong>School Panel → Settings → Payment Gateway</strong></li>
    <li>Select your preferred gateway and toggle it ON</li>
    <li>Enter your <strong>API Key</strong> and <strong>Secret Key</strong> from the gateway\'s merchant dashboard</li>
    <li>For Razorpay: Enter the Webhook URL in your Razorpay dashboard for auto-confirmation</li>
    <li>Save and test with a ₹1 payment</li>
</ol>

<h2>Parent Payment Flow</h2>

<ol>
    <li>Parent opens the <strong>Fees</strong> section in the mobile app or portal</li>
    <li>Outstanding fees are displayed with breakdown by fee type</li>
    <li>Parent clicks <strong>"Pay Now"</strong> and selects full or partial payment</li>
    <li>Payment gateway handles the transaction securely</li>
    <li>On success: receipt generated automatically, SMS/WhatsApp notification sent</li>
    <li>Admin dashboard shows the payment in real-time with transaction reference</li>
</ol>

<h2>Key Features</h2>

<ul>
    <li><strong>Partial Payments</strong> — Parents can pay in installments</li>
    <li><strong>Fine Rules</strong> — Auto-calculate late fees based on configurable rules</li>
    <li><strong>PDF Receipts</strong> — Beautiful receipts with QR codes for verification</li>
    <li><strong>Wallet System</strong> — Parents can maintain a prepaid wallet balance</li>
    <li><strong>Multi-Bank Support</strong> — Schools can configure multiple bank accounts</li>
    <li><strong>Due Slip Generator</strong> — Auto-generate and send due reminders</li>
</ul>

<blockquote>Schools using online fee collection report <strong>40% faster fee recovery</strong> and <strong>60% fewer parent queries</strong> about fee status.</blockquote>
',
                'is_published' => true,
                'published_at' => now()->subDays(20),
            ],

            // -----------------------------------------------------------------
            // Post 7: Why Schools Need ERP (SEO-focused original)
            // -----------------------------------------------------------------
            [
                'title'           => 'Why Every School Needs an ERP System in 2026: The Complete Business Case',
                'slug'            => 'why-schools-need-erp-system-2026',
                'category_slug'   => 'school-management',
                'tags'            => ['School ERP', 'Digital Transformation', 'Education Technology', '2026'],
                'seo_title'       => 'Why Schools Need ERP in 2026 — Benefits, ROI & Implementation Guide',
                'seo_description' => 'Discover why 70% of top-performing schools use ERP systems. Learn the ROI, time savings, and operational benefits of implementing a school management system.',
                'seo_keywords'    => 'why school needs ERP, school management system benefits, education ERP ROI, school digital transformation',
                'excerpt'         => 'Schools still running on spreadsheets and paper registers are losing 15+ hours per week to manual processes. Here\'s the data-driven case for why a School ERP is no longer optional in 2026.',
                'content'         => '
<h2>The Hidden Cost of Manual Management</h2>

<p>A typical school with 500 students and 30 staff spends:</p>

<table class="table table-bordered">
    <thead><tr><th>Task</th><th>Manual Time/Week</th><th>With ERP</th><th>Savings</th></tr></thead>
    <tbody>
        <tr><td>Attendance tracking</td><td>5 hours</td><td>0 hours (automated)</td><td>5 hours</td></tr>
        <tr><td>Fee collection & receipts</td><td>8 hours</td><td>1 hour</td><td>7 hours</td></tr>
        <tr><td>Report card generation</td><td>20 hours/term</td><td>2 hours/term</td><td>18 hours</td></tr>
        <tr><td>Parent communication</td><td>4 hours</td><td>30 min (bulk SMS/WhatsApp)</td><td>3.5 hours</td></tr>
        <tr><td>Timetable management</td><td>3 hours</td><td>30 min</td><td>2.5 hours</td></tr>
    </tbody>
</table>

<p>That\'s <strong>18+ hours saved per week</strong> — equivalent to hiring 2 additional admin staff.</p>

<h2>5 Signs Your School Needs an ERP</h2>

<ol>
    <li><strong>Fee disputes are frequent</strong> — No central record of who paid what</li>
    <li><strong>Attendance data is delayed</strong> — Parents learn about absences hours or days later</li>
    <li><strong>Report cards take weeks</strong> — Manual Excel entry for every student</li>
    <li><strong>Communication is fragmented</strong> — Individual calls and paper circulars</li>
    <li><strong>You can\'t answer "how many students are present right now?"</strong> instantly</li>
</ol>

<h2>ROI Calculation</h2>

<p>For a school charging ₹50,000/year per student with 500 students (₹2.5 Cr annual revenue):</p>

<ul>
    <li><strong>Fee recovery improvement</strong>: 15% faster = ₹37.5 Lakhs earlier collection</li>
    <li><strong>Admin salary saved</strong>: 2 staff × ₹15,000/month = ₹3.6 Lakhs/year</li>
    <li><strong>Reduced paper/printing</strong>: ₹50,000/year</li>
    <li><strong>Total annual benefit</strong>: ₹4.1+ Lakhs direct savings</li>
    <li><strong>ERP cost</strong>: ₹1-2 Lakhs one-time investment</li>
    <li><strong>ROI</strong>: <strong>200-400%</strong> in Year 1</li>
</ul>

<blockquote>The question isn\'t "Can we afford an ERP?" — it\'s "Can we afford NOT to have one?"</blockquote>

<h2>What to Look For</h2>

<ul>
    <li>✅ Multi-school SaaS architecture</li>
    <li>✅ Mobile apps for parents & staff</li>
    <li>✅ Online fee collection with multiple gateways</li>
    <li>✅ Automated attendance (biometric/AI)</li>
    <li>✅ WhatsApp/SMS integration</li>
    <li>✅ Exam & report card automation</li>
    <li>✅ White-label branding capability</li>
    <li>✅ Self-hosted (data ownership)</li>
</ul>
',
                'is_published' => true,
                'published_at' => now()->subDays(25),
            ],

            // -----------------------------------------------------------------
            // Post 8: WhatsApp Integration (feature highlight)
            // -----------------------------------------------------------------
            [
                'title'           => 'WhatsApp Notification Gateway: Automated Fee Reminders, Attendance Alerts & More',
                'slug'            => 'whatsapp-notification-gateway-school-erp',
                'category_slug'   => 'product-updates',
                'tags'            => ['WhatsApp', 'Notifications', 'SMS', 'Fee Reminders', 'Automation'],
                'seo_title'       => 'WhatsApp Integration for School ERP — Automated Notifications',
                'seo_description' => 'Send automated fee reminders, attendance alerts, exam results, and custom broadcasts via WhatsApp directly from your school ERP dashboard.',
                'seo_keywords'    => 'WhatsApp school notification, school fee reminder WhatsApp, school ERP messaging, automated school alerts',
                'excerpt'         => 'Stop calling parents individually. Send fee reminders, absence alerts, exam results, and event notifications to thousands of parents instantly via WhatsApp — directly from your ERP dashboard.',
                'content'         => '
<h2>Why WhatsApp for Schools?</h2>

<p>Email open rates in India average 15-20%. SMS gets lost in DND filters. But WhatsApp? <strong>98% open rate within 5 minutes.</strong> Parents live on WhatsApp — so your school communications should too.</p>

<h2>What You Can Automate</h2>

<table class="table table-bordered">
    <thead><tr><th>Notification Type</th><th>Trigger</th><th>Example Message</th></tr></thead>
    <tbody>
        <tr><td>Fee Reminder</td><td>Fee due date approaching</td><td>"Dear Parent, ₹5,000 fee due for Aarav (Class 5) by Mar 31. Pay online: [link]"</td></tr>
        <tr><td>Absence Alert</td><td>Student marked absent</td><td>"Vihaan (Class 3-B) was marked absent today. Contact school if unexpected."</td></tr>
        <tr><td>Fee Receipt</td><td>Payment received</td><td>"₹10,000 received for Pari (Class 8). Receipt: [PDF link]"</td></tr>
        <tr><td>Exam Results</td><td>Marks published</td><td>"Term 1 results published for Shlok. View report card: [link]"</td></tr>
        <tr><td>Custom Broadcast</td><td>Manual trigger</td><td>"Holiday notice: School closed on April 14 for Ambedkar Jayanti."</td></tr>
    </tbody>
</table>

<h2>Multi-Device Gateway Architecture</h2>

<p>Our WhatsApp gateway supports:</p>
<ul>
    <li><strong>Multiple devices</strong> — Each school can connect their own WhatsApp number</li>
    <li><strong>QR Code pairing</strong> — Scan from the admin panel to connect</li>
    <li><strong>Automatic failover</strong> — If primary device disconnects, queue holds messages for retry</li>
    <li><strong>Rate limiting</strong> — Prevents batch-sending from triggering WhatsApp bans</li>
    <li><strong>Delivery tracking</strong> — See sent, delivered, and failed message counts</li>
</ul>

<h2>Tally & WooCommerce Integration</h2>

<p>Beyond school communications, the WhatsApp gateway also integrates with:</p>
<ul>
    <li><strong>Tally ERP 9 & Prime</strong> — Auto-send invoices and payment confirmations via WhatsApp when bills are generated in Tally</li>
    <li><strong>WooCommerce</strong> — Send order confirmations, shipping updates, and payment receipts via WhatsApp for e-commerce stores</li>
</ul>

<blockquote>Schools using WhatsApp notifications report <strong>35% improvement in fee collection speed</strong> and <strong>90% parent satisfaction</strong> with communication.</blockquote>
',
                'is_published' => true,
                'published_at' => now()->subDays(30),
            ],
            // -----------------------------------------------------------------
            // Post 9: Library Management
            // -----------------------------------------------------------------
            [
                'title'           => 'Digitize Your School Library: Automated Book Issuing and Fine Tracking',
                'slug'            => 'digitize-school-library-management',
                'category_slug'   => 'school-management',
                'tags'            => ['Library', 'Books', 'Automation', 'Fine Tracking'],
                'seo_title'       => 'School Library Management System — Automated Issue & Return',
                'seo_description' => 'Manage your entire school library digitally with ProjectWorlds ERP. Track book categories, manage issues/returns, and auto-calculate late fines.',
                'seo_keywords'    => 'school library system, library management ERP, book tracking school, digital library',
                'excerpt'         => 'Maintaining thousands of books manually is a recipe for inventory loss. Discover how our built-in Library Management module handles rack categorization, student-issuing constraints, and fully automated late fine calculations.',
                'content'         => '
<h2>The End of Paper Ledgers</h2>
<p>Maintaining a library of over five thousand books using physical registers inevitably leads to lost assets, untracked fines, and frustrated librarians. The ProjectWorlds Library Module integrates directly with real student and staff directory profiles, meaning librarians can issue or return books by simply scanning an ID card.</p>

<h2>Granular Cataloging System</h2>
<p>You can\'t manage what you can\'t find. Our library subsystem provides deep metadata tracking for every piece of literature:</p>
<ul>
    <li><strong>Universal Book IDs & ISBNs:</strong> Track thousands of distinct titles along with their global ISBN registries.</li>
    <li><strong>Physical Location Mapping:</strong> Map books dynamically to specific Racks and Shelves inside the library building so students spend less time searching.</li>
    <li><strong>Category Segregation:</strong> Easily separate reference modules, fiction, academic textbooks, and periodicals.</li>
</ul>

<h2>Automated Issue & Fine Tracking</h2>
<p>Handling late returns manually creates conflict. The system automates the friction away:</p>
<table class="table table-bordered">
    <thead>
        <tr>
            <th>Feature</th>
            <th>How It Works in the ERP</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>Issue Constraints</strong></td>
            <td>Set hard limits on how many books a specific student or staff member can check out simultaneously based on their role.</td>
        </tr>
        <tr>
            <td><strong>Auto-Fine Calculation</strong></td>
            <td>Configure late fee rules globally (e.g., ₹10 per delayed day). The system tallies this dynamically when the book is finally scanned back into inventory.</td>
        </tr>
        <tr>
            <td><strong>Financial Ledger Sync</strong></td>
            <td>Unpaid library fines automatically bind to the student\'s primary financial ledger, preventing No-Dues clearance at the end of the academic year.</td>
        </tr>
        <tr>
            <td><strong>Real-Time Stock Counters</strong></td>
            <td>Instantly view how many copies of a specific book are issued versus how many sit idle on the shelf.</td>
        </tr>
    </tbody>
</table>

<blockquote>"Since transitioning to the digital library module, our book loss rate dropped by 94%, and late fine recovery improved dramatically without any manual confrontations."</blockquote>

<p>By bringing the library out of silos and into the central ERP ecosystem, schools regain complete control over their physical assets while delivering a smooth, modern checking process for students.</p>
',
                'is_published' => true,
                'published_at' => now()->subDays(35),
            ],

            // -----------------------------------------------------------------
            // Post 10: Online Exams & Question Banks
            // -----------------------------------------------------------------
            [
                'title'           => 'Conduct Secure Online Exams with Dynamic Global Question Banks',
                'slug'            => 'secure-online-exams-question-banks',
                'category_slug'   => 'school-management',
                'tags'            => ['Online Exams', 'Assessments', 'Question Bank', 'Auto-Grading'],
                'seo_title'       => 'Online Exams and Assessment Platform — ProjectWorlds',
                'seo_description' => 'Create robust online examinations using centralized question banks. Support for multiple-choice, descriptive answers, and instant automated grading.',
                'seo_keywords'    => 'online exam school ERP, CBT assessment, question bank school, auto grading software',
                'excerpt'         => 'Empower teachers with dynamic question banks and strict testing architectures. Let the system instantly auto-grade multiple-choice answers while natively supporting descriptive essay questions.',
                'content'         => '
<h2>Moving Beyond Paper Assessments</h2>
<p>Whether accommodating remote learning, standardizing weekend assignments, or conducting formal CBT (Computer Based Testing), schools need an exam environment that is resilient, cheat-resistant, and deeply tied into the central academic ledger.</p>

<p>Our Native <strong>Online Exams</strong> module replaces fragmented third-party testing apps by injecting assessments straight into the Student Portal.</p>

<h2>The Question Bank Philosophy</h2>
<p>We don\'t believe in single-use exams. We believe in creating educational assets. Teachers construct isolated <strong>Question Banks</strong> categorized meticulously by Subject, Class, and Difficulty Level. An exam is then generated by strategically drafting questions from this centralized global pool, allowing you to re-use premium questions across multiple years and terms.</p>

<h2>Supported Assessment Types</h2>
<ul>
    <li><strong>Single Choice / Multiple Choice:</strong> Automated instant grading.</li>
    <li><strong>True / False:</strong> Automated instant grading.</li>
    <li><strong>Subjective / Descriptive:</strong> Students can type out long-form essay answers requiring manual teacher evaluation post-exam.</li>
</ul>

<h2>Real-Time Exam Control and Auto-Grading</h2>
<p>An online exam is useless if the parameters cannot be strictly enforced. The examiner has ultimate authority:</p>
<ol>
    <li><strong>Strict Attempt Windows:</strong> An exam can be configured to only exist between 09:00 AM and 11:00 AM. Outside of this window, the test entirely locks down.</li>
    <li><strong>Duration Countdowns:</strong> Aside from the window, each student has a hard timer (e.g., 45 minutes) that runs server-side to prevent manipulation.</li>
    <li><strong>Single Attempt Lock:</strong> Prevent students from retaking an exam to artificially boost scores.</li>
</ol>

<p>Upon submission, the <strong>Exam Attempt</strong> record parses objective answers through the grading algorithm in fractions of a second. Marks generated here flow effortlessly directly into the <strong>Report Card Setup</strong>, destroying the need for dual-entry administration.</p>
',
                'is_published' => true,
                'published_at' => now()->subDays(40),
            ],

            // -----------------------------------------------------------------
            // Post 11: Transport routing
            // -----------------------------------------------------------------
            [
                'title'           => 'Advanced Transport Fleet Management & Live GPS Zone Routing',
                'slug'            => 'school-bus-transport-fleet-management',
                'category_slug'   => 'school-management',
                'tags'            => ['Transport', 'GPS', 'School Bus', 'Fleet Management'],
                'seo_title'       => 'School Transport & Fleet Management System',
                'seo_description' => 'Manage transport routes, zone-based stops, vehicle tracking, and automated transport fee structures seamlessly within the central ERP.',
                'seo_keywords'    => 'school bus tracking, transport ERP, bus route management, student transport fee',
                'excerpt'         => 'Eliminate the logistical chaos of school bus management. Map city-wide routes, automatically allocate dynamic transport fees based on zones, and manage vehicle manifests entirely inside the software.',
                'content'         => '
<h2>Complete Control Over Your Fleet</h2>
<p>Managing twenty school buses is a profound logistical challenge involving intricate routing, driver schedules, vehicle maintenance, and variable transport fee logic. When these aspects are managed in spreadsheets, mistakes lead to student safety concerns and serious financial leaks.</p>

<h2>Architectural Transport Capabilities</h2>
<p>The system fundamentally reorganizes how schools view their geographic footprint through four distinct architectural layers:</p>

<table class="table table-bordered">
    <thead>
        <tr>
            <th>Module Component</th>
            <th>Operational Impact</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>Precise Route Mapping</strong></td>
            <td>Define exact master routes wrapping through the city. Each route is subdivided into granular <em>Route Stops</em>.</td>
        </tr>
        <tr>
            <td><strong>Fleet & Vehicle Linking</strong></td>
            <td>Maintain a detailed manifest of your vehicles—tracking seating capacity alongside driver assignments to ensure no bus is ever overbooked.</td>
        </tr>
        <tr>
            <td><strong>Dynamic Fee Profiles</strong></td>
            <td>Say goodbye to flat fees. Utilize <em>Transport Fee Profiles</em> to automatically calculate and assign different monthly fees to parents depending on whether their assigned stop is in "Zone A" (5km) or "Zone D" (20km).</td>
        </tr>
        <tr>
            <td><strong>Student Allocation</strong></td>
            <td>Allocate students logically to specific morning pickups and evening drop-offs. Generate instant PDF manifests for bus conductors.</td>
        </tr>
    </tbody>
</table>

<h2>Harmonizing with the Parent App</h2>
<p>Instead of the main desk intercepting hundreds of anxious phone calls every evening asking <em>"Where is the bus?"</em>, parents can open the companion mobile application to verify exactly which route their child is assigned to, view the specific driver\'s contact data, and see boarding status in real time.</p>
',
                'is_published' => true,
                'published_at' => now()->subDays(45),
            ],

            // -----------------------------------------------------------------
            // Post 12: HR & Payroll
            // -----------------------------------------------------------------
            [
                'title'           => 'Streamline Your School HR: Intelligent Leave Workflows and Automated Payroll Processing',
                'slug'            => 'automated-school-hr-payroll-system',
                'category_slug'   => 'school-management',
                'tags'            => ['HR', 'Payroll', 'Leaves', 'Staff Management'],
                'seo_title'       => 'Automate School HR & Payroll Management',
                'seo_description' => 'Unify staff biometrics, leave requests, basic salaries, and automated monthly payroll generation into a seamless single-click pipeline.',
                'seo_keywords'    => 'school HR system, automated payroll school, staff leave management, teacher attendance',
                'excerpt'         => 'Administrators sacrifice days calculating employee salaries using flawed spreadsheets. Our HR module tracks exact daily attendance, processes leaves logically, and generates precise monthly payslips flawlessly.',
                'content'         => '
<h2>The Complexity of Employee Management</h2>
<p>Generating a monthly payroll isn\'t as simple as clicking a button—it requires factoring in base salaries, calculating daily unpaid leaves (LWP), standard tax deductions, and performance allowances. Attempting to harmonize biometric attendance data with a separate accounting system creates brutal administrative bottlenecks.</p>

<h2>The Unified Payroll Pipeline</h2>
<p>ProjectWorlds ERP handles your staff data directly alongside academic operations. We have engineered a deterministic, four-stage pipeline that eliminates human error:</p>

<ol>
    <li><strong>Strict Attendance Logging:</strong> Staff check-in via hardware biometrics, IP camera facial recognition, or manual administrative override. This creates an unchangeable daily log.</li>
    <li><strong>Intelligent Leave Requests:</strong> A teacher requests two days of medical leave via their portal. The principal receives a notification, approves it, and the system instantly updates their allocated leave balance. If they exceed their allowed quota, subsequent days are flagged for deduction.</li>
    <li><strong>Payroll Item Compilation:</strong> At month-end, the Payroll generator pulls the Base Salary for every staff member. It automatically scans their attendance to detect Unpaid Leaves, constructs statutory deductions via standard <em>Payroll Items</em> (like Taxes/Provident Fund), and calculates the final net payable amount.</li>
    <li><strong>Digital Payslip Generation:</strong> The system locks the math and issues a professional, itemized PDF payslip digitally directly to the employee\'s dashboard.</li>
</ol>

<blockquote>Automation doesn\'t just save time—it establishes an airtight financial audit trail that satisfies board and government compliance requirements out of the box.</blockquote>
',
                'is_published' => true,
                'published_at' => now()->subDays(50),
            ],

            // -----------------------------------------------------------------
            // Post 13: CBC Curriculum
            // -----------------------------------------------------------------
            [
                'title'           => 'Native Architectural Support for the Kenyan CBC (Competency Based Curriculum) Assessment System',
                'slug'            => 'kenya-cbc-curriculum-assessment-support',
                'category_slug'   => 'product-updates',
                'tags'            => ['CBC', 'Kenya', 'Assessments', 'Competency'],
                'seo_title'       => 'Kenyan CBC Assessment System Support in ProjectWorlds',
                'seo_description' => 'ProjectWorlds ERP includes fundamentally native support for the Kenyan Competency-Based Curriculum (CBC) utilizing robust strands, sub-strands, and competency tracking logic.',
                'seo_keywords'    => 'CBC assessment school ERP, Kenya CBC grading software, competency based curriculum',
                'excerpt'         => 'Transitioning to CBC requires tracking specific Strands, Sub-Strands, and Core Competencies across years. Instead of using visual hacks, our platform is engineered natively to support comprehensive CBC qualitative grading.',
                'content'         => '
<h2>Built for Modern Competency Frameworks</h2>
<p>Traditional examination systems rely entirely on percentage summation and broad letter grades. However, modern educational frameworks—most notably Kenya\'s official <strong>Competency Based Curriculum (CBC)</strong>—demand a brutal structural paradigm shift toward continuous qualitative tracking. Students aren\'t measured by what they memorize, but by what they can fundamentally <em>do</em>.</p>

<h2>The Problem with Legacy Systems</h2>
<p>Most legacy ERPs attempt to force CBC grading by creating fake "exams" and hiding the percentages to look like competencies. This creates a logistical nightmare for teachers trying to track specific behavioral sub-strands across a term.</p>

<h2>Our Pure Native Implementation</h2>
<p>The ProjectWorlds backend introduces native database architecture built specifically for the CBC methodology. We moved far beyond standard mark sheets:</p>

<ul>
    <li><strong>Strands & Sub-Strands Definition:</strong> Create highly customized learning areas and specific sub-strands that teachers can assess and grade autonomously throughout the year.</li>
    <li><strong>Explicit Competency Qualitative Scoring:</strong> Teachers drop the percentage mindset. They assign direct qualitative metrics (e.g., <em>Exceeding Expectations, Meeting, Approaching, or Below Expectations</em>) across very narrow track subjects.</li>
    <li><strong>Student CBC Portfolios:</strong> The system maintains comprehensive central portfolios and designated <em>CBC Pathways</em> to monitor a single student\'s progression over multiple academic years seamlessly.</li>
    <li><strong>Government-Compliant Report Cards:</strong> Since the underlying data is stored as true qualitative competencies rather than masked integers, our Report Generation engine prints stunning visual rubrics that comply perfectly with standard government-prescribed structural formatting.</li>
</ul>

<blockquote>A school system shouldn\'t fight against government policy changes; it should embrace them. Our native module brings absolute clarity to CBC execution.</blockquote>
',
                'is_published' => true,
                'published_at' => now()->subDays(55),
            ],

            // -----------------------------------------------------------------
            // Post 14: Fees & Finance
            // -----------------------------------------------------------------
            [
                'title'           => 'Mastering Revenue with the ProjectWorlds Finance & Fee Management Ecosystem',
                'slug'            => 'comprehensive-finance-fee-management-school-erp',
                'category_slug'   => 'school-management',
                'tags'            => ['Finance', 'Fees', 'Payments', 'Revenue', 'Accounting'],
                'seo_title'       => 'School ERP Fee Management & Finance System — ProjectWorlds',
                'seo_description' => 'Eliminate revenue leakage and automate fee collection. Explore our comprehensive module handling Fee Groups, Types, Discounts, Due Slips, and Gateway integrations.',
                'seo_keywords'    => 'school fee management software, school finance ERP, online fee collection school, fee tracking system',
                'excerpt'         => 'Stop chasing parents for late payments. Discover how our Finance & Fees module completely automates fee assignments, dynamic discounts, due slip generation, and global online transactions.',
                'content'         => '
<h2>The Revenue Backbone of Your Institution</h2>
<p>Tracking finances manually using external accounting software or spreadsheets always leads to one inevitable outcome: <strong>revenue leakage</strong>. When the academic database is disconnected from the financial ledger, administrators lose track of outstanding dues, siblings miss out on automated discounts, and generating transparent receipts becomes an administrative nightmare.</p>

<p>The <strong>Finance & Fees Module</strong> in ProjectWorlds ERP is an enterprise-grade accounting engine designed specifically for the complex billing logic of educational institutions.</p>

<h2>Architectural Billing Flexibility</h2>
<p>Schools do not bill like standard businesses. A single student might be liable for <em>Tuition</em>, <em>Transport</em>, <em>Hostel</em>, and <em>Exam Fees</em> simultaneously. Our system breaks this complexity down into configurable blocks:</p>

<table class="table table-bordered">
    <thead>
        <tr>
            <th>Billing Component</th>
            <th>How It Operates</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>Fee Types & Groups</strong></td>
            <td>Define granular <em>Fee Types</em> (e.g., "Annual Sports Fee", "Monthly Tuition") and aggregate them into <em>Fee Groups</em> assigned to specific Classes or Batches.</td>
        </tr>
        <tr>
            <td><strong>Dynamic Fee Discounts</strong></td>
            <td>Automatically assign structural discounts like "Sibling Concession (15%)" or "Staff Child Full Waiver (100%)", applying them flawlessly during checkout.</td>
        </tr>
        <tr>
            <td><strong>Fees Carry Forward</strong></td>
            <td>At the end of the academic session, any unpaid balances are intelligently rolled over as "Arrears", blocking academic progression until the ledger is settled.</td>
        </tr>
    </tbody>
</table>

<h2>Omnichannel "Collect Fees" Pipeline</h2>
<p>When it\'s time for parents to pay, friction must be zero. The <em>Collect Fees</em> and <em>Search Due Fees</em> interfaces give accountants instant visibility into a student\'s entire financial history across all modules (including Library fines or Transport zones). Furthermore, parents can bypass the front desk entirely via the Parent App, leveraging our <strong>Online Transactions</strong> hub (integrated with Razorpay, Stripe, Paystack, and Flutterwave).</p>

<h2>Automated Recovery via Due Slips</h2>
<p>Chasing payments shouldn\'t require manual labor.</p>
<ol>
    <li>Navigate to the <strong>Generate Due Slip</strong> module.</li>
    <li>Select a Class or globally target all students with balances exceeding ₹500.</li>
    <li>The system generates beautiful, itemized PDF Due Slips containing dynamic QR Payment Links.</li>
    <li>With integration into the Notification Gateway, these due slips are blasted directly to the parents\' WhatsApp and Email in a single click.</li>
</ol>

<blockquote>"By shifting to automated Due Slips with integrated WhatsApp payment links, our fee recovery velocity increased by 42% in the first quarter alone."</blockquote>

<p>From generating detailed, verifiable receipts in <strong>All Transactions</strong> to enforcing rigid financial audit trails via <strong>Due Slip History</strong>, this module guarantees every transaction is visible, secure, and perfectly synced with the student\'s academic profile.</p>
',
                'is_published' => true,
                'published_at' => now()->subDays(60),
            ]
        ];


        // =====================================================================
        // CREATE POSTS
        // =====================================================================
        foreach ($posts as $postData) {
            $categorySlug = $postData['category_slug'];
            unset($postData['category_slug']);

            $postData['category_id'] = $categoryMap[$categorySlug]->id ?? null;
            $postData['author_id'] = $authorId;
            $postData['reading_time'] = BlogPost::calculateReadingTime($postData['content']);

            BlogPost::updateOrCreate(
                ['slug' => $postData['slug']],
                $postData
            );
        }

        $this->command?->info('✅ Blog seeded: ' . count($categories) . ' categories, ' . count($posts) . ' posts.');
    }
}
