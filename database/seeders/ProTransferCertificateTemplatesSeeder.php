<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Certificate;

class ProTransferCertificateTemplatesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // ---------------------------------------------------------
        // 1. Pro | CBSE Format Transfer Certificate
        // ---------------------------------------------------------
        $cbseTC = <<<'HTML'
<div style="font-family: 'Times New Roman', Times, serif; width: 100%; max-width: 800px; margin: 0 auto; color: #000; line-height: 1.6; border: 4px double #1a237e; padding: 30px; background-color: #fff; position: relative;">
    
    <!-- Watermark (Optional: Can overlay a faint logo via absolute positioning) -->
    
    <div style="text-align: center; border-bottom: 2px solid #1a237e; padding-bottom: 15px; margin-bottom: 25px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <img src="[school_logo_url]" alt="School Logo" style="height: 90px;">
            <div>
                <h1 style="margin: 0; font-size: 26px; color: #1a237e; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;">[school_name]</h1>
                <p style="margin: 5px 0 0 0; font-size: 14px;">Affiliated to Central Board of Secondary Education, New Delhi</p>
                <p style="margin: 2px 0 0 0; font-size: 14px;">[school_address]</p>
            </div>
            <img src="[qr_code_url]" alt="QR Code" style="height: 80px;">
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: bold;">
            <span>Affiliation No: ____________</span>
            <span>School Code: ____________</span>
            <span>Email: [school_email]</span>
        </div>
    </div>

    <div style="text-align: center; margin-bottom: 30px;">
        <h2 style="margin: 0; display: inline-block; padding: 5px 20px; border: 1px solid #000; border-radius: 4px; background: #f5f5f5; text-transform: uppercase;">Transfer Certificate</h2>
    </div>

    <div style="display: flex; justify-content: space-between; margin-bottom: 20px; font-weight: bold;">
        <span>Book No: _______</span>
        <span>Sl. No: <strong>[receipt_no]</strong></span>
        <span>Admission No: <strong>[admission_no]</strong></span>
    </div>

    <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 15px;">
        <tr><td style="padding: 6px 0; width: 5%;">1.</td><td style="width: 45%;">Name of the Pupil</td><td style="font-weight: bold; text-transform: uppercase;">: [student_name]</td></tr>
        <tr><td style="padding: 6px 0;">2.</td><td>Student's UID / Aadhaar No.</td><td style="font-weight: bold;">: [national_id_number]</td></tr>
        <tr><td style="padding: 6px 0;">3.</td><td>Mother's Name</td><td style="font-weight: bold; text-transform: uppercase;">: [mother_name]</td></tr>
        <tr><td style="padding: 6px 0;">4.</td><td>Father's / Guardian's Name</td><td style="font-weight: bold; text-transform: uppercase;">: [father_name]</td></tr>
        <tr><td style="padding: 6px 0;">5.</td><td>Nationality</td><td style="font-weight: bold;">: Indian</td></tr>
        <tr><td style="padding: 6px 0;">6.</td><td>Whether belongs to SC/ST/OBC</td><td style="font-weight: bold;">: [category]</td></tr>
        <tr><td style="padding: 6px 0;">7.</td><td>Date of first admission in the school</td><td style="font-weight: bold;">: [admission_date]</td></tr>
        <tr><td style="padding: 6px 0;">8.</td><td>Date of Birth (in Christian Era)</td><td style="font-weight: bold;">: [dob]</td></tr>
        <tr><td style="padding: 6px 0;">9.</td><td>Class in which pupil last studied</td><td style="font-weight: bold;">: [class_section]</td></tr>
        <tr><td style="padding: 6px 0;">10.</td><td>School/Board Annual Examination last taken</td><td style="font-weight: bold;">: PASSED</td></tr>
        <tr><td style="padding: 6px 0;">11.</td><td>Whether failed, if so once/twice in same class</td><td style="font-weight: bold;">: NO</td></tr>
        <tr><td style="padding: 6px 0;">12.</td><td>Subjects Studied</td><td style="font-weight: bold;">: 1. English  2. _______ 3. _______ 4. _______ 5. _______</td></tr>
        <tr><td style="padding: 6px 0;">13.</td><td>Whether qualified for promotion to higher class</td><td style="font-weight: bold;">: YES</td></tr>
        <tr><td style="padding: 6px 0;">14.</td><td>Month upto which school dues paid</td><td style="font-weight: bold;">: MARCH 20__</td></tr>
        <tr><td style="padding: 6px 0;">15.</td><td>Total No. of working days in academic session</td><td style="font-weight: bold;">: _______</td></tr>
        <tr><td style="padding: 6px 0;">16.</td><td>Total No. of working days present</td><td style="font-weight: bold;">: [attendance_percentage] (Avg)</td></tr>
        <tr><td style="padding: 6px 0;">17.</td><td>General Conduct</td><td style="font-weight: bold;">: GOOD</td></tr>
        <tr><td style="padding: 6px 0;">18.</td><td>Date of application for certificate</td><td style="font-weight: bold;">: [current_date]</td></tr>
        <tr><td style="padding: 6px 0;">19.</td><td>Date of issue of certificate</td><td style="font-weight: bold;">: [current_date]</td></tr>
        <tr><td style="padding: 6px 0;">20.</td><td>Reason for leaving the school</td><td style="font-weight: bold;">: PARENT'S REQUEST</td></tr>
        <tr><td style="padding: 6px 0;">21.</td><td>Any other remarks</td><td style="font-weight: bold;">: NIL</td></tr>
    </table>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 60px; font-weight: bold;">
        <div style="text-align: center;">
            <p>_______________________</p>
            <p>Signature of Class Teacher</p>
        </div>
        <div style="text-align: center;">
            <p>_______________________</p>
            <p>Checked By (State Designation)</p>
        </div>
        <div style="text-align: center;">
            <img src="[principal_signature_url]" alt="Signature" style="height: 40px; margin-bottom: 10px;">
            <p>_______________________</p>
            <p>Principal Signature & Seal</p>
        </div>
    </div>
