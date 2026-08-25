<?php

declare(strict_types=1);

namespace App\Services;

/**
 * The built-in admit card designs, in one place.
 *
 * Both the gallery seeder and AdmitCardFallbackService need this markup, and a
 * design that exists in two files is a design that will diverge — so the HTML
 * lives here and both read it.
 *
 * House rules for anything added here:
 *  - Inline styles only. The markup is edited in Summernote and printed through
 *    Chrome, DomPDF and the browser print dialog; none of them share a CSS
 *    context, and a <style> block does not survive a WYSIWYG round-trip.
 *  - No remote assets. A single remote <img> or url() stalls the headless-Chrome
 *    render and silently drops the job to DomPDF.
 *  - Page framing (margins, page breaks, the Print button) belongs to the print
 *    wrapper view, not to a design.
 */
class AdmitCardTemplateLibrary
{
    /**
     * Every design offered in the gallery, newest-school-friendly first.
     *
     * @return array<int, array{name: string, description: string, html: string}>
     */
    public function all(): array
    {
        return [
            [
                'name'        => 'Classic Admit Card',
                'description' => 'The standard bordered card: logo watermark, student details with photo, full exam schedule and instructions.',
                'html'        => $this->classicHtml(),
            ],
            [
                'name'        => 'Board Style Admit Card',
                'description' => 'Formal board-examination look with a hall ticket number strip and a boxed candidate declaration.',
                'html'        => $this->boardStyleHtml(),
            ],
            [
                'name'        => 'Compact Hall Ticket',
                'description' => 'Half-page ticket for schools that print two candidates per A4 sheet. Schedule only, no instructions block.',
                'html'        => $this->compactHtml(),
            ],
        ];
    }

