<?php

/*
|--------------------------------------------------------------------------
| Settings Command Center — Section Registry
|--------------------------------------------------------------------------
|
| Single source of truth for the superadmin "Settings Command Center" drawer.
| The left nav, the AJAX panel loader (SettingsHubController@section) and the
| link-cards all read from here.
|
| Each section declares a `mode`:
|   'native' — a panel loaded via AJAX and saved inline (fetch -> toast). It
|              renders either a purpose-built view (`view` => sections/<x>.blade.php)
|              OR an EXISTING settings tab partial (`partial` => full view name),
|              so most platform settings are reused as-is with no rebuild.
|   'link'   — a docs card (_link_card.blade.php) that opens the existing full
|              page via `open_route`. Used for JS-heavy pages (Test buttons that
|              need their modals, browser face enrollment, the updater, etc.).
|
| Flip `mode`/swap `partial` here to recompose the center — nothing else changes.
|
*/

return [

    'groups' => [

        [
            'label' => 'Look & Feel',
            'sections' => [

                'appearance' => [
                    'label' => 'Appearance', 'icon' => 'fas fa-paint-brush', 'mode' => 'native',
                    'view' => 'appearance',
                    'open_route' => 'superadmin.theme.index',
                    'blurb' => 'Dashboard theme, dark mode, sidebar & navbar styling and brand colors.',
                ],

                'branding' => [
                    'label' => 'App Branding', 'icon' => 'fas fa-fingerprint', 'mode' => 'native',
                    'view' => 'branding',
                    'open_route' => 'superadmin.settings.index',
                    'required' => ['branding_dynamic_enabled'],
                    'blurb' => 'White-label the mobile apps — name, logo and brand palette.',
                ],

                'terminology' => [
                    'label' => 'Academic Wording', 'icon' => 'fas fa-language', 'mode' => 'native',
                    'view' => 'terminology',
                    'open_route' => 'superadmin.settings.index',
                    'blurb' => 'Master switch + platform default for Class/Section/Subject wording.',
                ],

                'dashboard_themes' => [
                    'label' => 'Dashboard Themes', 'icon' => 'fas fa-th-large', 'mode' => 'native',
                    'partial' => 'superadmin.settings._tab_dashboard',
                    'open_route' => 'superadmin.settings.index',
                    'blurb' => 'Which dashboard color themes schools may pick, and the default.',
                ],

            ],
        ],

        [
            'label' => 'Platform',
            'sections' => [

                'general' => [
                    'label' => 'General', 'icon' => 'fas fa-sliders-h', 'mode' => 'native',
                    'view' => 'general',
                    'open_route' => 'superadmin.settings.index',
                    'required' => ['app_name'],
                    'blurb' => 'Platform name, footer, default currency and country.',
                ],

                'registration' => [
                    'label' => 'Registration & Security', 'icon' => 'fas fa-user-shield', 'mode' => 'native',
                    'partial' => 'superadmin.settings._tab_registration',
                    'open_route' => 'superadmin.settings.index',
                    'required' => ['reg_math_captcha_enabled'],
                    'blurb' => 'Email/OTP verification, captcha and face login.',
                ],

                'subscriptions' => [
                    'label' => 'Subscriptions', 'icon' => 'fas fa-sync-alt', 'mode' => 'native',
                    'partial' => 'superadmin.settings._tab_subscriptions',
                    'open_route' => 'superadmin.settings.index',
                    'required' => ['sub_reminder_days'],
                    'blurb' => 'Renewal reminders, grace period and multi-channel billing alerts.',
                ],

                'app_distribution' => [
                    'label' => 'App Distribution', 'icon' => 'fas fa-mobile-alt', 'mode' => 'link',
                    'open_route' => 'superadmin.app-distribution.index',
                    'blurb' => 'Upload APK / Windows installers and set store links so panels can offer the apps.',
                    'bullets' => [
                        'Chunked upload for large APK / EXE files',
                        'Play Store / App Store links per app',
                        'Choose which audiences see each download',
                    ],
                ],

                'payment_settings' => [
                    'label' => 'Payment Settings', 'icon' => 'fas fa-money-check-alt', 'mode' => 'native',
                    'partial' => 'superadmin.settings._tab_payments',
                    'open_route' => 'superadmin.settings.index',
                    'required' => ['platform_payment_mode'],
                    'blurb' => 'Platform payment mode (sandbox/live) and default currency.',
                ],

            ],
        ],

        [
            'label' => 'Payments & Messaging',
            'sections' => [

                'payments' => [
                    'label' => 'Payment Gateways', 'icon' => 'fas fa-credit-card', 'mode' => 'link',
                    'open_route' => 'superadmin.gateways.index',
                    'required' => ['@active_gateways'],
                    'blurb' => 'Configure the 40+ payment gateways schools can use to collect fees.',
                    'bullets' => [
                        'Activate / deactivate gateways per region',
                        'Enter live & sandbox API credentials in a side drawer',
                        'Copy webhook URLs and run test transactions',
                    ],
                ],

                'whatsapp' => [
                    'label' => 'WhatsApp Gateway', 'icon' => 'fab fa-whatsapp', 'mode' => 'native',
                    'partial' => 'superadmin.settings._tab_whatsapp',
                    'open_route' => 'superadmin.settings.index',
                    'required' => ['platform_whatsapp_api_key'],
                    'blurb' => 'Platform WhatsApp API URL, key and sender for OTP & alerts.',
                ],

                'sms' => [
                    'label' => 'SMS Gateways', 'icon' => 'fas fa-sms', 'mode' => 'link',
                    'open_route' => 'superadmin.sms-gateways.index',
                    'required' => ['@sms_gateways'],
                    'blurb' => 'Manage the SMS providers used for platform notifications and OTP.',
                    'bullets' => ['Add and configure SMS gateway credentials', 'Send a test SMS to verify delivery'],
                ],

                'mail' => [
                    'label' => 'Mail (SMTP)', 'icon' => 'fas fa-envelope', 'mode' => 'link',
                    'open_route' => 'superadmin.settings.index',
                    'required' => ['mail_host'],
                    'blurb' => 'Outgoing email server settings, with a live "send test email" tool.',
                    'bullets' => ['Set SMTP host, port, encryption and credentials', 'Send a test email to confirm delivery'],
                ],

                'push' => [
                    'label' => 'Push Notifications', 'icon' => 'fas fa-bell', 'mode' => 'link',
                    'open_route' => 'superadmin.settings.index',
                    'required' => ['fcm_service_account_file'],
                    'blurb' => 'Firebase Cloud Messaging keys, with a test-push tool.',
                    'bullets' => ['Configure the FCM server credentials', 'Fire a test push to verify setup'],
                ],

                'telegram' => [
                    'label' => 'Telegram Bot', 'icon' => 'fab fa-telegram', 'mode' => 'link',
                    'open_route' => 'superadmin.settings.index',
                    'required' => ['telegram_bot_token'],
                    'blurb' => 'Telegram bot token & chat, with validate and test-message tools.',
                    'bullets' => ['Validate the bot token', 'Send a test Telegram message'],
                ],

                'notifications' => [
                    'label' => 'Notification Types', 'icon' => 'fas fa-bullhorn', 'mode' => 'link',
                    'open_route' => 'superadmin.notification-types.index',
                    'blurb' => 'Control which events notify users and edit per-channel templates.',
                    'bullets' => ['Toggle notification types on / off', 'Edit SMS / WhatsApp / push templates'],
                ],

            ],
        ],

        [
            'label' => 'Communications',
            'sections' => [

                'comms' => [
                    'label' => 'Meta / DLT Config', 'icon' => 'fas fa-cog', 'mode' => 'native',
                    'partial' => 'superadmin.settings._tab_comms',
                    'open_route' => 'superadmin.settings.index',
                    'required' => ['platform_meta_phone_number_id'],
                    'blurb' => 'Platform Meta WhatsApp + DLT SMS credentials for the comms wallet.',
                ],

                'comms_wallet' => [
                    'label' => 'Comms Wallet', 'icon' => 'fas fa-wallet', 'mode' => 'link',
                    'open_route' => 'superadmin.comms.wallets.index',
                    'blurb' => 'Platform-owned WhatsApp / SMS resale — wallets and rate cards.',
                    'bullets' => ['Review and adjust per-school wallet balances', 'Set rate cards for each channel'],
                ],

            ],
        ],

        [
            'label' => 'Advanced',
            'sections' => [

                'menus' => [
                    'label' => 'Menu Builder', 'icon' => 'fas fa-sitemap', 'mode' => 'link',
                    'open_route' => 'superadmin.master-menu.index',
                    'blurb' => 'Design the sidebar menu structure schools see, per role.',
                ],

                'ai' => [
                    'label' => 'AI Management', 'icon' => 'fas fa-robot', 'mode' => 'link',
                    'open_route' => 'superadmin.ai-analytics.index',
                    'blurb' => 'Usage analytics, model limits and AI feature configuration.',
                ],

                'face' => [
                    'label' => 'Face Vectors', 'icon' => 'fas fa-camera', 'mode' => 'link',
                    'open_route' => 'superadmin.face-vectors.index',
                    'blurb' => 'Browser-based face enrollment for face-login across schools.',
                    'bullets' => ['Enroll and manage face vectors per school', 'Check the Node worker and run enrollment cron'],
                ],

                'api_docs' => [
                    'label' => 'API Documentation', 'icon' => 'fas fa-plug', 'mode' => 'link',
                    'open_route' => 'superadmin.api-docs.index',
                    'blurb' => 'Live catalog of every API endpoint — auth, module gates, permissions and sample requests.',
                    'bullets' => [
                        'Browse & search all mobile-app / agent / webhook endpoints',
                        'Export as Postman collection or OpenAPI spec',
                    ],
                ],

                'server' => [
                    'label' => 'Server Health', 'icon' => 'fas fa-heartbeat', 'mode' => 'link',
                    'open_route' => 'superadmin.health.index',
                    'blurb' => 'Live server monitoring, self-tests, diagnostics, cache tools and storage fixes.',
                    'bullets' => ['CPU / RAM / disk / database vitals and capacity', 'Run diagnostics, clear caches and re-link storage'],
                ],

            ],
        ],

    ],

];