</div>
HTML;

        // ---------------------------------------------------------
        // 2. Pro | ICSE Format Transfer Certificate
        // ---------------------------------------------------------
        $icseTC = <<<'HTML'
<div style="font-family: Arial, Helvetica, sans-serif; max-width: 800px; margin: 0 auto; padding: 40px; border: 1px solid #ccc; background: #fff; line-height: 1.8;">
    <div style="text-align: center; margin-bottom: 40px;">
        <img src="[school_logo_url]" alt="Logo" style="height: 100px; margin-bottom: 15px;">
        <h1 style="margin: 0; color: #8e1b1b; font-size: 28px; letter-spacing: 2px;">[school_name]</h1>
        <p style="margin: 5px 0; font-size: 13px; color: #555;">[school_address] | Pl: [school_phone] | Email: [school_email]</p>
        <p style="margin: 5px 0; font-weight: bold; font-size: 14px;">(Affiliated to the Council for the Indian School Certificate Examinations, New Delhi)</p>
    </div>

    <div style="text-align: center; margin-bottom: 40px;">
        <h2 style="display: inline-block; margin: 0; border-bottom: 2px solid #8e1b1b; padding-bottom: 5px; color: #333;">TRANSFER CERTIFICATE</h2>
    </div>

    <div style="display: flex; justify-content: space-between; margin-bottom: 30px; font-size: 14px;">
        <div>TC No. <strong>..........................</strong></div>
        <div>Admission No. <strong>[admission_no]</strong></div>
    </div>

    <div style="font-size: 15px; text-align: justify;">
        <p style="margin-bottom: 15px;">This is to certify that <strong>[student_name]</strong> son/daughter of <strong>[father_name]</strong> and <strong>[mother_name]</strong> was admitted to this school on <strong>[admission_date]</strong> and left on <strong>[current_date]</strong>.</p>
        
        <p style="margin-bottom: 15px;">He/She was reading in Class <strong>[class_section]</strong> and had/had not passed the Annual Examination for promotion to the next higher class.</p>
        
        <p style="margin-bottom: 15px;">His/Her date of birth, according to the Admission Register is <strong>[dob]</strong>.</p>
        
        <p style="margin-bottom: 15px;">All sums due to the school on his/her account have been remitted up to <strong>..........................</strong>.</p>

        <p style="margin-bottom: 15px;">His/Her character and conduct during his/her stay in the school was <strong>GOOD</strong>.</p>
        
        <p style="margin-bottom: 15px;">Reason for leaving: <strong>Transfer of Parents / Personal</strong>.</p>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 80px;">
        <div>
            <p>Date: <strong>[current_date]</strong></p>
            <p>Place: _________________</p>
        </div>
        <div style="text-align: center;">
            <p>_________________________</p>
            <p style="font-weight: bold;">Prepared By</p>
        </div>
        <div style="text-align: center;">
            <img src="[principal_signature_url]" style="height: 50px;">
            <p>_________________________</p>
            <p style="font-weight: bold;">Head of Institution</p>
        </div>
    </div>
