<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ReadyTemplate;

class StaffIdCardTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            // =====================================================
            // TEMPLATE 1: Classic Portrait with Barcode
            // CR-80 Portrait: 54mm × 86mm ≈ 204px × 325px
            // =====================================================
            [
                'name' => 'Classic Portrait ID (Barcode)',
                'category' => 'staff_id_card',
                'content' => '
<div style="width:204px;height:325px;border:1px solid #ddd;font-family:Arial,Helvetica,sans-serif;position:relative;background:#fff;overflow:hidden;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
    <!-- Header Banner -->
    <div style="background:linear-gradient(135deg,#1a237e 0%,#283593 100%);padding:8px 10px;text-align:center;">
        <table style="width:100%;border-collapse:collapse;">
            <tr>
                <td style="width:28px;vertical-align:middle;"><img src="[school_logo_url]" style="width:24px;height:24px;border-radius:3px;object-fit:contain;background:#fff;" alt=""></td>
                <td style="vertical-align:middle;text-align:center;padding-left:4px;">
                    <div style="color:#fff;font-size:9px;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;line-height:1.2;">[school_name]</div>
                    <div style="color:rgba(255,255,255,0.7);font-size:6px;margin-top:1px;">STAFF IDENTITY CARD</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Photo -->
    <div style="text-align:center;margin-top:10px;">
        <img src="[staff_photo_url]" style="width:70px;height:70px;border-radius:50%;border:3px solid #1a237e;object-fit:cover;background:#e8eaf6;">
    </div>

    <!-- Name & Title -->
    <div style="text-align:center;margin-top:6px;padding:0 8px;">
        <div style="font-size:12px;font-weight:bold;color:#1a237e;line-height:1.2;text-transform:uppercase;">[staff_name]</div>
        <div style="font-size:8px;color:#fff;background:#ff6f00;display:inline-block;padding:2px 8px;border-radius:10px;margin-top:3px;font-weight:bold;">[designation]</div>
    </div>

    <!-- Details -->
    <div style="margin:8px 10px 0;font-size:8px;color:#333;">
        <table style="width:100%;border-collapse:collapse;">
            <tr><td style="padding:2px 0;color:#666;width:55px;">ID No:</td><td style="padding:2px 0;font-weight:bold;">[staff_no]</td></tr>
            <tr><td style="padding:2px 0;color:#666;">Dept:</td><td style="padding:2px 0;font-weight:bold;">[department]</td></tr>
            <tr><td style="padding:2px 0;color:#666;">Phone:</td><td style="padding:2px 0;font-weight:bold;">[phone]</td></tr>
            <tr><td style="padding:2px 0;color:#666;">DOJ:</td><td style="padding:2px 0;font-weight:bold;">[date_of_joining]</td></tr>
        </table>
    </div>

    <!-- Barcode Footer -->
    <div style="position:absolute;bottom:0;left:0;right:0;text-align:center;padding:6px 15px 8px;background:#f5f5f5;border-top:1px solid #e0e0e0;">
        <img src="[barcode_url]" style="height:22px;width:80%;object-fit:contain;">
        <div style="font-size:7px;color:#666;letter-spacing:1.5px;margin-top:1px;">[staff_no]</div>
    </div>
</div>
                ',
            ],

            // =====================================================
            // TEMPLATE 2: Modern Horizontal with QR Code
            // CR-80 Landscape: 86mm × 54mm ≈ 325px × 204px
            // =====================================================
            [
                'name' => 'Modern Horizontal ID (QR Code)',
                'category' => 'staff_id_card',
                'content' => '
<table style="width:325px;height:204px;border:1px solid #ddd;font-family:Arial,Helvetica,sans-serif;background:#fff;border-collapse:collapse;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
    <tr>
        <!-- Left Panel -->
        <td style="width:105px;background:linear-gradient(180deg,#0d47a1 0%,#1565c0 100%);vertical-align:top;text-align:center;padding:12px 8px;">
            <img src="[staff_photo_url]" style="width:65px;height:65px;border-radius:50%;border:2px solid #fff;object-fit:cover;background:#bbdefb;">
            <div style="margin-top:8px;">
                <img src="[qr_code_url]" style="width:55px;height:55px;border:2px solid #fff;border-radius:4px;background:#fff;">
            </div>
            <div style="font-size:6px;color:rgba(255,255,255,0.7);margin-top:4px;">[staff_no]</div>
        </td>
        <!-- Right Panel -->
        <td style="vertical-align:top;padding:10px 12px;">
            <!-- School name bar -->
            <div style="font-size:7px;color:#0d47a1;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;border-bottom:2px solid #0d47a1;padding-bottom:4px;margin-bottom:6px;">
                <img src="[school_logo_url]" style="height:12px;vertical-align:middle;margin-right:3px;object-fit:contain;" alt="">[school_name]
            </div>

            <div style="font-size:13px;font-weight:bold;color:#1a1a1a;line-height:1.2;text-transform:uppercase;">[staff_name]</div>
            <div style="font-size:8px;color:#fff;background:#e65100;display:inline-block;padding:1px 6px;border-radius:3px;margin-top:2px;font-weight:bold;">[designation]</div>

            <table style="width:100%;border-collapse:collapse;margin-top:8px;font-size:7.5px;color:#333;">
                <tr><td style="padding:2px 0;color:#777;width:45px;">Dept:</td><td style="padding:2px 0;font-weight:600;">[department]</td></tr>
                <tr><td style="padding:2px 0;color:#777;">Phone:</td><td style="padding:2px 0;font-weight:600;">[phone]</td></tr>
                <tr><td style="padding:2px 0;color:#777;">DOJ:</td><td style="padding:2px 0;font-weight:600;">[date_of_joining]</td></tr>
                <tr><td style="padding:2px 0;color:#777;">Blood:</td><td style="padding:2px 0;font-weight:600;">[blood_group]</td></tr>
            </table>
        </td>
    </tr>
</table>
                ',
            ],

            // =====================================================
            // TEMPLATE 3: Corporate Vertical with Gradient
            // CR-80 Portrait: 54mm × 86mm ≈ 204px × 325px
            // =====================================================
            [
                'name' => 'Corporate Gradient ID (Barcode)',
                'category' => 'staff_id_card',
                'content' => '
<div style="width:204px;height:325px;border:1px solid #ccc;font-family:Arial,Helvetica,sans-serif;position:relative;background:#fff;overflow:hidden;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
    <!-- Gradient Header -->
    <div style="background:linear-gradient(135deg,#004d40 0%,#00695c 50%,#00897b 100%);height:85px;position:relative;">
        <div style="text-align:center;padding-top:8px;">
            <img src="[school_logo_url]" style="height:18px;object-fit:contain;" alt="">
            <div style="color:#fff;font-size:8px;font-weight:bold;text-transform:uppercase;letter-spacing:1px;margin-top:2px;">[school_name]</div>
            <div style="color:rgba(255,255,255,0.6);font-size:6px;margin-top:1px;">EMPLOYEE IDENTITY CARD</div>
        </div>
    </div>

    <!-- Photo (overlapping header) -->
    <div style="text-align:center;margin-top:-32px;">
        <img src="[staff_photo_url]" style="width:64px;height:64px;border-radius:50%;border:3px solid #fff;object-fit:cover;background:#e0f2f1;box-shadow:0 2px 6px rgba(0,0,0,0.2);">
    </div>

    <!-- Name -->
    <div style="text-align:center;margin-top:5px;padding:0 10px;">
        <div style="font-size:11px;font-weight:bold;color:#004d40;text-transform:uppercase;line-height:1.2;">[staff_name]</div>
        <div style="font-size:8px;color:#00695c;font-weight:600;margin-top:2px;">[designation] · [department]</div>
    </div>

    <!-- Details -->
    <div style="margin:8px 12px 0;font-size:7.5px;color:#333;">
        <table style="width:100%;border-collapse:collapse;">
            <tr>
                <td style="padding:3px 0;border-bottom:1px solid #e0e0e0;color:#666;width:50%;">Employee ID</td>
                <td style="padding:3px 0;border-bottom:1px solid #e0e0e0;font-weight:bold;text-align:right;">[staff_no]</td>
            </tr>
            <tr>
                <td style="padding:3px 0;border-bottom:1px solid #e0e0e0;color:#666;">Contact</td>
                <td style="padding:3px 0;border-bottom:1px solid #e0e0e0;font-weight:bold;text-align:right;">[phone]</td>
            </tr>
            <tr>
                <td style="padding:3px 0;border-bottom:1px solid #e0e0e0;color:#666;">Joined</td>
                <td style="padding:3px 0;border-bottom:1px solid #e0e0e0;font-weight:bold;text-align:right;">[date_of_joining]</td>
            </tr>
            <tr>
                <td style="padding:3px 0;color:#666;">Blood Group</td>
                <td style="padding:3px 0;font-weight:bold;text-align:right;">[blood_group]</td>
            </tr>
        </table>
    </div>

    <!-- Barcode Footer -->
    <div style="position:absolute;bottom:0;left:0;right:0;text-align:center;padding:5px 20px 7px;background:linear-gradient(135deg,#004d40,#00695c);border-top:1px solid #004d40;">
        <img src="[barcode_url]" style="height:20px;width:75%;object-fit:contain;filter:invert(1);">
        <div style="font-size:6px;color:rgba(255,255,255,0.7);letter-spacing:1.5px;margin-top:1px;">[staff_no]</div>
    </div>
</div>
                ',
            ],

            // =====================================================
            // TEMPLATE 4: Minimalist Landscape with Barcode
            // CR-80 Landscape: 86mm × 54mm ≈ 325px × 204px
            // =====================================================
            [
                'name' => 'Minimalist Landscape ID (Barcode)',
                'category' => 'staff_id_card',
                'content' => '
<table style="width:325px;height:204px;border:1px solid #e0e0e0;font-family:Arial,Helvetica,sans-serif;background:#fff;border-collapse:collapse;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
    <tr>
        <!-- Photo Column -->
        <td style="width:90px;vertical-align:middle;text-align:center;padding:10px;background:#fafafa;border-right:1px solid #eee;">
            <img src="[staff_photo_url]" style="width:72px;height:72px;border-radius:6px;object-fit:cover;border:1px solid #ddd;background:#f0f0f0;">
            <div style="margin-top:6px;">
                <img src="[school_logo_url]" style="height:14px;object-fit:contain;opacity:0.7;" alt="">
            </div>
        </td>
        <!-- Details Column -->
        <td style="vertical-align:top;padding:10px 12px;position:relative;">
            <!-- Accent Line -->
            <div style="width:30px;height:3px;background:#d32f2f;border-radius:2px;margin-bottom:6px;"></div>

            <div style="font-size:12px;font-weight:bold;color:#212121;text-transform:uppercase;line-height:1.2;">[staff_name]</div>
            <div style="font-size:8px;color:#d32f2f;font-weight:600;margin-top:2px;">[designation]</div>

            <table style="width:100%;border-collapse:collapse;margin-top:6px;font-size:7.5px;color:#444;">
                <tr><td style="padding:2px 0;color:#888;width:40px;">ID:</td><td style="padding:2px 0;font-weight:bold;">[staff_no]</td></tr>
                <tr><td style="padding:2px 0;color:#888;">Dept:</td><td style="padding:2px 0;font-weight:600;">[department]</td></tr>
                <tr><td style="padding:2px 0;color:#888;">Phone:</td><td style="padding:2px 0;font-weight:600;">[phone]</td></tr>
            </table>

            <!-- Barcode at bottom -->
            <div style="margin-top:10px;text-align:center;">
                <img src="[barcode_url]" style="height:20px;width:90%;object-fit:contain;">
                <div style="font-size:6px;color:#999;letter-spacing:1px;margin-top:1px;">[staff_no] · [school_name]</div>
            </div>
        </td>
    </tr>
</table>
                ',
            ],

            // =====================================================
            // TEMPLATE 5: Elegant Portrait with QR Code
            // CR-80 Portrait: 54mm × 86mm ≈ 204px × 325px
            // =====================================================
            [
                'name' => 'Elegant Portrait ID (QR Code)',
                'category' => 'staff_id_card',
                'content' => '
<div style="width:204px;height:325px;border:1px solid #ddd;font-family:Arial,Helvetica,sans-serif;position:relative;background:#fff;overflow:hidden;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
    <!-- Header -->
    <div style="background:linear-gradient(135deg,#37474f 0%,#455a64 100%);padding:8px 10px;text-align:center;">
        <table style="width:100%;border-collapse:collapse;">
            <tr>
                <td style="width:22px;vertical-align:middle;"><img src="[school_logo_url]" style="width:20px;height:20px;border-radius:3px;object-fit:contain;background:#fff;" alt=""></td>
                <td style="vertical-align:middle;text-align:center;padding-left:4px;">
                    <div style="color:#fff;font-size:8px;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;">[school_name]</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Photo -->
    <div style="text-align:center;margin-top:10px;">
        <img src="[staff_photo_url]" style="width:68px;height:68px;border-radius:6px;border:2px solid #37474f;object-fit:cover;background:#eceff1;">
    </div>

    <!-- Name & Title -->
    <div style="text-align:center;margin-top:6px;padding:0 8px;">
        <div style="font-size:11px;font-weight:bold;color:#263238;line-height:1.2;text-transform:uppercase;">[staff_name]</div>
        <div style="font-size:7.5px;color:#546e7a;font-weight:600;margin-top:2px;">[designation] · [department]</div>
    </div>

    <!-- Details -->
    <div style="margin:6px 12px 0;font-size:7.5px;color:#333;">
        <table style="width:100%;border-collapse:collapse;">
            <tr><td style="padding:2px 0;color:#78909c;">ID No:</td><td style="padding:2px 0;font-weight:bold;text-align:right;">[staff_no]</td></tr>
            <tr><td style="padding:2px 0;color:#78909c;">Phone:</td><td style="padding:2px 0;font-weight:bold;text-align:right;">[phone]</td></tr>
            <tr><td style="padding:2px 0;color:#78909c;">DOJ:</td><td style="padding:2px 0;font-weight:bold;text-align:right;">[date_of_joining]</td></tr>
        </table>
    </div>

    <!-- QR Code Footer -->
    <div style="position:absolute;bottom:0;left:0;right:0;text-align:center;padding:6px 10px 8px;background:#f5f5f5;border-top:1px solid #e0e0e0;">
        <table style="width:100%;border-collapse:collapse;">
            <tr>
                <td style="text-align:left;vertical-align:bottom;">
                    <div style="font-size:6px;color:#999;">Valid: [current_date]</div>
                    <div style="font-size:5px;color:#bbb;margin-top:1px;">[school_address]</div>
                </td>
                <td style="text-align:right;width:45px;">
                    <img src="[qr_code_url]" style="width:38px;height:38px;border:1px solid #e0e0e0;border-radius:3px;">
                </td>
            </tr>
        </table>
    </div>
</div>
                ',
            ],

            // =====================================================
            // TEMPLATE 6: Dual-Tone Horizontal with QR
            // CR-80 Landscape: 86mm × 54mm ≈ 325px × 204px
            // =====================================================
            [
                'name' => 'Dual-Tone Horizontal ID (QR Code)',
                'category' => 'staff_id_card',
                'content' => '
<table style="width:325px;height:204px;border:1px solid #ddd;font-family:Arial,Helvetica,sans-serif;background:#fff;border-collapse:collapse;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
    <tr>
        <!-- Left Panel: Dark -->
        <td style="width:115px;background:linear-gradient(180deg,#1b1b2f 0%,#162447 100%);vertical-align:top;text-align:center;padding:12px 8px;">
            <img src="[school_logo_url]" style="height:16px;object-fit:contain;margin-bottom:8px;" alt="">
            <img src="[staff_photo_url]" style="width:62px;height:62px;border-radius:50%;border:2px solid #e43f5a;object-fit:cover;background:#1f4068;">
            <div style="margin-top:6px;">
                <img src="[qr_code_url]" style="width:48px;height:48px;border-radius:4px;background:#fff;padding:2px;">
            </div>
            <div style="font-size:5px;color:rgba(255,255,255,0.5);margin-top:3px;">[staff_no]</div>
        </td>
        <!-- Right Panel: Light -->
        <td style="vertical-align:top;padding:12px 12px 8px;">
            <div style="font-size:6px;color:#e43f5a;font-weight:bold;text-transform:uppercase;letter-spacing:1px;">[school_name]</div>
            <div style="width:25px;height:2px;background:#e43f5a;margin:4px 0 6px;border-radius:1px;"></div>

            <div style="font-size:13px;font-weight:bold;color:#1b1b2f;line-height:1.2;text-transform:uppercase;">[staff_name]</div>
            <div style="font-size:8px;color:#e43f5a;font-weight:600;margin-top:2px;">[designation]</div>

            <table style="width:100%;border-collapse:collapse;margin-top:8px;font-size:7.5px;color:#333;">
                <tr><td style="padding:2px 0;color:#888;width:45px;">ID:</td><td style="padding:2px 0;font-weight:600;">[staff_no]</td></tr>
                <tr><td style="padding:2px 0;color:#888;">Dept:</td><td style="padding:2px 0;font-weight:600;">[department]</td></tr>
                <tr><td style="padding:2px 0;color:#888;">Phone:</td><td style="padding:2px 0;font-weight:600;">[phone]</td></tr>
                <tr><td style="padding:2px 0;color:#888;">DOJ:</td><td style="padding:2px 0;font-weight:600;">[date_of_joining]</td></tr>
            </table>

            <div style="margin-top:8px;padding-top:4px;border-top:1px solid #eee;text-align:right;">
                <img src="[signature_url]" style="height:16px;opacity:0.6;" alt="">
                <div style="font-size:5px;color:#aaa;">Authorized Signatory</div>
            </div>
        </td>
    </tr>
</table>
                ',
            ],
        ];

        foreach ($templates as $tmpl) {
            ReadyTemplate::updateOrCreate(
                ['name' => $tmpl['name']],
                $tmpl
            );

            // Seed for ALL existing schools
            $schools = \App\Models\School::all();
            foreach ($schools as $school) {
                \App\Models\Certificate::firstOrCreate(
                    [
                        'name' => $tmpl['name'],
                        'school_id' => $school->id,
                        'type' => 'staff_id_card'
                    ],
                    [
                        'content' => $tmpl['content'],
                    ]
                );
            }
        }
    }
}