    /**
     * The design every school starts on — a placeholder-driven copy of the admit
     * card the panel used to hard-code.
     *
     * One deliberate difference: the old card's top-right header cell was empty,
     * carrying only the comment "Placeholder for QR Code if needed". It now holds
     * the verification QR. That is the single visible change on upgrade.
     */
    public function classicHtml(): string
    {
        return <<<'HTML'
<div style="position: relative; font-family: Arial, sans-serif; color: #000; background: #fff; border: 2px solid #000; padding: 30px; box-sizing: border-box; overflow: hidden;">

    <!-- Watermark -->
    <!-- IF:has_logo -->
    <div style="position: absolute; top: 30%; left: 20%; opacity: 0.08;">
        <img src="[school_logo_url]" alt="" style="width: 400px; height: auto; filter: grayscale(100%);">
    </div>
    <!-- ENDIF -->

    <div style="position: relative;">

        <!-- ─── Header ─── -->
        <table style="width: 100%; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px;">
            <tbody><tr>
                <td style="width: 15%; vertical-align: middle;"><img src="[school_logo_url]" alt="" style="width: 90px; height: auto;"></td>
                <td style="width: 70%; text-align: center; vertical-align: middle;">
                    <h2 style="font-size: 26px; font-weight: bold; margin: 0; text-transform: uppercase; color: #000;">[school_name]</h2>
                    <p style="font-size: 14px; margin: 5px 0 0 0; color: #333;">[school_address]</p>
                </td>
                <td style="width: 15%; text-align: right; vertical-align: middle;">
                    <img src="[admit_card_qr]" alt="" style="width: 70px; height: 70px;">
                </td>
            </tr></tbody>
        </table>

        <div style="text-align: center; font-size: 18px; font-weight: bold; margin: 15px 0 20px 0; text-transform: uppercase; letter-spacing: 1px; color: #000;">
            ADMIT CARD OF [exam_name_upper]
        </div>

        <!-- ─── Candidate details + photo ─── -->
        <table style="width: 100%; margin-bottom: 20px;">
            <tbody><tr>
                <td style="width: 75%; vertical-align: top;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tbody>
                            <tr><td style="padding: 6px 0; font-size: 15px; font-weight: bold; width: 160px;">Student Name</td><td style="padding: 6px 0; font-size: 15px;">: <strong>[student_name]</strong></td></tr>
                            <tr><td style="padding: 6px 0; font-size: 15px; font-weight: bold;">Mother's Name</td><td style="padding: 6px 0; font-size: 15px;">: [mother_name]</td></tr>
                            <tr><td style="padding: 6px 0; font-size: 15px; font-weight: bold;">Father's Name</td><td style="padding: 6px 0; font-size: 15px;">: [father_name]</td></tr>
                            <tr><td style="padding: 6px 0; font-size: 15px; font-weight: bold;">[term_class] &amp; [term_section]</td><td style="padding: 6px 0; font-size: 15px;">: [class_name] - [section_name]</td></tr>
                            <tr><td style="padding: 6px 0; font-size: 15px; font-weight: bold;">Admission No.</td><td style="padding: 6px 0; font-size: 15px;">: [admission_no]</td></tr>
                            <tr><td style="padding: 6px 0; font-size: 15px; font-weight: bold;">Roll No.</td><td style="padding: 6px 0; font-size: 15px;">: [roll_no]</td></tr>
                            <tr><td style="padding: 6px 0; font-size: 15px; font-weight: bold;">Date of Birth</td><td style="padding: 6px 0; font-size: 15px;">: [dob]</td></tr>
                            <!-- IF:exam_centre -->
                            <tr><td style="padding: 6px 0; font-size: 15px; font-weight: bold;">Exam Centre</td><td style="padding: 6px 0; font-size: 15px;">: [exam_centre]</td></tr>
                            <!-- ENDIF -->
                            <!-- IF:reporting_time -->
                            <tr><td style="padding: 6px 0; font-size: 15px; font-weight: bold;">Reporting Time</td><td style="padding: 6px 0; font-size: 15px;">: [reporting_time]</td></tr>
                            <!-- ENDIF -->
                        </tbody>
                    </table>
                </td>
                <!-- IF:show_photo -->
                <td style="width: 150px; text-align: right; vertical-align: top;">
                    <!-- IF:has_photo -->
                    <img src="[student_photo_url]" alt="" style="width: 110px; height: 140px; object-fit: cover; border: 1px solid #000; padding: 3px; background: #fff;">
                    <!-- ELSE -->
                    <div style="width: 110px; height: 140px; border: 1px solid #000; background: #fff; display: inline-block; text-align: center; line-height: 140px; font-size: 11px; color: #888;">Affix Photo</div>
                    <!-- ENDIF -->
                </td>
                <!-- ENDIF -->
            </tr></tbody>
        </table>

        <!-- ─── Exam schedule ─── -->
        <div style="margin-bottom: 30px;">
            <div style="font-size: 15px; font-weight: bold; margin-bottom: 5px; text-transform: uppercase;">Exam Schedule</div>
            [exam_schedule_table]
        </div>

        <!-- ─── Signatures ─── -->
        <!-- IF:show_signature -->
        <table style="width: 100%; margin-top: 50px; margin-bottom: 25px;">
            <tbody><tr>
                <td style="width: 50%; text-align: center; vertical-align: bottom;">
                    <div style="width: 200px; margin: 0 auto 5px auto; border-top: 1px solid #000;"></div>
                    <div style="font-weight: bold; font-size: 14px;">Signature of Student</div>
                </td>
                <td style="width: 50%; text-align: center; vertical-align: bottom;">
                    <div style="width: 200px; margin: 0 auto 5px auto; border-top: 1px solid #000;"></div>
                    <div style="font-weight: bold; font-size: 14px;">[signatory_name]</div>
                </td>
            </tr></tbody>
        </table>
        <!-- ENDIF -->

        <!-- ─── Instructions ─── -->
        <div style="border-top: 1px dashed #000; padding-top: 15px; font-size: 12px; color: #000;">
            <div style="font-weight: bold; text-align: center; margin-bottom: 10px; font-size: 13px;">IMPORTANT INSTRUCTIONS FOR CANDIDATES</div>
            [instructions]
        </div>

    </div>
</div>
HTML;
    }