</div>
HTML;

        // ---------------------------------------------------------
        // 3. Pro | Formal Corporate Migration Certificate
        // ---------------------------------------------------------
        $migrationCert = <<<'HTML'
<div style="font-family: 'Georgia', serif; max-width: 800px; margin: 0 auto; padding: 50px; border: 15px solid #bdc3c7; background-color: #fdfbf7; position: relative;">
    <div style="border: 2px solid #d35400; padding: 40px;">
        <div style="text-align: center; margin-bottom: 30px;">
            <img src="[school_logo_url]" style="height: 80px; margin-bottom: 10px;">
            <h1 style="margin: 0; color: #2c3e50; font-size: 32px; text-transform: uppercase;">[school_name]</h1>
            <p style="margin: 5px 0 0 0; color: #7f8c8d; font-style: italic;">[school_address]</p>
        </div>

        <div style="text-align: center; margin-bottom: 40px;">
            <h2 style="margin: 0; color: #d35400; font-size: 36px; font-weight: normal; letter-spacing: 3px;">MIGRATION CERTIFICATE</h2>
            <p style="margin-top: 5px; font-size: 14px; color: #95a5a6;">Ref No: MC-[admission_no] / [current_date]</p>
        </div>

        <div style="font-size: 18px; line-height: 2.2; text-align: justify; margin-bottom: 40px;">
            This is to certify that Mr./Ms. <strong style="text-transform: uppercase; border-bottom: 1px dotted #333;">[student_name]</strong>, 
            bearing Admission Number <strong style="border-bottom: 1px dotted #333;">[admission_no]</strong>, 
            ward of <strong style="border-bottom: 1px dotted #333;">[father_name]</strong> 
            has been a bonafide student of this institution from <strong style="border-bottom: 1px dotted #333;">[admission_date]</strong> 
            to <strong style="border-bottom: 1px dotted #333;">[current_date]</strong>.
            <br><br>
            He/She has completed the academic requirements for Class <strong style="border-bottom: 1px dotted #333;">[class_section]</strong> 
            and has passed the Annual Examination held in the month of <strong>March, ______</strong>.
            <br><br>
            This institution has <strong>no objection</strong> to his/her migrating to another 
            school, college, or university for further studies. His/Her date of birth as recorded in the 
            school register is <strong style="border-bottom: 1px dotted #333;">[dob]</strong>.
        </div>

        <div style="margin-top: 60px; display: flex; justify-content: space-between; align-items: flex-end;">
            <div style="text-align: center;">
                <img src="[qr_code_url]" style="height: 100px; padding: 5px; border: 1px solid #ccc;">
            </div>
            <div style="text-align: center;">
                <img src="[principal_signature_url]" style="height: 60px;">
                <div style="border-top: 2px solid #2c3e50; width: 250px; margin-top: 10px; padding-top: 5px;">
                    <strong style="font-size: 18px; color: #2c3e50;">Principal</strong><br>
                    <span style="font-size: 14px; color: #7f8c8d;">Official Seal & Signature</span>
                </div>
            </div>
        </div>
    </div>
</div>
HTML;

        // ---------------------------------------------------------
        // 4. Pro | Minimalist Clean School Leaving Certificate
        // ---------------------------------------------------------
        $minimalistTC = <<<'HTML'
