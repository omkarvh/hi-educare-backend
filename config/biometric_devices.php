<?php

/*
|--------------------------------------------------------------------------
| Biometric Device Brand Catalog — SINGLE SOURCE OF TRUTH
|--------------------------------------------------------------------------
|
| Every supported device brand is described here ONCE. The Add-Device screen,
| the per-brand setup guides, and the API Playground all render from this file.
|
| ADDING A NEW BRAND = ADD ONE ENTRY HERE. No controller/view code changes are
| needed — that is the whole point (custom device support without touching core).
|
| The critical field is `protocol`, because it decides which integration path a
| brand ACTUALLY needs. Getting this wrong is what made the old docs misleading:
|
|   iclock     ZKTeco / eSSL / Realtime "Cloud Server (ADMS)". A tab-separated,
|              form-encoded protocol — NOT JSON. Handled by IclockController at
|              /iclock/cdata. Zero local software. Supports pushing users back.
|   json_push  A device that POSTs custom JSON to a webhook URL (TimeWatch-style).
|              Handled by BiometricWebhookController at /api/v1/biometric/push-log.
|   agent      LAN-only device reached over the ZK TCP SDK via the Windows Sync
|              Agent. Full two-way control.
|
| Placeholders {host}, {port}, {https}, {base_url}, {iclock_url}, {push_url},
| {serial} are substituted per-device by the view/playground.
|
*/

return [

    // Order here is the order shown in the brand picker.
    'brands' => [

        'zkteco' => [
            'label' => 'ZKTeco',
            'icon' => '👁️',
            'tag' => 'Popular',
            'protocol' => 'iclock',
            'menu_path' => 'Menu → Comm → Cloud Server Setting (ADMS)',
            'fields' => [
                'Server Mode' => 'ADMS',
                'Enable Domain Name' => 'Off',
                'Server Address' => '{host}',
                'Server Port' => '{port}',
                'Enable Proxy Server' => 'Off',
            ],
            'notes' => 'Speaks the ADMS (iclock) protocol — no local software needed. After saving, the device appears online here within a minute. You can then push users to it.',
        ],

        'essl' => [
            'label' => 'eSSL',
            'icon' => '🔐',
            'tag' => 'Native',
            'protocol' => 'iclock',
            'menu_path' => 'Menu → Comm → Cloud Server / ADMS',
            'fields' => [
                'Server Mode' => 'ADMS / Domain',
                'Server Address (IP)' => '{host}',
                'Server Port' => '{port}',
            ],
            'notes' => 'eSSL cloud terminals use the same iclock/ADMS protocol as ZKTeco. Enter this server as the ADMS server — do NOT use the JSON webhook URL.',
        ],

        'realtime' => [
            'label' => 'Realtime',
            'icon' => '⚡',
            'protocol' => 'iclock',
            'menu_path' => 'Menu → Comm → Cloud Server (ADMS)',
            'fields' => [
                'Server Address' => '{host}',
                'Server Port' => '{port}',
            ],
            'notes' => 'Realtime ADMS-firmware terminals use the iclock protocol. Point the Cloud Server at the ADMS server below.',
        ],

        'timewatch' => [
            'label' => 'TimeWatch',
            'icon' => '⌚',
            'tag' => 'Verified',
            'protocol' => 'json_push',
            'menu_path' => 'Menu → Network → Push Settings',
            'fields' => [
                'Push URL' => '{push_url}',
                'Content Type' => 'application/json',
                'Device Identifier' => '{serial}',
            ],
            'notes' => 'TimeWatch cloud devices POST JSON to a Push URL. Use the webhook URL below and the device serial as the identifier.',
        ],

        'mantra' => [
            'label' => 'Mantra',
            'icon' => '🖐️',
            'protocol' => 'json_push',
            'menu_path' => 'Settings → Push Server',
            'fields' => [
                'URL Endpoint' => '{push_url}',
                'Content Type' => 'application/json',
            ],
            'notes' => 'Configure the push server URL below. Send the device serial in the body or as Basic-auth username.',
        ],

        'secugen' => [
            'label' => 'SecuGen',
            'icon' => '🔒',
            'protocol' => 'json_push',
            'menu_path' => 'Network → HTTP Push',
            'fields' => [
                'URL Endpoint' => '{push_url}',
            ],
            'notes' => 'Point the HTTP push endpoint at the webhook URL below.',
        ],

        'hikvision' => [
            'label' => 'Hikvision',
            'icon' => '📹',
            'protocol' => 'json_push',
            'menu_path' => 'Network → Advanced → HTTP Listening (ISAPI)',
            'fields' => [
                'Destination URL' => '{push_url}',
                'Event Type' => 'Access Control Event',
                'Auth' => 'Digest / Basic (serial as username)',
            ],
            'notes' => 'Hikvision access terminals post ISAPI events. Set the HTTP listening host to the webhook URL. For full control, the Local Agent is recommended.',
        ],

        'other' => [
            'label' => 'Other / Generic',
            'icon' => '🔧',
            'protocol' => 'json_push',
            'menu_path' => 'Device push / webhook settings',
            'fields' => [
                'URL' => '{push_url}',
                'Method' => 'HTTP POST (JSON)',
                'Auth' => 'Bearer token / Basic / serial in body',
            ],
            'notes' => 'Any device that can POST JSON to a custom URL can integrate. Use the Playground to confirm your device\'s exact format is accepted, then contact support with the model if a field needs mapping.',
        ],
    ],

    // Human-readable protocol summaries (used by the docs + "which mode?" helper).
    'protocols' => [
        'iclock' => [
            'label' => 'Cloud Push · ADMS (iclock)',
            'endpoint' => '/iclock/cdata',
            'software' => 'None — device connects directly',
            'two_way' => true,   // supports pushing users to the device
            'blurb' => 'The device\'s built-in ADMS/Cloud-Server feature streams punches to us and fetches user enrollments back. Best for ZKTeco / eSSL / Realtime.',
        ],
        'json_push' => [
            'label' => 'Cloud Push · JSON Webhook',
            'endpoint' => '/api/v1/biometric/push-log',
            'software' => 'None — device connects directly',
            'two_way' => false,  // one-way: device → server only
            'blurb' => 'The device POSTs JSON to a webhook URL. One-way (attendance in only). Best for TimeWatch and generic HTTP-push devices.',
        ],
        'agent' => [
            'label' => 'Local Agent (LAN)',
            'endpoint' => '/api/v1/agent/*',
            'software' => 'Windows Sync Agent on a LAN PC',
            'two_way' => true,
            'blurb' => 'A small Windows app on the same network pulls punches over the ZK SDK and relays remote commands. Best for LAN-only devices and full control.',
        ],
    ],
];