    /**
     * Formal board-exam layout: dark title bar, hall ticket number called out,
     * and a candidate declaration box invigilators can sign.
     */
    private function boardStyleHtml(): string
    {
        return <<<'HTML'
<div style="font-family: 'Times New Roman', Georgia, serif; color: #111; background: #fff; border: 3px double #1a1a1a; padding: 24px; box-sizing: border-box;">

    <table style="width: 100%; margin-bottom: 10px;">
        <tbody><tr>
            <td style="width: 80px; vertical-align: middle;"><img src="[school_logo_url]" alt="" style="width: 72px; height: auto;"></td>
            <td style="text-align: center; vertical-align: middle;">
                <div style="font-size: 24px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">[school_name]</div>
                <div style="font-size: 12px; margin-top: 3px;">[school_address]</div>
                <div style="font-size: 12px;">[school_phone] &nbsp;|&nbsp; [school_email]</div>
            </td>
            <td style="width: 80px; text-align: right; vertical-align: middle;"><img src="[admit_card_qr]" alt="" style="width: 66px; height: 66px;"></td>
        </tr></tbody>
    </table>

    <div style="background: #1a1a1a; color: #fff; text-align: center; padding: 6px 0; font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: 3px; margin-bottom: 6px;">Admit Card</div>
    <div style="text-align: center; font-size: 13px; margin-bottom: 16px;">[exam_name] &nbsp;&middot;&nbsp; Session [exam_session]</div>

    <table style="width: 100%; margin-bottom: 14px;">
        <tbody><tr>
            <td style="vertical-align: top;">
                <div style="border: 2px solid #1a1a1a; padding: 8px 12px; display: inline-block; margin-bottom: 12px;">
                    <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: #555;">Hall Ticket No.</div>
                    <div style="font-size: 22px; font-weight: bold; font-family: 'Courier New', monospace; letter-spacing: 2px;">[hall_ticket_no]</div>
                </div>
                <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                    <tbody>
                        <tr><td style="padding: 5px 0; width: 150px; color: #444;">Candidate Name</td><td style="padding: 5px 0; font-weight: bold;">: [student_name]</td></tr>
                        <tr><td style="padding: 5px 0; color: #444;">Father's Name</td><td style="padding: 5px 0;">: [father_name]</td></tr>
                        <tr><td style="padding: 5px 0; color: #444;">Mother's Name</td><td style="padding: 5px 0;">: [mother_name]</td></tr>
                        <tr><td style="padding: 5px 0; color: #444;">[term_class] / [term_section]</td><td style="padding: 5px 0;">: [class_name] - [section_name]</td></tr>
                        <tr><td style="padding: 5px 0; color: #444;">Date of Birth</td><td style="padding: 5px 0;">: [dob]</td></tr>
                        <tr><td style="padding: 5px 0; color: #444;">Examination Centre</td><td style="padding: 5px 0;">: [exam_centre]</td></tr>
                        <tr><td style="padding: 5px 0; color: #444;">Reporting Time</td><td style="padding: 5px 0;">: [reporting_time]</td></tr>
                    </tbody>
                </table>
            </td>
            <!-- IF:show_photo -->
            <td style="width: 130px; vertical-align: top; text-align: right;">
                <!-- IF:has_photo -->
                <img src="[student_photo_url]" alt="" style="width: 118px; height: 148px; object-fit: cover; border: 1px solid #1a1a1a; padding: 2px;">
                <!-- ELSE -->
                <div style="width: 118px; height: 148px; border: 1px solid #1a1a1a; display: inline-block; text-align: center; line-height: 148px; font-size: 11px; color: #888;">Affix Photo</div>
                <!-- ENDIF -->
                <div style="font-size: 10px; color: #666; margin-top: 4px;">Attested photograph</div>
            </td>
            <!-- ENDIF -->
        </tr></tbody>
    </table>

    <div style="font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px solid #1a1a1a; padding-bottom: 4px; margin-bottom: 8px;">Examination Schedule</div>
    [exam_schedule_table]

    <div style="border: 1px solid #999; padding: 10px 12px; margin-top: 16px; font-size: 11px; line-height: 1.6;">
        <div style="font-weight: bold; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 1px;">Instructions to Candidates</div>
        [instructions]
    </div>

    <!-- IF:show_signature -->
    <table style="width: 100%; margin-top: 40px;">
        <tbody><tr>
            <td style="width: 33%; text-align: center; vertical-align: bottom;">
                <div style="border-top: 1px solid #1a1a1a; margin: 0 12px 5px 12px;"></div>
                <div style="font-size: 12px;">Candidate's Signature</div>
            </td>
            <td style="width: 33%; text-align: center; vertical-align: bottom;">
                <div style="border-top: 1px solid #1a1a1a; margin: 0 12px 5px 12px;"></div>
                <div style="font-size: 12px;">Invigilator</div>
            </td>
            <td style="width: 33%; text-align: center; vertical-align: bottom;">
                <div style="border-top: 1px solid #1a1a1a; margin: 0 12px 5px 12px;"></div>
                <div style="font-size: 12px; font-weight: bold;">[signatory_name]</div>
            </td>
        </tr></tbody>
    </table>
    <!-- ENDIF -->
</div>
HTML;
    }