<div style="font-family: 'Inter', Helvetica, Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 50px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); background: #ffffff;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 50px;">
        <h1 style="margin: 0; font-size: 28px; font-weight: 800; color: #111;">SCHOOL LEAVING<br><span style="color: #3b82f6;">CERTIFICATE</span></h1>
        <img src="[school_logo_url]" style="height: 70px;">
    </div>

    <div style="display: flex; margin-bottom: 40px; border-bottom: 1px solid #eee; padding-bottom: 20px;">
        <div style="width: 50%;">
            <p style="margin: 0; font-size: 11px; color: #888; text-transform: uppercase; font-weight: bold;">Institution</p>
            <p style="margin: 5px 0 0 0; font-size: 16px; font-weight: 600; color: #111;">[school_name]</p>
            <p style="margin: 2px 0 0 0; font-size: 13px; color: #555;">[school_address]</p>
        </div>
        <div style="width: 50%; text-align: right;">
            <p style="margin: 0; font-size: 11px; color: #888; text-transform: uppercase; font-weight: bold;">Reference Details</p>
            <p style="margin: 5px 0 0 0; font-size: 14px; color: #333;">Doc No: SLC-[admission_no]</p>
            <p style="margin: 2px 0 0 0; font-size: 14px; color: #333;">Date: [current_date]</p>
        </div>
    </div>

    <div style="margin-bottom: 40px;">
        <h3 style="margin: 0 0 20px 0; font-size: 18px; color: #111; border-bottom: 2px solid #3b82f6; display: inline-block; padding-bottom: 5px;">Student Profile</h3>
        <table style="width: 100%; font-size: 15px; border-collapse: separate; border-spacing: 0 12px;">
            <tr><td style="width: 35%; color: #666;">Full Name</td><td style="font-weight: 600; color: #111;">[student_name]</td></tr>
            <tr><td style="color: #666;">Admission Number</td><td style="font-weight: 600; color: #111;">[admission_no]</td></tr>
            <tr><td style="color: #666;">Date of Birth</td><td style="font-weight: 600; color: #111;">[dob]</td></tr>
            <tr><td style="color: #666;">Parents / Guardians</td><td style="font-weight: 600; color: #111;">[father_name] / [mother_name]</td></tr>
            <tr><td style="color: #666;">Address on Record</td><td style="font-weight: 600; color: #111;">[current_address]</td></tr>
        </table>
    </div>

    <div style="margin-bottom: 50px;">
        <h3 style="margin: 0 0 20px 0; font-size: 18px; color: #111; border-bottom: 2px solid #3b82f6; display: inline-block; padding-bottom: 5px;">Academic Record</h3>
        <table style="width: 100%; font-size: 15px; border-collapse: separate; border-spacing: 0 12px;">
            <tr><td style="width: 35%; color: #666;">Date of Joining</td><td style="font-weight: 600; color: #111;">[admission_date]</td></tr>
            <tr><td style="color: #666;">Class Leaving From</td><td style="font-weight: 600; color: #111;">Class [class_section]</td></tr>
            <tr><td style="color: #666;">Academic Status</td><td style="font-weight: 600; color: #10b981;">PASSED AND PROMOTED</td></tr>
            <tr><td style="color: #666;">Financial Dues</td><td style="font-weight: 600; color: #111;">Cleared as of [current_date]</td></tr>
            <tr><td style="color: #666;">Reason for Leaving</td><td style="font-weight: 600; color: #111;">Graduation / Parent Relocation</td></tr>
        </table>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; padding-top: 30px; border-top: 1px solid #eee;">
        <div>
            <img src="[qr_code_url]" style="height: 60px;">
            <p style="margin: 5px 0 0 0; font-size: 10px; color: #999;">Scan to verify document integrity</p>
        </div>
        <div style="text-align: right;">
            <img src="[principal_signature_url]" style="height: 50px; margin-bottom: 10px;">
            <div style="font-size: 16px; font-weight: 700; color: #111;">Authorized Signatory</div>
            <div style="font-size: 13px; color: #666;">Principal / Administrator</div>
        </div>
    </div>
</div>
HTML;

        // ---------------------------------------------------------
        // 5. Pro | Government Standard Format Transfer Certificate
        // ---------------------------------------------------------
        $govTC = <<<'HTML'
