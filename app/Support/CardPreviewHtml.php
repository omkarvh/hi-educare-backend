<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Renders a card/certificate template's own markup as a previewable sample —
 * the fallback for designs that have no saved thumbnail, so a design is never
 * a blank grey box you have to print to identify.
 *
 * One definition of the sample values: the ID Cards module uses it for both the
 * live preview panel and the Card Designs shelf.
 */
final class CardPreviewHtml
{
    /** Placeholder → sample value. Image tags point at the bundled stand-ins. */
    private const SAMPLES = [
        '[student_name]'   => 'STUDENT NAME',
        '[first_name]'     => 'STUDENT',
        '[last_name]'      => 'NAME',
        '[father_name]'    => 'FATHER NAME',
        '[mother_name]'    => 'MOTHER NAME',
        '[admission_no]'   => 'ADM-XXXX',
        '[roll_no]'        => 'ROLL-XX',
        '[class_section]'  => 'Class X (A)',
        '[class]'          => 'Class X',
        '[section]'        => 'A',
        '[dob]'            => 'dd-mm-yyyy',
        '[admission_date]' => 'dd-mm-yyyy',
        '[blood_group]'    => 'O+',
        '[address]'        => 'Sample address, City',
        '[student_phone]'  => '90000 00000',
        '[father_phone]'   => '90000 00000',
        '[phone]'          => '90000 00000',
        '[house]'          => 'Blue House',
        '[academic_session]' => '2026-2027',
        '[current_date]'   => 'dd MMMM, yyyy',
        '[school_name]'    => 'School Name',
        '[school_address]' => 'School Address, City',
        '[school_phone]'   => '90000 00000',
        '[school_email]'   => 'school@example.com',
        '[staff_name]'     => 'STAFF NAME',
        '[staff_no]'       => 'STF-XXXX',
        '[designation]'    => 'DESIGNATION',
        '[department]'     => 'DEPARTMENT',
        '[email]'          => 'staff@example.com',
        '[date_of_joining]' => 'dd-mm-yyyy',

        '[school_logo_url]' => '/local-cdn-cache/images/placeholder-logo.svg',
        '[logo]'            => '/local-cdn-cache/images/placeholder-logo.svg',

        '[student_photo_url]' => '/local-cdn-cache/images/placeholder-avatar.svg',
        '[staff_photo_url]'   => '/local-cdn-cache/images/placeholder-avatar.svg',
        '[father_photo_url]'  => '/local-cdn-cache/images/placeholder-avatar.svg',
        '[mother_photo_url]'  => '/local-cdn-cache/images/placeholder-avatar.svg',
        '[photo]'             => '/local-cdn-cache/images/placeholder-avatar.svg',
        '[avatar]'            => '/local-cdn-cache/images/placeholder-avatar.svg',
        '[principal_signature_url]' => '/local-cdn-cache/images/placeholder-avatar.svg',
        '[signature_url]'     => '/local-cdn-cache/images/placeholder-avatar.svg',

        '[qr_code_url]'         => '/local-cdn-cache/images/placeholder-qr.svg',
        '[barcode_url]'         => '/local-cdn-cache/images/placeholder-qr.svg',
        '[qr_code]'             => '/local-cdn-cache/images/placeholder-qr.svg',
        '[barcode]'             => '/local-cdn-cache/images/placeholder-qr.svg',
        '[secure_attendance_qr]' => '/local-cdn-cache/images/placeholder-qr.svg',
    ];

    /**
     * Sample-substituted, self-centering markup for an iframe `srcdoc`.
     * Returns null when the template has nothing to render.
     */
    public static function sample(?string $content, float $zoom = 0.45, string $align = 'center'): ?string
    {
        if (empty($content)) {
            return null;
        }

        $body = str_replace(
            array_keys(self::SAMPLES),
            array_values(self::SAMPLES),
            html_entity_decode($content, ENT_QUOTES, 'UTF-8')
        );

        return '<style>html,body{margin:0}body{padding:8px;display:flex;justify-content:center;'
            . 'align-items:' . ($align === 'start' ? 'flex-start' : 'center') . ';min-height:100vh;'
            . 'box-sizing:border-box;zoom:' . $zoom . ';}</style>' . $body;
    }
}