    /**
     * Half-page ticket. Two of these fit on one A4 sheet, which is what schools
     * printing several hundred cards actually ask for.
     */
    private function compactHtml(): string
    {
        return <<<'HTML'
<div style="font-family: Arial, Helvetica, sans-serif; color: #111; background: #fff; border: 1.5px solid #333; padding: 14px 18px; box-sizing: border-box;">

    <table style="width: 100%; border-bottom: 1.5px solid #333; padding-bottom: 6px; margin-bottom: 10px;">
        <tbody><tr>
            <td style="width: 46px; vertical-align: middle;"><img src="[school_logo_url]" alt="" style="width: 40px; height: auto;"></td>
            <td style="vertical-align: middle;">
                <div style="font-size: 15px; font-weight: bold; text-transform: uppercase;">[school_name]</div>
                <div style="font-size: 10px; color: #555;">[exam_name] &middot; [exam_session]</div>
            </td>
            <td style="width: 110px; text-align: right; vertical-align: middle;">
                <div style="font-size: 9px; text-transform: uppercase; letter-spacing: 1px; color: #666;">Hall Ticket</div>
                <div style="font-size: 14px; font-weight: bold; font-family: 'Courier New', monospace;">[hall_ticket_no]</div>
            </td>
        </tr></tbody>
    </table>

    <table style="width: 100%; margin-bottom: 10px;">
        <tbody><tr>
            <td style="vertical-align: top;">
                <table style="width: 100%; font-size: 12px; border-collapse: collapse;">
                    <tbody>
                        <tr><td style="padding: 3px 0; width: 92px; color: #555;">Name</td><td style="padding: 3px 0; font-weight: bold;">: [student_name]</td></tr>
                        <tr><td style="padding: 3px 0; color: #555;">[term_class]</td><td style="padding: 3px 0;">: [class_name] - [section_name]</td></tr>
                        <tr><td style="padding: 3px 0; color: #555;">Roll No.</td><td style="padding: 3px 0;">: [roll_no]</td></tr>
                        <tr><td style="padding: 3px 0; color: #555;">Centre</td><td style="padding: 3px 0;">: [exam_centre]</td></tr>
                        <tr><td style="padding: 3px 0; color: #555;">Report by</td><td style="padding: 3px 0;">: [reporting_time]</td></tr>
                    </tbody>
                </table>
            </td>
            <!-- IF:show_photo -->
            <td style="width: 84px; text-align: right; vertical-align: top;">
                <!-- IF:has_photo -->
                <img src="[student_photo_url]" alt="" style="width: 74px; height: 92px; object-fit: cover; border: 1px solid #333;">
                <!-- ELSE -->
                <div style="width: 74px; height: 92px; border: 1px solid #333; display: inline-block; line-height: 92px; text-align: center; font-size: 9px; color: #888;">Photo</div>
                <!-- ENDIF -->
            </td>
            <!-- ENDIF -->
        </tr></tbody>
    </table>

    [exam_schedule_table]

    <!-- IF:show_signature -->
    <table style="width: 100%; margin-top: 26px;">
        <tbody><tr>
            <td style="width: 50%; text-align: center; vertical-align: bottom;">
                <div style="border-top: 1px solid #333; margin: 0 20px 4px 20px;"></div>
                <div style="font-size: 11px;">Candidate</div>
            </td>
            <td style="width: 50%; text-align: center; vertical-align: bottom;">
                <div style="border-top: 1px solid #333; margin: 0 20px 4px 20px;"></div>
                <div style="font-size: 11px; font-weight: bold;">[signatory_name]</div>
            </td>
        </tr></tbody>
    </table>
    <!-- ENDIF -->
</div>
HTML;
    }
}