<div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; color: #000;">
    <div style="text-align: center; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 20px;">
        <h2 style="margin: 0; font-size: 22px; text-transform: uppercase;">[school_name]</h2>
        <h4 style="margin: 5px 0; font-size: 14px; font-weight: normal;">[school_address]</h4>
        <h3 style="margin: 10px 0 0 0; font-size: 18px; text-decoration: underline;">SCHOOL LEAVING / TRANSFER CERTIFICATE</h3>
    </div>

    <table style="width: 100%; border: 1px solid #000; border-collapse: collapse; font-size: 14px;">
        <tr>
            <td style="border: 1px solid #000; padding: 8px; width: 5%;">1.</td>
            <td style="border: 1px solid #000; padding: 8px; width: 45%;">Name of the Pupil (in Block Letters)</td>
            <td style="border: 1px solid #000; padding: 8px; font-weight: bold; text-transform: uppercase;">[student_name]</td>
        </tr>
        <tr>
            <td style="border: 1px solid #000; padding: 8px;">2.</td>
            <td style="border: 1px solid #000; padding: 8px;">Father's / Guardian's Name</td>
            <td style="border: 1px solid #000; padding: 8px; font-weight: bold; text-transform: uppercase;">[father_name]</td>
        </tr>
        <tr>
            <td style="border: 1px solid #000; padding: 8px;">3.</td>
            <td style="border: 1px solid #000; padding: 8px;">Mother's Name</td>
            <td style="border: 1px solid #000; padding: 8px; font-weight: bold; text-transform: uppercase;">[mother_name]</td>
        </tr>
        <tr>
            <td style="border: 1px solid #000; padding: 8px;">4.</td>
            <td style="border: 1px solid #000; padding: 8px;">Nationality / Religion / Caste</td>
            <td style="border: 1px solid #000; padding: 8px; font-weight: bold;">Indian / [religion] / [caste]</td>
        </tr>
        <tr>
            <td style="border: 1px solid #000; padding: 8px;">5.</td>
            <td style="border: 1px solid #000; padding: 8px;">Date of Birth as per Register (in figures & words)</td>
            <td style="border: 1px solid #000; padding: 8px; font-weight: bold;">[dob]</td>
        </tr>
        <tr>
            <td style="border: 1px solid #000; padding: 8px;">6.</td>
            <td style="border: 1px solid #000; padding: 8px;">Date of Admission to School</td>
            <td style="border: 1px solid #000; padding: 8px; font-weight: bold;">[admission_date]</td>
        </tr>
        <tr>
            <td style="border: 1px solid #000; padding: 8px;">7.</td>
            <td style="border: 1px solid #000; padding: 8px;">Class in which pupil last studied</td>
            <td style="border: 1px solid #000; padding: 8px; font-weight: bold;">[class_section]</td>
        </tr>
        <tr>
            <td style="border: 1px solid #000; padding: 8px;">8.</td>
            <td style="border: 1px solid #000; padding: 8px;">Whether qualified for promotion to higher class</td>
            <td style="border: 1px solid #000; padding: 8px; font-weight: bold;">YES</td>
        </tr>
        <tr>
            <td style="border: 1px solid #000; padding: 8px;">9.</td>
            <td style="border: 1px solid #000; padding: 8px;">Whether the pupil has paid all dues to the school</td>
            <td style="border: 1px solid #000; padding: 8px; font-weight: bold;">YES, Paid</td>
        </tr>
        <tr>
            <td style="border: 1px solid #000; padding: 8px;">10.</td>
            <td style="border: 1px solid #000; padding: 8px;">Reasons for leaving the school</td>
            <td style="border: 1px solid #000; padding: 8px; font-weight: bold;">On Parent's Request</td>
        </tr>
        <tr>
            <td style="border: 1px solid #000; padding: 8px;">11.</td>
            <td style="border: 1px solid #000; padding: 8px;">Date of issue of Certificate</td>
            <td style="border: 1px solid #000; padding: 8px; font-weight: bold;">[current_date]</td>
        </tr>
    </table>

    <div style="margin-top: 80px; display: flex; justify-content: space-between;">
        <div style="text-align: center;">
            <p>_______________________</p>
            <p>Prepared By (Clerk)</p>
        </div>
        <div style="text-align: center;">
            <p>_______________________</p>
            <p>Checked By</p>
        </div>
        <div style="text-align: center;">
            <p>_______________________</p>
            <p><strong>Head Master / Principal</strong></p>
            <p>(Seal of the School)</p>
        </div>
    </div>
