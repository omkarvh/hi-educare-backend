<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ReadyTemplate;

class ReadyTemplateSeeder extends Seeder
{
    public function run(): void
    {
        ReadyTemplate::truncate();

        // --- Template 1: Professional ID Card ---
        $idCardHtml = '<div style="width: 210px; height: 330px; border: 1px solid #ccc; font-family: Arial, sans-serif; background-color: #fff; box-shadow: 0 4px 8px 0 rgba(0,0,0,0.2); position: relative; overflow: hidden; border-radius: 10px;"><div style="background-color: #004080; color: white; padding: 10px; text-align: center;"><h3 style="margin: 0; font-size: 14px; text-transform: uppercase;">[school_name]</h3></div><div style="text-align: center; margin-top: 15px;"><img src="[student_photo_url]" style="width: 80px; height: 80px; border-radius: 50%; border: 3px solid #004080;"></div><div style="text-align: center; margin-top: 10px;"><h4 style="margin: 0; font-size: 15px; color: #004080; text-transform: uppercase;">[student_name]</h4></div><div style="padding: 0 15px; font-size: 11px; margin-top: 15px; line-height: 1.5;"><table style="width: 100%;"><tr><td style="font-weight: bold; width: 40%;">Class:</td><td>[class_section]</td></tr><tr><td style="font-weight: bold;">Adm No:</td><td>[admission_no]</td></tr><tr><td style="font-weight: bold;">Roll No:</td><td>[roll_no]</td></tr><tr><td style="font-weight: bold;">Father:</td><td>[father_name]</td></tr><tr><td style="font-weight: bold;">D.O.B:</td><td>[dob]</td></tr></table></div><div style="position: absolute; bottom: 0; width: 100%; text-align: center; background-color: #f2f2f2; padding: 5px 0;"><img src="https://barcode.tec-it.com/barcode.ashx?data=[admission_no]&code=Code128&dpi=96" style="height: 30px;" alt="Barcode"></div></div>';

        // --- Template 2: Official Bonafide Certificate ---
        $bonafideHtml = '<div style="border: 1px solid #000; padding: 20px; font-family: \'Times New Roman\', serif; width: 100%; max-width: 800px; margin: auto; background-color: #fff;"><div style="border: 2px solid #000; padding: 30px; text-align: center;"><h1 style="font-size: 32px; font-weight: bold; margin: 0; text-transform: uppercase; letter-spacing: 4px;">Bonafide Certificate</h1><hr style="border: 1px solid #000; width: 80%; margin-top: 10px; margin-bottom: 40px;"><p style="font-size: 18px; line-height: 2; text-align: justify; margin-bottom: 40px;">This is to certify that Mr./Ms. <strong style="border-bottom: 1px solid #000; padding: 0 5px;">[student_name]</strong>, S/O or D/O of Mr./Ms. <strong style="border-bottom: 1px solid #000; padding: 0 5px;">[father_name]</strong>, is a bonafide student of class <strong style="border-bottom: 1px solid #000; padding: 0 5px;">[class_section]</strong> for the academic year <strong>' . date('Y') . '-' . (date('Y') + 1) . '</strong>.</p><div style="margin-bottom: 60px;"><div style="display: inline-block; width: 80px; height: 80px; border-radius: 50%; border: 2px solid #000; background-color: #f2f2f2; color: #888; font-size: 12px; line-height: 80px;">SEAL</div></div><table style="width: 100%; margin-top: 50px; font-size: 16px; border-top: none;"><tr style="text-align: left;"><td style="width: 33.3%;"><hr style="border-top: 1px solid #000;"><strong>Signature of Principal</strong></td><td style="width: 33.3%;"></td><td style="width: 33.3%; text-align: right;"><hr style="border-top: 1px solid #000;"><strong>Date</strong></td></tr></table></div></div>';

        // --- Template 3: Transfer Certificate ---
        $transferCertificateHtml = '<div style="border: 2px solid #4a4a4a; padding: 25px; font-family: \'Georgia\', serif; width: 100%; max-width: 800px; margin: auto; background-color: #fff;"><div style="text-align: center; margin-bottom: 20px;"><h1 style="font-size: 28px; font-weight: bold; margin: 0; text-transform: uppercase; color: #333;">[school_name]</h1><p style="font-size: 14px; margin: 5px 0;">(Affiliated to C.B.S.E, New Delhi)</p><h2 style="font-size: 24px; font-weight: bold; margin: 20px 0; display: inline-block; padding: 5px 15px; border: 1px solid #000;">TRANSFER CERTIFICATE</h2></div><table style="width: 100%; font-size: 16px; line-height: 2.5; border-collapse: collapse;"><tr><td style="font-weight: bold; width: 30%;">Admission No:</td><td>[admission_no]</td></tr><tr><td style="font-weight: bold;">Student\'s Name:</td><td>[student_name]</td></tr><tr><td style="font-weight: bold;">Father\'s Name:</td><td>[father_name]</td></tr><tr><td style="font-weight: bold;">Mother\'s Name:</td><td>(Mother\'s Name Placeholder)</td></tr><tr><td style="font-weight: bold;">Date of Birth:</td><td>[dob]</td></tr><tr><td style="font-weight: bold;">Last Class Attended:</td><td>[class_section]</td></tr><tr><td style="font-weight: bold;">Result:</td><td>PROMOTED TO NEXT CLASS</td></tr><tr><td style="font-weight: bold;">Character & Conduct:</td><td>GOOD</td></tr><tr><td style="font-weight: bold;">Date of Leaving School:</td><td>' . now()->format('d-m-Y') . '</td></tr><tr><td style="font-weight: bold;">Reason for Leaving:</td><td>Parent\'s Request</td></tr></table><table style="width: 100%; margin-top: 80px; font-size: 16px;"><tr style="text-align: center;"><td style="width: 33.3%;"><strong>Checked By</strong></td><td style="width: 33.3%;"></td><td style="width: 33.3%;"><strong>Signature of Principal</strong></td></tr></table></div>';

        // --- Template 4: Character Certificate ---
        $characterCertificateHtml = '<div style="border: 1px solid #000; padding: 20px; font-family: \'Times New Roman\', serif; width: 100%; max-width: 800px; margin: auto; background: linear-gradient(to bottom right, #f9f9f9, #e9e9e9);"><div style="border: 2px solid #000; padding: 40px; text-align: center;"><h1 style="font-size: 36px; font-weight: bold; margin: 0; text-transform: uppercase; letter-spacing: 5px; color: #2c3e50;">Character Certificate</h1><div style="width: 100px; height: 3px; background-color: #2c3e50; margin: 15px auto 40px auto;"></div><p style="font-size: 20px; line-height: 2.2; text-align: justify; margin-bottom: 40px;">This is to certify that <strong style="border-bottom: 2px dotted #000; padding: 0 8px;">[student_name]</strong>, son/daughter of <strong style="border-bottom: 2px dotted #000; padding: 0 8px;">[father_name]</strong>, was a bonafide student of this institution in class <strong style="border-bottom: 2px dotted #000; padding: 0 8px;">[class_section]</strong> during the academic session <strong>' . (date('Y') - 1) . '-' . date('Y') . '</strong>.</p><p style="font-size: 20px; line-height: 2.2; text-align: justify; margin-bottom: 50px;">To the best of my knowledge and belief, he/she bears a <strong>Good Moral Character</strong>. We wish him/her all the best for their future endeavors.</p><table style="width: 100%; margin-top: 80px; font-size: 18px; border-top: none;"><tr style="text-align: center;"><td style="width: 50%;"><p style="border-top: 2px dotted #000; margin: 0 20px; padding-top: 10px;"><strong>Date</strong></p></td><td style="width: 50%;"><p style="border-top: 2px dotted #000; margin: 0 20px; padding-top: 10px;"><strong>Signature of Principal</strong></p></td></tr></table></div></div>';

        // Update or Create the records in the database
        ReadyTemplate::updateOrCreate(['name' => 'Professional ID Card'], ['content' => $idCardHtml]);
        ReadyTemplate::updateOrCreate(['name' => 'Official Bonafide Certificate'], ['content' => $bonafideHtml]);
        ReadyTemplate::updateOrCreate(['name' => 'Transfer Certificate (TC)'], ['content' => $transferCertificateHtml]);
        ReadyTemplate::updateOrCreate(['name' => 'Character Certificate'], ['content' => $characterCertificateHtml]);

        // --- NEW: High-Fidelity Marksheet Templates ---

        $classicMarksheetHtml = '
        <div style="font-family: Arial, sans-serif; background: #fff; padding: 10px;">
            <div style="text-align: center; background: #1a5c1a; color: #fff; padding: 20px; border-radius: 5px 5px 0 0;">
                <h1 style="margin: 0; font-size: 24px; text-transform: uppercase;">[school_name]</h1>
                <p style="margin: 5px 0 0 0;">[school_address]</p>
            </div>
            <div style="text-align: center; margin: 15px 0;">
                <h2 style="margin: 0; font-size: 18px; border-bottom: 2px solid #1a5c1a; display: inline-block; padding-bottom: 5px;">REPORT CARD</h2>
                <p style="margin: 5px 0; font-weight: bold; color: #444;">ACADEMIC SESSION: [academic_session]</p>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 20px; font-size: 13px;">
                <div style="width: 65%;">
                    <table style="width: 100%;">
                        <tr><td style="font-weight: bold; width: 35%;">Admission No:</td><td>[admission_no]</td></tr>
                        <tr><td style="font-weight: bold;">Student\'s Name:</td><td style="text-transform: uppercase;">[student_name]</td></tr>
                        <tr><td style="font-weight: bold;">Father\'s Name:</td><td>[father_name]</td></tr>
                        <tr><td style="font-weight: bold;">Class (Section):</td><td>[class_section]</td></tr>
                        <tr><td style="font-weight: bold;">Roll No:</td><td>[roll_no]</td></tr>
                    </table>
                </div>
                <div style="width: 30%; text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 10px;">
                    <img src="[student_photo_url]" style="width: 80px; height: 80px; border: 2px solid #1a5c1a; border-radius: 5px;">
                    <div style="width: 80px;">[qr_code]</div>
                </div>
            </div>
            [consolidated_marks_table]
            <div style="margin-top: 15px;">
                [cocurricular_table]
            </div>
            <div style="display: flex; margin-top: 15px; gap: 15px;">
                <div style="flex: 1;">[component:attendance]</div>
                <div style="flex: 1;">[grading_scale_table]</div>
            </div>
            <div style="margin-top: 20px; text-align: center; font-weight: bold; font-size: 16px;">
                Result: [result_status]
            </div>
            <div style="margin-top: 50px; display: flex; justify-content: space-around; text-align: center;">
                <div style="width: 150px; border-top: 1px solid #000; padding-top: 10px;">Class Teacher</div>
                <div style="width: 150px; border-top: 1px solid #000; padding-top: 10px;">Principal</div>
            </div>
        </div>';

        $landscapeBoardHtml = '
        <div style="font-family: \'Times New Roman\', serif; background: #fff; padding: 5px;">
            <div style="display: flex; align-items: center; justify-content: center; border-bottom: 3px double #000; padding-bottom: 10px;">
                <div style="text-align: center;">
                    <h1 style="margin: 0; font-size: 28px; text-transform: uppercase;">[school_name]</h1>
                    <p style="margin: 2px 0; font-style: italic;">Affiliated to Board of Secondary Education</p>
                    <p style="margin: 0; font-size: 14px;">[school_address]</p>
                </div>
            </div>
            <div style="text-align: center; margin: 10px 0;">
                <h2 style="margin: 0; font-size: 20px; font-weight: bold; text-decoration: underline;">ANNUAL PROGRESS REPORT</h2>
                <div style="background: #000; color: #fff; display: inline-block; padding: 3px 15px; margin-top: 5px; border-radius: 4px;">[academic_session]</div>
            </div>
            <div style="display: flex; align-items: flex-start; gap: 20px; margin-bottom: 10px;">
                <div style="flex: 1; font-size: 12px;">
                    <table style="width: 100%;">
                        <tr>
                            <td style="width: 33%;"><strong>Name:</strong> [student_name]</td>
                            <td style="width: 33%;"><strong>Admission No:</strong> [admission_no]</td>
                            <td style="width: 33%;"><strong>Roll No:</strong> [roll_no]</td>
                        </tr>
                        <tr>
                            <td><strong>Father\'s Name:</strong> [father_name]</td>
                            <td><strong>Class:</strong> [class_section]</td>
                            <td><strong>D.O.B:</strong> [dob]</td>
                        </tr>
                    </table>
                </div>
                <div style="width: 60px;">[qr_code]</div>
            </div>
            [consolidated_marks_table]
            <div style="margin-top: 10px;">[cocurricular_table]</div>
            <div style="display: flex; margin-top: 15px; gap: 10px;">
                <div style="width: 25%;">[component:attendance]</div>
                <div style="width: 25%;">[component:abbreviations]</div>
                <div style="width: 50%;">[grading_scale_table]</div>
            </div>
            <div style="margin-top: 15px; font-weight: bold;">Final Result: [result_status]</div>
            <div style="margin-top: 40px; display: flex; justify-content: space-around; text-align: center; font-weight: bold; border-top: 1px solid #eee; padding-top: 20px;">
                <div style="width: 150px; border-top: 1px solid #000;">Class Teacher</div>
                <div style="width: 150px; border-top: 1px solid #000;">Exam Controller</div>
                <div style="width: 150px; border-top: 1px solid #000;">Principal</div>
            </div>
        </div>';

        $semesterPortraitHtml = '
        <div style="font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif; padding: 10px; border: 5px solid #2c3e50; border-radius: 10px;">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #2c3e50; padding-bottom: 15px;">
                 <div style="width: 80px;">[qr_code]</div>
                 <div style="text-align: center; flex: 1;">
                    <h1 style="margin: 0; color: #2c3e50; font-size: 24px;">[school_name]</h1>
                    <p style="margin: 5px 0;">[school_address]</p>
                </div>
                <div style="width: 80px;">
                    <img src="[school_logo_url]" style="width: 100%; max-height: 80px; object-fit: contain;">
                </div>
            </div>
            <div style="text-align: center; margin-top: 10px;">
                <h3 style="margin: 0; background: #2c3e50; color: #fff; display: inline-block; padding: 5px 20px; border-radius: 20px;">CONSOLIDATED MARKSHEET</h3>
                <p style="margin-top: 5px; font-weight: bold;">[academic_session]</p>
            </div>
            <div style="display: flex; margin: 20px 0; border-bottom: 1px dotted #ccc; padding-bottom: 15px;">
                <div style="flex: 1; font-size: 14px; line-height: 1.6;">
                    <strong>Name:</strong> [student_name]<br>
                    <strong>Father\'s Name:</strong> [father_name]<br>
                    <strong>Adm No:</strong> [admission_no] | <strong>Roll No:</strong> [roll_no]<br>
                    <strong>D.O.B:</strong> [dob]
                </div>
                <div style="width: 90px; height: 90px; border: 2px solid #2c3e50; padding: 2px;">
                    <img src="[student_photo_url]" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
            </div>
            [consolidated_marks_table]
            <div style="margin-top: 15px;">[cocurricular_table]</div>
            <div style="display: flex; margin-top: 20px; gap: 15px;">
                <div style="flex: 1;">[component:health_status]</div>
                <div style="flex: 1;">[component:personal_qualities]</div>
            </div>
            <div style="display: flex; margin-top: 15px; gap: 15px;">
                <div style="flex: 1;">[component:attendance]</div>
                <div style="flex: 1;">[component:abbreviations]</div>
            </div>
            <div style="margin-top: 20px;">[grading_scale_table]</div>
            <div style="margin-top: 20px; font-weight: bold; font-size: 1.1em;">Final Result: [result_status]</div>
            <div style="margin-top: 60px; display: flex; justify-content: space-around; font-weight: bold;">
                <div style="width: 150px; text-align: center;"><hr style="border: 0; border-top: 1px solid #000;">Class Teacher</div>
                <div style="width: 150px; text-align: center;"><hr style="border: 0; border-top: 1px solid #000;">Principal</div>
            </div>
        </div>';

        $premiumDiamondHtml = '
        <div style="font-family: \'Roboto\', sans-serif; padding: 30px; border: 15px solid transparent; border-image: url(\'https://img.freepik.com/free-vector/luxury-gold-ornamental-frame_23-2148419614.jpg\') 30 stretch; background: #fff; position: relative; min-height: 1000px;">
            <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: url(\'[school_logo_url]\') center no-repeat; background-size: 60%; opacity: 0.1; z-index: 0;"></div>
            <div style="position: relative; z-index: 1;">
                <div style="text-align: center; border-bottom: 2px solid #f39c12; padding-bottom: 10px; margin-bottom: 20px;">
                    <h1 style="margin: 0; color: #e67e22; font-size: 28px; text-shadow: 1px 1px 1px rgba(0,0,0,0.1);">[school_name]</h1>
                    <p style="margin: 5px 0; color: #7f8c8d; font-size: 12px;">[school_address]</p>
                    <p style="margin: 0; font-weight: bold; color: #2c3e50;">STUDENT PROGRESS REPORT | [academic_session]</p>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                    <div style="flex: 1; font-size: 13px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr><td style="font-weight: bold; padding: 4px;">Student Name:</td><td>[student_name]</td><td style="font-weight: bold;">Class:</td><td>[class_section]</td></tr>
                            <tr><td style="font-weight: bold; padding: 4px;">Student ID:</td><td>[admission_no]</td><td style="font-weight: bold;">Roll No:</td><td>[roll_no]</td></tr>
                            <tr><td style="font-weight: bold; padding: 4px;">Father Details:</td><td>[father_name]</td><td style="font-weight: bold;">Exam:</td><td>Final Evaluation</td></tr>
                        </table>
                    </div>
                    <div style="width: 100px; text-align: right;">
                        <img src="[student_photo_url]" style="width: 90px; height: 90px; border: 3px solid #f39c12; border-radius: 5px;">
                    </div>
                </div>
                <div style="margin-bottom: 20px;">
                    [consolidated_marks_table]
                </div>
                <div style="display: flex; gap: 20px; align-items: start;">
                    <div style="flex: 1;">
                        <div style="margin-bottom: 10px;">[grading_scale_table]</div>
                        <div>[component:attendance]</div>
                    </div>
                    <div style="width: 200px; text-align: center;">
                        <div style="border: 2px solid #f39c12; padding: 10px; border-radius: 8px; background: #fdf2e9;">
                            <h4 style="margin: 0 0 5px 0;">RESULT</h4>
                            <div style="font-size: 18px; font-weight: bold; color: #d35400;">[result_status]</div>
                        </div>
                        <div style="margin-top: 15px;">[qr_code]</div>
                    </div>
                </div>
                <div style="margin-top: 80px; display: flex; justify-content: space-around; text-align: center; font-weight: bold;">
                    <div style="width: 150px; border-top: 2px solid #2c3e50; padding-top: 10px;">Class Teacher</div>
                    <div style="width: 150px; border-top: 2px solid #2c3e50; padding-top: 10px;">Principal</div>
                    <div style="width: 150px; border-top: 2px solid #2c3e50; padding-top: 10px;">School Authority</div>
                </div>
            </div>
        </div>';

        $modernScholasticHtml = '
        <div style="font-family: \'Inter\', sans-serif; padding: 20px; border: 3px solid #bdc3c7; border-radius: 15px; background: #fff;">
            <div style="background: #ecf0f1; padding: 15px; border-radius: 10px; display: flex; align-items: center; margin-bottom: 20px;">
                <img src="[school_logo_url]" style="height: 60px; margin-right: 20px;">
                <div style="flex: 1;">
                    <h1 style="margin: 0; font-size: 24px; color: #2c3e50;">[school_name]</h1>
                    <p style="margin: 0; color: #7f8c8d; font-size: 13px;">[school_address]</p>
                </div>
                <div style="text-align: right;">
                    <div style="padding: 5px 15px; background: #2c3e50; color: #fff; border-radius: 5px; font-weight: bold;">REPORT CARD</div>
                    <p style="margin: 5px 0 0 0; font-size: 12px;">ACADEMIC PERFORMANCE : [academic_session]</p>
                </div>
            </div>
            <div style="border: 2px solid #bdc3c7; border-radius: 8px; padding: 15px; margin-bottom: 20px; background: #fdfdfd;">
                <table style="width: 100%; font-size: 14px; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 6px; font-weight: bold; color: #7f8c8d; width: 150px;">STUDENT NAME:</td><td style="border-bottom: 1px dotted #ccc;">[student_name]</td>
                        <td style="padding: 6px; font-weight: bold; color: #7f8c8d; width: 100px;">ROLL NO:</td><td style="border-bottom: 1px dotted #ccc;">[roll_no]</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px; font-weight: bold; color: #7f8c8d;">MOTHER\'S NAME:</td><td style="border-bottom: 1px dotted #ccc;">[mother_name]</td>
                        <td style="padding: 6px; font-weight: bold; color: #7f8c8d;">CLASS:</td><td style="border-bottom: 1px dotted #ccc;">[class_section]</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px; font-weight: bold; color: #7f8c8d;">FATHER\'S NAME:</td><td style="border-bottom: 1px dotted #ccc;">[father_name]</td>
                        <td style="padding: 6px; font-weight: bold; color: #7f8c8d;">SECTION:</td><td style="border-bottom: 1px dotted #ccc;">A</td>
                    </tr>
                </table>
            </div>
            <div style="margin-bottom: 20px;">
                <h3 style="background: #2c3e50; color: #fff; padding: 8px 15px; border-radius: 5px; font-size: 14px; margin-bottom: 10px;">SCHOLASTIC AREAS</h3>
                [consolidated_marks_table]
            </div>
            <div style="margin-bottom: 20px;">
                <h3 style="background: #34495e; color: #fff; padding: 8px 15px; border-radius: 5px; font-size: 14px; margin-bottom: 10px;">CO-SCHOLASTIC AREAS</h3>
                [cocurricular_table]
            </div>
            <div style="display: flex; gap: 20px; font-size: 13px;">
                <div style="flex: 1; border: 1px solid #bdc3c7; padding: 10px; border-radius: 8px;">
                    <strong>ATTENDANCE:</strong> 110 / 127 (82.91%)
                </div>
                <div style="flex: 1; border: 1px solid #bdc3c7; padding: 10px; border-radius: 8px;">
                    <strong>FINAL GRADE:</strong> A2 (Very Good)
                </div>
            </div>
            <div style="margin-top: 60px; display: flex; justify-content: space-around; text-align: center; border-top: 1px solid #eee; padding-top: 20px;">
                <div style="width: 120px;">Principal</div>
                <div style="width: 120px;">School Stamp</div>
                <div style="width: 120px;">Class Teacher</div>
            </div>
        </div>';

        $comprehensiveLandscapeHtml = '
        <div style="font-family: \'Oswald\', sans-serif; padding: 20px; background: #fff; border: 10px double #2c3e50;">
            <div style="display: flex; align-items: center; border-bottom: 4px solid #c0392b; padding-bottom: 15px; margin-bottom: 20px;">
                <div style="background: #2c3e50; width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 20px;">
                    <img src="[school_logo_url]" style="width: 60px;">
                </div>
                <div style="flex: 1;">
                    <h1 style="margin: 0; color: #c0392b; font-size: 32px; letter-spacing: 2px;">[school_name]</h1>
                    <p style="margin: 0; color: #2c3e50; font-size: 14px; text-transform: uppercase;">[school_address]</p>
                </div>
                <div style="text-align: right; font-size: 14px;">
                    <strong>UDISE CODE:</strong> 19338211438<br>
                    <strong>ACADEMIC SESSION:</strong> [academic_session]
                </div>
            </div>
            <div style="background: #f9f9f9; padding: 10px; border-radius: 5px; margin-bottom: 20px; display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; font-size: 13px;">
                <div><strong>NAME:</strong> [student_name]</div>
                <div><strong>CLASS:</strong> [class_section]</div>
                <div><strong>ROLL NO:</strong> [roll_no]</div>
                <div><strong>ID:</strong> [admission_no]</div>
                <div><strong>FATHER:</strong> [father_name]</div>
                <div><strong>MOTHER:</strong> [mother_name]</div>
                <div><strong>SEC:</strong> A</div>
                <div><strong>SESSION:</strong> 2024</div>
            </div>
            <div style="display: flex; gap: 20px;">
                <div style="flex: 1;">
                    <h4 style="border-bottom: 2px solid #2c3e50; padding-bottom: 5px; margin-bottom: 10px;">FORMATIVE EVALUATION</h4>
                    <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
                        <tr style="background: #2c3e50; color: #fff;"><th style="padding: 5px;">INDICATOR</th><th>I</th><th>II</th><th>III</th><th>TOT</th><th>G</th></tr>
                        <tr><td style="padding: 5px; border-bottom: 1px solid #eee;">Participation</td><td>20</td><td>20</td><td>20</td><td>60</td><td>A</td></tr>
                        <tr><td style="padding: 5px; border-bottom: 1px solid #eee;">Questioning</td><td>20</td><td>20</td><td>20</td><td>60</td><td>A</td></tr>
                        <tr><td style="padding: 5px; border-bottom: 1px solid #eee;">Interpretation</td><td>20</td><td>20</td><td>20</td><td>60</td><td>A</td></tr>
                    </table>
                </div>
                <div style="flex: 1;">
                    <h4 style="border-bottom: 2px solid #c0392b; padding-bottom: 5px; margin-bottom: 10px;">SUMMATIVE EVALUATION</h4>
                    [consolidated_marks_table]
                </div>
            </div>
            <div style="margin-top: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div style="border: 1px solid #eee; padding: 10px;">
                    <strong>RESULT:</strong> PROMOTED | <strong>PERCENTAGE:</strong> 92.5%
                </div>
                <div style="text-align: right; border: 1px solid #eee; padding: 10px;">
                    <strong>OVERALL GRADE:</strong> A+ (Outstanding)
                </div>
            </div>
            <div style="margin-top: 40px; display: flex; justify-content: space-between; text-align: center; border-top: 1px dashed #7f8c8d; padding-top: 15px;">
                <div style="width: 150px;">Guardian\'s Signature</div>
                <div style="width: 150px; font-weight: bold;">[qr_code]</div>
                <div style="width: 150px;">Class Teacher\'s Signature</div>
            </div>
        </div>';

        ReadyTemplate::updateOrCreate(['name' => 'Classic Single Term Marksheet'], ['content' => $classicMarksheetHtml, 'category' => 'Marksheet']);
        ReadyTemplate::updateOrCreate(['name' => 'Professional Board Style Marksheet (Landscape)'], ['content' => $landscapeBoardHtml, 'category' => 'Marksheet']);
        ReadyTemplate::updateOrCreate(['name' => 'Semester Evaluation (Pro) Marksheet'], ['content' => $semesterPortraitHtml, 'category' => 'Marksheet']);
        ReadyTemplate::updateOrCreate(['name' => 'Premium Diamond Border Marksheet (Portrait)'], ['content' => $premiumDiamondHtml, 'category' => 'Marksheet']);
        ReadyTemplate::updateOrCreate(['name' => 'Modern Scholastic Report Card (Portrait)'], ['content' => $modernScholasticHtml, 'category' => 'Marksheet']);
        ReadyTemplate::updateOrCreate(['name' => 'Comprehensive Evaluation Report (Landscape)'], ['content' => $comprehensiveLandscapeHtml, 'category' => 'Marksheet']);

        // Update categories for existing certificates
        ReadyTemplate::where('name', 'Professional ID Card')->update(['category' => 'ID Card']);
        ReadyTemplate::where('name', 'Official Bonafide Certificate')->update(['category' => 'Bonafide']);
        ReadyTemplate::where('name', 'Transfer Certificate (TC)')->update(['category' => 'Transfer Certificate']);
        ReadyTemplate::where('name', 'Character Certificate')->update(['category' => 'Character Certificate']);
        ReadyTemplate::where('name', 'Certificate')->update(['category' => 'Certificate']);
        ReadyTemplate::where('name', 'Fee Receipt')->update(['category' => 'Fee Receipt']);
        ReadyTemplate::where('name', 'Staff Id Card')->update(['category' => 'Staff Id Card']);
    }
}