</div>
HTML;

        // ---------------------------------------------------------
        // 6. Pro | Character & Conduct Certificate
        // ---------------------------------------------------------
        $characterCert = <<<'HTML'
<div style="font-family: 'Book Antiqua', Palatino, serif; max-width: 800px; margin: 0 auto; padding: 60px; border: 10px solid #eceff1; background-color: #fff; background-image: radial-gradient(#fcfcfc 20%, transparent 20%), radial-gradient(#fcfcfc 20%, transparent 20%); background-position: 0 0, 10px 10px; background-size: 20px 20px;">
    
    <div style="text-align: center; margin-bottom: 50px;">
        <img src="[school_logo_url]" style="height: 100px; margin-bottom: 20px;">
        <h1 style="margin: 0; color: #1e88e5; font-size: 34px; letter-spacing: 1.5px; text-transform: uppercase;">[school_name]</h1>
        <p style="margin: 5px 0 0 0; color: #546e7a; font-size: 15px;">[school_address]</p>
    </div>

    <div style="text-align: center; margin-bottom: 50px;">
        <h2 style="margin: 0; display: inline-block; padding: 10px 30px; border-top: 2px solid #1e88e5; border-bottom: 2px solid #1e88e5; color: #37474f; font-size: 28px; font-weight: normal; letter-spacing: 2px;">CHARACTER CERTIFICATE</h2>
    </div>

    <div style="font-size: 20px; line-height: 2.5; text-align: justify; color: #263238; margin-bottom: 60px;">
        This is to certify that <strong>[student_name]</strong>, son/daughter of <strong>[father_name]</strong>, 
        was a bonafide student of this institution from <strong>[admission_date]</strong> to <strong>[current_date]</strong>.
        <br><br>
        He/She has successfully completed his/her schooling up to Class <strong>[class_section]</strong>. 
        During his/her tenure at this school, he/she has displayed commendable enthusiasm towards academics 
        and co-curricular activities.
        <br><br>
        To the best of our knowledge and records, his/her moral character and conduct have been 
        <strong style="color: #1e88e5; text-transform: uppercase; border-bottom: 2px solid #1e88e5;">EXCELLENT</strong>. 
        He/She bears a good moral character and has not taken part in any activity subversive to the rules of the institution.
        <br><br>
        We wish him/her all the success in future endeavors.
    </div>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 50px;">
        <div>
            <p style="font-size: 16px; color: #546e7a;">Date: <strong>[current_date]</strong></p>
            <p style="font-size: 16px; color: #546e7a;">Place: ______________</p>
        </div>
        <div style="text-align: center;">
            <img src="[principal_signature_url]" style="height: 80px; margin-bottom: 5px;">
            <div style="border-top: 1px solid #37474f; width: 250px; padding-top: 10px;">
                <strong style="font-size: 18px; color: #37474f;">Principal</strong>
            </div>
        </div>
    </div>
</div>
HTML;

        $templates = [
            ['name' => 'Pro | CBSE Format Transfer Certificate', 'content' => $cbseTC],
            ['name' => 'Pro | ICSE Format Transfer Certificate', 'content' => $icseTC],
            ['name' => 'Pro | Formal Corporate Migration Certificate', 'content' => $migrationCert],
            ['name' => 'Pro | Minimalist Clean School Leaving Certificate', 'content' => $minimalistTC],
            ['name' => 'Pro | Government Standard Format Transfer Certificate', 'content' => $govTC],
            ['name' => 'Pro | Character & Conduct Certificate', 'content' => $characterCert],
        ];

        // Safely insert or update
        // school_id 71 represents the default Yug International setup
        foreach ($templates as $template) {
            Certificate::updateOrCreate(
                [
                    'name' => $template['name'],
                    'school_id' => 71
                ],
                [
                    'content' => $template['content'],
                ]
            );
        }

        $this->command->info('6 Professional Transfer Certificate Templates seeded successfully! ✅');
    }
}
