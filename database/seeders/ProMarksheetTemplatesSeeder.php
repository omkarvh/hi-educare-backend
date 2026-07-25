<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Certificate;

class ProMarksheetTemplatesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ---------------------------------------------------------
        // 1. CBSE TERM-WISE PROFESSIONAL (Portrait)
        // ---------------------------------------------------------
        $cbseTermWise = '
<div style="font-family: \'Roboto\', Arial, sans-serif; padding: 20px; background: #fff; border: 2px solid #2c3e50; border-radius: 8px;">
    <!-- Header -->
    <div style="display: flex; align-items: center; border-bottom: 3px solid #e74c3c; padding-bottom: 15px; margin-bottom: 20px;">
        <div style="width: 100px; text-align: center;">
            <img src="[school_logo_url]" style="max-width: 80px; max-height: 80px;" alt="Logo">
        </div>
        <div style="flex: 1; text-align: center;">
            <h1 style="margin: 0; color: #2c3e50; font-size: 26px; text-transform: uppercase; font-weight: 900;">[school_name]</h1>
            <p style="margin: 4px 0; color: #7f8c8d; font-size: 13px;">[school_address]</p>
            <p style="margin: 0; font-weight: bold; color: #e74c3c; font-size: 14px;">AFFILIATED TO CENTRAL BOARD OF SECONDARY EDUCATION, NEW DELHI</p>
        </div>
        <div style="width: 100px; text-align: right;">
             <div style="font-size: 10px; border: 1px solid #ccc; padding: 5px; text-align: center;">Affiliation No:<br><strong>1234567</strong></div>
        </div>
    </div>

    <!-- Report Title -->
    <div style="text-align: center; margin-bottom: 25px;">
        <span style="background: #2c3e50; color: white; padding: 8px 30px; border-radius: 20px; font-size: 16px; font-weight: bold; letter-spacing: 1px;">
            ACADEMIC PERFORMANCE REPORT - [academic_session]
        </span>
    </div>

    <!-- Student Info Matrix -->
    <div style="display: flex; justify-content: space-between; margin-bottom: 25px;">
        <div style="flex: 1; border: 1px solid #bdc3c7; border-radius: 8px; padding: 15px; background: #fdfdfd;">
            <table style="width: 100%; font-size: 13px; line-height: 2;">
                <tr>
                    <td style="font-weight: bold; color: #34495e; width: 25%;">Student\'s Name:</td>
                    <td style="border-bottom: 1px dashed #ccc; width: 35%;"><strong>[student_name]</strong></td>
                    <td style="font-weight: bold; color: #34495e; width: 20%;">Class & Sec:</td>
                    <td style="border-bottom: 1px dashed #ccc;"><strong>[class_section]</strong></td>
                </tr>
                <tr>
                    <td style="font-weight: bold; color: #34495e;">Mother\'s Name:</td>
                    <td style="border-bottom: 1px dashed #ccc;">[mother_name]</td>
                    <td style="font-weight: bold; color: #34495e;">Roll No:</td>
                    <td style="border-bottom: 1px dashed #ccc;">[roll_no]</td>
                </tr>
                <tr>
                    <td style="font-weight: bold; color: #34495e;">Father\'s Name:</td>
                    <td style="border-bottom: 1px dashed #ccc;">[father_name]</td>
                    <td style="font-weight: bold; color: #34495e;">Adm No:</td>
                    <td style="border-bottom: 1px dashed #ccc;">[admission_no]</td>
                </tr>
                <tr>
                    <td style="font-weight: bold; color: #34495e;">Date of Birth:</td>
                    <td style="border-bottom: 1px dashed #ccc;">[dob]</td>
                    <td style="font-weight: bold; color: #34495e;">Attendance:</td>
                    <td style="border-bottom: 1px dashed #ccc;">210/225</td>
                </tr>
            </table>
        </div>
        <div style="width: 120px; text-align: right; display: flex; flex-direction: column; align-items: flex-end; justify-content: center; padding-left: 15px;">
            <img src="[student_photo_url]" style="width: 90px; height: 110px; border: 3px solid #ecf0f1; border-radius: 4px; object-fit: cover;">
        </div>
    </div>

    <!-- Part 1: Scholastic Areas -->
    <div style="margin-bottom: 20px;">
        <h3 style="margin: 0 0 10px 0; font-size: 15px; color: #c0392b; border-bottom: 2px solid #c0392b; display: inline-block;">PART 1: SCHOLASTIC AREAS</h3>
        [consolidated_marks_table]
    </div>

    <!-- Part 2: Co-Scholastic & Remarks -->
    <div style="display: flex; gap: 20px; margin-bottom: 20px;">
        <div style="flex: 3;">
            <h3 style="margin: 0 0 10px 0; font-size: 15px; color: #2980b9; border-bottom: 2px solid #2980b9; display: inline-block;">PART 2: CO-SCHOLASTIC AREAS</h3>
            [cocurricular_table]
        </div>
        <div style="flex: 2;">
            <h3 style="margin: 0 0 10px 0; font-size: 15px; color: #27ae60; border-bottom: 2px solid #27ae60; display: inline-block;">REMARKS</h3>
            <table style="width: 100%; border-collapse: collapse; font-size: 12px; border: 1px solid #bdc3c7;">
                <tr>
                    <th style="border: 1px solid #bdc3c7; background: #f2f2f2; padding: 8px; text-align: left;">Term I Remark</th>
                </tr>
                <tr>
                    <td style="border: 1px solid #bdc3c7; padding: 10px; height: 50px; vertical-align: top;">[teacher_remark_term_1]</td>
                </tr>
                <tr>
                    <th style="border: 1px solid #bdc3c7; background: #f2f2f2; padding: 8px; text-align: left;">Term II Remark</th>
                </tr>
                <tr>
                    <td style="border: 1px solid #bdc3c7; padding: 10px; height: 50px; vertical-align: top;">[teacher_remark_term_2]</td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Final Result & Signatures -->
    <div style="border: 2px solid #2c3e50; border-radius: 8px; padding: 15px; background: #f8f9fa;">
        <div style="font-size: 16px; font-weight: bold; text-align: center; margin-bottom: 40px; color: #c0392b;">
            FINAL RESULT: [result_status]
        </div>
        <div style="display: flex; justify-content: space-between; text-align: center; font-weight: bold; font-size: 13px;">
            <div style="width: 200px;">
                <hr style="border-top: 1px solid #000; margin-bottom: 5px;">
                Class Teacher\'s Signature
            </div>
            <div style="width: 100px;">
                [qr_code]
            </div>
            <div style="width: 200px;">
                <hr style="border-top: 1px solid #000; margin-bottom: 5px;">
                Principal\'s Signature
            </div>
        </div>
    </div>
</div>';

        // ---------------------------------------------------------
        // 2. ICSE COMPREHENSIVE REPORT (Portrait)
        // ---------------------------------------------------------
        $icseComprehensive = '
<div style="font-family: \'Georgia\', serif; padding: 30px; background: #fff; min-height: 1000px; border: 1px solid #ccc; box-shadow: inset 0 0 10px rgba(0,0,0,0.05); position: relative;">
    <!-- Watermark -->
    <div style="position: absolute; top: 30%; left: 0; right: 0; bottom: 0; background: url(\'[school_logo_url]\') center center no-repeat; background-size: contain; opacity: 0.05; z-index: 0;"></div>
    
    <div style="position: relative; z-index: 1;">
        <!-- Header -->
        <table style="width: 100%; border-bottom: 4px double #111; padding-bottom: 10px; margin-bottom: 20px;">
            <tr>
                <td style="width: 15%; text-align: center;"><img src="[school_logo_url]" style="max-height: 90px;"></td>
                <td style="width: 70%; text-align: center;">
                    <h1 style="margin: 0; font-size: 32px; color: #000; font-weight: normal; letter-spacing: 2px; text-transform: uppercase;">[school_name]</h1>
                    <p style="margin: 5px 0; font-size: 14px; font-style: italic;">(Affiliated to the Council for the Indian School Certificate Examinations)</p>
                    <p style="margin: 0; font-size: 12px; color: #444;">[school_address]</p>
                </td>
                <td style="width: 15%; text-align: center;">
                    <div style="border: 2px solid #111; padding: 5px; font-size: 12px; font-weight: bold;">School Code<br><span style="font-size: 16px;">AB123</span></div>
                </td>
            </tr>
        </table>

        <!-- Sub Title -->
        <div style="text-align: center; margin-bottom: 30px;">
            <h2 style="margin: 0; font-size: 22px; text-decoration: underline; text-underline-offset: 4px;">PUPIL\'S PERFORMANCE PROFILE</h2>
            <p style="margin: 5px 0; font-weight: bold; font-size: 14px;">ACADEMIC YEAR : [academic_session]</p>
        </div>

        <!-- Student Profile -->
        <div style="border: 1px solid #000; padding: 15px; margin-bottom: 25px; background: #fdfdfd; display: flex; align-items: stretch;">
            <div style="flex: 1;">
                <table style="width: 100%; font-size: 14px; line-height: 2;">
                    <tr>
                        <td style="width: 25%;"><strong>Name of Pupil:</strong></td><td style="width: 45%; border-bottom: 1px solid #ccc;"><strong>[student_name]</strong></td>
                        <td style="width: 15%;"><strong>Class:</strong></td><td style="width: 15%; border-bottom: 1px solid #ccc;">[class_section]</td>
                    </tr>
                    <tr>
                        <td><strong>Father\'s Name:</strong></td><td style="border-bottom: 1px solid #ccc;">[father_name]</td>
                        <td><strong>Roll No:</strong></td><td style="border-bottom: 1px solid #ccc;">[roll_no]</td>
                    </tr>
                    <tr>
                        <td><strong>Mother\'s Name:</strong></td><td style="border-bottom: 1px solid #ccc;">[mother_name]</td>
                        <td><strong>Adm No:</strong></td><td style="border-bottom: 1px solid #ccc;">[admission_no]</td>
                    </tr>
                    <tr>
                        <td><strong>Date of Birth:</strong></td><td style="border-bottom: 1px solid #ccc;">[dob]</td>
                        <td><strong>House:</strong></td><td style="border-bottom: 1px solid #ccc;">Blue</td>
                    </tr>
                </table>
            </div>
            <div style="width: 100px; border-left: 1px solid #000; padding-left: 15px; display: flex; align-items: center; justify-content: center;">
                <img src="[student_photo_url]" style="width: 80px; height: 100px; border: 1px solid #000; object-fit: cover;">
            </div>
        </div>

        <!-- Academics -->
        <div style="margin-bottom: 25px;">
            <h3 style="margin: 0 0 10px 0; font-size: 16px; background: #eee; padding: 5px; border-left: 4px solid #111;">I. ACADEMIC PERFORMANCE (Scholastic)</h3>
            [consolidated_marks_table]
        </div>

        <!-- Supw / Cocurricular -->
        <div style="margin-bottom: 25px; display: flex; gap: 20px;">
            <div style="flex: 1;">
                <h3 style="margin: 0 0 10px 0; font-size: 16px; background: #eee; padding: 5px; border-left: 4px solid #111;">II. SUPW & CO-CURRICULAR</h3>
                [cocurricular_table]
            </div>
            <div style="flex: 1;">
                <h3 style="margin: 0 0 10px 0; font-size: 16px; background: #eee; padding: 5px; border-left: 4px solid #111;">III. ATTENDANCE & REMARKS</h3>
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <tr>
                        <td style="border: 1px solid #000; padding: 8px; width: 40%;"><strong>Total Meetings:</strong></td>
                        <td style="border: 1px solid #000; padding: 8px;">210</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #000; padding: 8px;"><strong>Meetings Attended:</strong></td>
                        <td style="border: 1px solid #000; padding: 8px;">198</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #000; padding: 8px;"><strong>Attendance %:</strong></td>
                        <td style="border: 1px solid #000; padding: 8px;">94.2%</td>
                    </tr>
                    <tr>
                        <td colspan="2" style="border: 1px solid #000; padding: 8px; height: 80px; vertical-align: top;">
                            <strong>Class Teacher\'s Remarks:</strong><br>
                            [teacher_remark]
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Result -->
        <div style="border-top: 2px solid #000; border-bottom: 2px solid #000; padding: 15px 0; text-align: center; font-size: 18px; margin-bottom: 60px; background: #fcfcfc;">
            <strong>Result / Promotion:</strong> <span style="text-decoration: underline; text-underline-offset: 4px;">[result_status]</span>
        </div>

        <!-- Signatures -->
        <div style="display: flex; justify-content: space-between; text-align: center; font-weight: bold;">
            <div style="width: 150px; border-top: 1px dashed #000; padding-top: 10px;">Parent\'s Signature</div>
            <div style="width: 150px; border-top: 1px dashed #000; padding-top: 10px;">Class Teacher</div>
            <div style="width: 150px; border-top: 1px dashed #000; padding-top: 10px;">Head of Institution</div>
        </div>
    </div>
</div>';

        // ---------------------------------------------------------
        // 3. MODERN MINIMALIST (High School)
        // ---------------------------------------------------------
        $modernMinimalist = '
<div style="font-family: \'Inter\', \'Helvetica Neue\', sans-serif; padding: 40px; background: #FAFAFA; color: #1a1a1a;">
    <div style="display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #1a1a1a; padding-bottom: 20px; margin-bottom: 30px;">
        <div>
            <img src="[school_logo_url]" style="max-height: 50px; margin-bottom: 10px;">
            <h1 style="margin: 0; font-size: 24px; font-weight: 800; letter-spacing: -0.5px;">[school_name]</h1>
            <p style="margin: 0; font-size: 12px; color: #666;">[school_address]</p>
        </div>
        <div style="text-align: right;">
            <h2 style="margin: 0; font-size: 14px; text-transform: uppercase; color: #666; letter-spacing: 2px;">Academic Transcript</h2>
            <p style="margin: 5px 0 0 0; font-weight: 600; font-size: 16px;">[academic_session]</p>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-bottom: 40px;">
        <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); border: 1px solid #eee;">
            <h3 style="margin: 0 0 15px 0; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #888;">Student Profile</h3>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; font-size: 14px;">
                <div><span style="color: #666; display: block; font-size: 11px; text-transform: uppercase;">Name</span><strong>[student_name]</strong></div>
                <div><span style="color: #666; display: block; font-size: 11px; text-transform: uppercase;">Student ID</span><strong>[admission_no]</strong></div>
                <div><span style="color: #666; display: block; font-size: 11px; text-transform: uppercase;">Grade/Level</span><strong>[class_section]</strong></div>
                <div><span style="color: #666; display: block; font-size: 11px; text-transform: uppercase;">Date of Birth</span><strong>[dob]</strong></div>
            </div>
        </div>
        <div style="background: #1a1a1a; color: #fff; padding: 20px; border-radius: 8px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center;">
            <span style="font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #aaa;">Final Outcome</span>
            <div style="font-size: 24px; font-weight: 800; margin-top: 5px;">[result_status]</div>
        </div>
    </div>

    <div style="margin-bottom: 30px;">
        <h3 style="margin: 0 0 15px 0; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #888;">Academic Performance</h3>
        <div style="background: #fff; padding: 10px; border-radius: 8px; border: 1px solid #eee;">
            [consolidated_marks_table]
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 50px;">
        <div>
            <h3 style="margin: 0 0 15px 0; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #888;">Co-Curricular</h3>
            <div style="background: #fff; padding: 10px; border-radius: 8px; border: 1px solid #eee;">
                [cocurricular_table]
            </div>
        </div>
        <div>
            <h3 style="margin: 0 0 15px 0; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #888;">Advisor\'s Note</h3>
            <div style="background: #fff; padding: 20px; border-radius: 8px; border: 1px solid #eee; font-style: italic; font-size: 14px; min-height: 80px;">
                "[teacher_remark]"
            </div>
        </div>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; padding-top: 30px; border-top: 1px solid #eee;">
        <div>[qr_code]</div>
        <div style="text-align: center; width: 200px;">
            <div style="border-bottom: 1px solid #1a1a1a; height: 30px; margin-bottom: 5px;"></div>
            <span style="font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #888;">Head of School</span>
        </div>
    </div>
</div>';

        // ---------------------------------------------------------
        // 4. PRIMARY YEARS COLORFUL (Landscape)
        // ---------------------------------------------------------
        $primaryYearsColorful = '
<div style="font-family: \'Comic Sans MS\', \'Fredoka One\', sans-serif; padding: 20px; background: #f0f8ff; border: 15px solid #ffcc00; border-radius: 20px;">
    <!-- Colorful Header Space -->
    <div style="display: flex; background: #fff; border-radius: 15px; padding: 20px; margin-bottom: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); align-items: center;">
        <div style="width: 100px; padding-right: 20px;"><img src="[school_logo_url]" style="width: 100%;"></div>
        <div style="flex: 1;">
            <h1 style="margin: 0; color: #ff3366; font-size: 32px; text-shadow: 2px 2px 0px #ffe6eb;">[school_name]</h1>
            <p style="margin: 0; color: #33ccff; font-weight: bold; font-size: 16px;">Learning is Fun! 🌟</p>
        </div>
        <div style="background: #ff9900; color: #fff; padding: 10px 20px; border-radius: 30px; font-size: 18px; font-weight: bold; transform: rotate(5deg);">
            [academic_session]
        </div>
    </div>

    <div style="display: flex; gap: 20px;">
        <!-- Left Column: Student Details & Photo -->
        <div style="width: 30%; background: #fff; border-radius: 15px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05);">
            <div style="text-align: center; margin-bottom: 15px;">
                <div style="width: 120px; height: 120px; border-radius: 50%; border: 5px solid #33ccff; overflow: hidden; margin: 0 auto;">
                    <img src="[student_photo_url]" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <h2 style="color: #ff3366; margin: 10px 0 0 0;">[student_name]</h2>
                <p style="color: #666; margin: 5px 0;">Class: <strong>[class_section]</strong></p>
            </div>
            
            <div style="background: #f9f9f9; padding: 15px; border-radius: 10px; font-size: 13px; line-height: 1.8;">
                <div><span style="color: #ff9900; font-weight: bold;">Admission No:</span> [admission_no]</div>
                <div><span style="color: #33ccff; font-weight: bold;">Roll No:</span> [roll_no]</div>
                <div><span style="color: #66cc33; font-weight: bold;">DOB:</span> [dob]</div>
                <div><span style="color: #9933cc; font-weight: bold;">Father:</span> [father_name]</div>
                <div><span style="color: #ff3366; font-weight: bold;">Mother:</span> [mother_name]</div>
            </div>

            <div style="margin-top: 20px;">
                <h3 style="color: #ff9900; text-align: center; margin: 0 0 10px 0;">Teacher\'s Note 📝</h3>
                <div style="background: #fff8e1; border: 2px dashed #ffcc80; padding: 15px; border-radius: 10px; font-size: 14px; text-align: center;">
                    [teacher_remark]
                </div>
            </div>
        </div>

        <!-- Right Column: Grades -->
        <div style="width: 70%; display: flex; flex-direction: column; gap: 20px;">
            <div style="background: #fff; border-radius: 15px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05);">
                <h3 style="color: #33ccff; margin: 0 0 15px 0; border-bottom: 2px solid #33ccff; padding-bottom: 5px;">🚀 Scholastic Progress</h3>
                [consolidated_marks_table]
            </div>

            <div style="display: flex; gap: 20px;">
                <div style="flex: 1; background: #fff; border-radius: 15px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05);">
                    <h3 style="color: #66cc33; margin: 0 0 15px 0; border-bottom: 2px solid #66cc33; padding-bottom: 5px;">🎨 Co-Scholastic</h3>
                    [cocurricular_table]
                </div>
                <div style="width: 40%; background: #fff; border-radius: 15px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); display: flex; flex-direction: column; align-items: center; justify-content: center;">
                    <h3 style="color: #9933cc; margin: 0 0 10px 0;">Final Result 🏆</h3>
                    <div style="background: #9933cc; color: white; padding: 10px 20px; border-radius: 10px; font-size: 20px; font-weight: bold; width: 100%; text-align: center;">
                        [result_status]
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Signatures -->
    <div style="display: flex; justify-content: space-around; margin-top: 30px; font-weight: bold; color: #555;">
        <div style="text-align: center;">
            <hr style="border: 2px solid #ff3366; width: 150px; margin-bottom: 5px;">
            Parent\'s Sign
        </div>
        <div style="text-align: center;">
            <hr style="border: 2px solid #33ccff; width: 150px; margin-bottom: 5px;">
            Teacher\'s Sign
        </div>
        <div style="text-align: center;">
            <hr style="border: 2px solid #66cc33; width: 150px; margin-bottom: 5px;">
            Principal\'s Sign
        </div>
    </div>
</div>';

        // ---------------------------------------------------------
        // 5. CAMBRIDGE / IGCSE STYLE (Portrait)
        // ---------------------------------------------------------
        $cambridgeStyle = '
<div style="font-family: \'Times New Roman\', Times, serif; padding: 40px; background: #fff; border: 1px solid #ddd;">
    <div style="text-align: center; border-bottom: 1px solid #000; padding-bottom: 20px; margin-bottom: 30px;">
        <img src="[school_logo_url]" style="height: 60px; margin-bottom: 10px;">
        <h1 style="margin: 0; font-size: 24px; font-weight: normal; letter-spacing: 1px;">[school_name]</h1>
        <p style="margin: 5px 0 0 0; font-size: 14px;">STATEMENT OF RESULTS</p>
    </div>

    <div style="display: flex; justify-content: space-between; margin-bottom: 30px; font-size: 12px; line-height: 1.5;">
        <table style="width: 45%;">
            <tr><td style="width: 40%;">CANDIDATE NAME:</td><td><strong>[student_name]</strong></td></tr>
            <tr><td>DATE OF BIRTH:</td><td>[dob]</td></tr>
            <tr><td>CENTRE NUMBER:</td><td>IN123</td></tr>
        </table>
        <table style="width: 45%;">
            <tr><td style="width: 40%;">CANDIDATE NUMBER:</td><td>[admission_no]</td></tr>
            <tr><td>SYLLABUS / LEVEL:</td><td>[class_section]</td></tr>
            <tr><td>SERIES:</td><td>[academic_session]</td></tr>
        </table>
    </div>

    <div style="min-height: 400px; margin-bottom: 30px;">
        <p style="font-size: 12px; margin-bottom: 10px;">Syllabuses taken and grades achieved:</p>
        [consolidated_marks_table]
        
        <p style="font-size: 12px; margin-top: 30px;">Extra-Curricular Assessments:</p>
        [cocurricular_table]
    </div>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 50px;">
        <div style="width: 60%;">
            <p style="font-size: 11px; color: #555; text-align: justify;">
                <strong>Explanatory Notes:</strong><br>
                This statement of results is not a certificate. CIE reserves the right to amend the information given on this statement, which will be confirmed by the issue of certificates. Grades A*(a*) to G(g) indicate the standard reached, A*(a*) being the highest and G(g) the lowest.
            </p>
            <p style="font-size: 11px; margin-top: 10px;">
                <strong>Result:</strong> [result_status]
            </p>
        </div>
        <div style="width: 30%; text-align: center;">
            <div style="border-bottom: 1px solid #000; height: 30px; margin-bottom: 5px;"></div>
            <p style="margin: 0; font-size: 12px;">Vice-Chancellor</p>
        </div>
    </div>
</div>';

        // ---------------------------------------------------------
        // 6. PREMIUM DARK CORPORATE (Portrait)
        // ---------------------------------------------------------
        $premiumDark = '
<div style="font-family: \'Helvetica Neue\', Helvetica, Arial, sans-serif; padding: 0; background: #1a1a1a; color: #eee; border-radius: 10px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
    <div style="background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%); padding: 30px; color: #111; text-align: center; position: relative;">
        <div style="position: absolute; left: 30px; top: 50%; transform: translateY(-50%);">
            <img src="[school_logo_url]" style="height: 70px; border-radius: 5px; box-shadow: 0 2px 10px rgba(0,0,0,0.2);">
        </div>
        <h1 style="margin: 0; font-size: 28px; font-weight: 300; letter-spacing: 2px;">[school_name]</h1>
        <p style="margin: 5px 0 0 0; font-size: 13px; font-weight: 500; letter-spacing: 1px;">EXECUTIVE PERFORMANCE REPORT</p>
    </div>

    <div style="padding: 40px;">
        <div style="display: flex; gap: 30px; margin-bottom: 40px; border-bottom: 1px solid #333; padding-bottom: 30px;">
            <div style="width: 100px;">
                <img src="[student_photo_url]" style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%; border: 3px solid #FFD700;">
            </div>
            <div style="flex: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 15px; font-size: 13px;">
                <div><span style="color: #888; display: block; font-size: 11px; text-transform: uppercase;">Student</span><strong style="color: #fff; font-size: 15px;">[student_name]</strong></div>
                <div><span style="color: #888; display: block; font-size: 11px; text-transform: uppercase;">Session</span><strong style="color: #FFD700;">[academic_session]</strong></div>
                <div><span style="color: #888; display: block; font-size: 11px; text-transform: uppercase;">ID Number</span><strong style="color: #fff;">[admission_no]</strong></div>
                <div><span style="color: #888; display: block; font-size: 11px; text-transform: uppercase;">Cohort / Group</span><strong style="color: #fff;">[class_section]</strong></div>
            </div>
        </div>

        <div style="margin-bottom: 40px;">
            <h3 style="color: #FFD700; font-weight: 400; font-size: 14px; letter-spacing: 1px; border-bottom: 1px solid #333; padding-bottom: 10px; margin-bottom: 20px;">ACADEMIC METRICS</h3>
            <div style="background: #222; padding: 1px; border-radius: 5px;">
                <!-- NOTE: The renderer needs to output Dark Mode compatible tables for this to work perfectly, 
                     but we wrap it here assuming standard HTML can inherit some dark mode css or be overridden -->
                [consolidated_marks_table]
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 40px;">
            <div>
                <h3 style="color: #FFD700; font-weight: 400; font-size: 14px; letter-spacing: 1px; border-bottom: 1px solid #333; padding-bottom: 10px;">CO-CURRICULAR</h3>
                [cocurricular_table]
            </div>
            <div>
                 <h3 style="color: #FFD700; font-weight: 400; font-size: 14px; letter-spacing: 1px; border-bottom: 1px solid #333; padding-bottom: 10px;">DIRECTOR\'S REMARK</h3>
                 <p style="font-size: 13px; line-height: 1.6; color: #ccc; font-style: italic;">"[principal_remark]"</p>
            </div>
        </div>

        <div style="background: #222; border-left: 4px solid #FFD700; padding: 20px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <span style="color: #888; font-size: 11px; text-transform: uppercase;">Final Status</span>
                <div style="font-size: 20px; font-weight: bold; color: #fff;">[result_status]</div>
            </div>
            <div style="text-align: right; width: 150px;">
                <div style="border-bottom: 1px solid #555; height: 30px; margin-bottom: 5px;"></div>
                <span style="color: #888; font-size: 11px; text-transform: uppercase;">Authorized Signature</span>
            </div>
        </div>
    </div>
</div>';

        // ---------------------------------------------------------
        // 7. PORTRAIT MULTI-EXAM LEDGER (Portrait)
        // ---------------------------------------------------------
        $portraitLedger = '
<div style="font-family: \'Courier New\', Courier, monospace; padding: 20px; font-size: 12px; border: 1px solid #000;">
    <div style="text-align: center; margin-bottom: 20px;">
        <h1 style="margin: 0; font-size: 20px;">[school_name]</h1>
        <p style="margin: 0;">=====================================================</p>
        <h2 style="margin: 5px 0; font-size: 16px;">STUDENT EVALUATION LEDGER</h2>
        <p style="margin: 0;">SESSION: [academic_session]</p>
        <p style="margin: 0;">=====================================================</p>
    </div>

    <div style="display: flex; border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 20px;">
        <div style="flex: 1;">
            <strong>STUDENT :</strong> [student_name]<br>
            <strong>ID/A.NO :</strong> [admission_no]<br>
            <strong>FATHER  :</strong> [father_name]
        </div>
        <div style="flex: 1;">
            <strong>CLASS   :</strong> [class_section]<br>
            <strong>ROLL NO :</strong> [roll_no]<br>
            <strong>D.O.B   :</strong> [dob]
        </div>
    </div>

    <div style="margin-bottom: 20px;">
        <h3 style="margin: 0 0 10px 0; font-size: 14px;">--- SCHOLASTIC EVALUATION ---</h3>
        <!-- This assumes the marks table is configured to show multiple exams horizontally -->
        [consolidated_marks_table]
    </div>

    <div style="margin-bottom: 20px;">
        <h3 style="margin: 0 0 10px 0; font-size: 14px;">--- CO-SCHOLASTIC EVALUATION ---</h3>
        [cocurricular_table]
    </div>

    <div style="border-top: 1px dashed #000; padding-top: 10px; margin-bottom: 30px;">
        <strong>REMARKS:</strong> [teacher_remark]
    </div>

    <div style="border-top: 1px dashed #000; padding-top: 10px;">
        <strong>FINAL VERDICT:</strong> [result_status]
    </div>

    <div style="display: flex; justify-content: space-between; margin-top: 50px;">
        <span>______________________<br>CLASS TEACHER</span>
        <span>______________________<br>PRINCIPAL</span>
    </div>
</div>';

        // ---------------------------------------------------------
        // 8. LANDSCAPE TRI-FOLD BROCHURE (Landscape)
        // ---------------------------------------------------------
        $landscapeTrifold = '
<div style="font-family: \'Arial\', sans-serif; display: flex; width: 100%; height: 95vh; background: #fff;">
    <!-- First Panel (Left Fold - Inside Left) -->
    <div style="width: 33.33%; border-right: 1px dashed #ccc; padding: 20px; box-sizing: border-box; display: flex; flex-direction: column;">
        <div style="text-align: center; margin-bottom: 20px;">
            <img src="[school_logo_url]" style="height: 50px;">
            <h2 style="margin: 10px 0 5px 0; font-size: 16px; color: #333;">[school_name]</h2>
            <div style="font-size: 11px; color: #666;">[school_address]</div>
        </div>
        <div style="flex: 1;">
            <h3 style="font-size: 13px; border-bottom: 1px solid #333; padding-bottom: 5px;">Student Profile</h3>
            <table style="width: 100%; font-size: 12px; line-height: 2;">
                <tr><td><strong>Name:</strong></td><td>[student_name]</td></tr>
                <tr><td><strong>Class:</strong></td><td>[class_section]</td></tr>
                <tr><td><strong>Roll No:</strong></td><td>[roll_no]</td></tr>
                <tr><td><strong>Adm No:</strong></td><td>[admission_no]</td></tr>
                <tr><td><strong>D.O.B:</strong></td><td>[dob]</td></tr>
                <tr><td><strong>Parent:</strong></td><td>[father_name]</td></tr>
            </table>
            
            <h3 style="font-size: 13px; border-bottom: 1px solid #333; padding-bottom: 5px; margin-top: 20px;">Co-Scholastic</h3>
            [cocurricular_table]
            
            <div style="margin-top: 20px;">[qr_code]</div>
        </div>
    </div>

    <!-- Second Panel (Middle Fold - Center) -->
    <div style="width: 33.33%; border-right: 1px dashed #ccc; padding: 20px; box-sizing: border-box;">
        <h3 style="text-align: center; font-size: 16px; margin: 0 0 20px 0; color: #2C3E50;">ACADEMIC PERFORMANCE<br><span style="font-size: 12px; font-weight: normal;">[academic_session]</span></h3>
        <div style="font-size: 11px;">
            [consolidated_marks_table]
        </div>
    </div>

    <!-- Third Panel (Right Fold - Inside Right) -->
    <div style="width: 33.33%; padding: 20px; box-sizing: border-box; display: flex; flex-direction: column; justify-content: space-between;">
        <div>
            <h3 style="font-size: 13px; border-bottom: 1px solid #333; padding-bottom: 5px;">Grading Scale</h3>
            <div style="font-size: 10px;">[grading_scale_table]</div>
            
            <h3 style="font-size: 13px; border-bottom: 1px solid #333; padding-bottom: 5px; margin-top: 20px;">Attendance</h3>
            <div style="font-size: 11px;">[component:attendance]</div>
            
            <h3 style="font-size: 13px; border-bottom: 1px solid #333; padding-bottom: 5px; margin-top: 20px;">Teacher\'s Remark</h3>
            <div style="font-size: 12px; font-style: italic;">[teacher_remark]</div>
        </div>
        
        <div style="text-align: center; border: 2px solid #2C3E50; padding: 10px; border-radius: 5px;">
            <div style="font-size: 12px; font-weight: bold;">FINAL RESULT</div>
            <div style="font-size: 16px; color: #E74C3C; font-weight: bold; margin-top: 5px;">[result_status]</div>
        </div>
        
        <div style="display: flex; justify-content: space-between; margin-top: 30px; font-size: 11px; font-weight: bold; text-align: center;">
            <div style="width: 45%; border-top: 1px solid #000; padding-top: 5px;">Class Teacher</div>
            <div style="width: 45%; border-top: 1px solid #000; padding-top: 5px;">Principal</div>
        </div>
    </div>
</div>';

        // ---------------------------------------------------------
        // INSERT ALL TEMPLATES INTO CERTIFICATES FOR SCHOOL 71
        // ---------------------------------------------------------

        // Define all templates with their categories
        $templates = [
            ['name' => 'Pro | CBSE Term-Wise Professional Marksheet (Portrait)', 'content' => $cbseTermWise],
            ['name' => 'Pro | ICSE Comprehensive Report (Portrait)', 'content' => $icseComprehensive],
            ['name' => 'Pro | Modern Minimalist High School Marksheet (Portrait)', 'content' => $modernMinimalist],
            ['name' => 'Pro | Primary Years Colorful Marksheet (Landscape)', 'content' => $primaryYearsColorful],
            ['name' => 'Pro | Cambridge / IGCSE Style Marksheet (Portrait)', 'content' => $cambridgeStyle],
            ['name' => 'Pro | Premium Dark Corporate Marksheet (Portrait)', 'content' => $premiumDark],
            ['name' => 'Pro | Multi-Exam Ledger Marksheet (Portrait)', 'content' => $portraitLedger],
            ['name' => 'Pro | Landscape Tri-Fold Marksheet Brochure', 'content' => $landscapeTrifold],
        ];

        // Safely insert or update without truncating. 
        // ReportCardSetup looks in `certificates` where name LIKE %report%|%marksheet%.
        foreach ($templates as $template) {
            Certificate::updateOrCreate(
                [
                    'name' => $template['name'],
                    'school_id' => 71 // Yug International default school
                ],
                [
                    'content' => $template['content'],
                ]
            );
        }

        $this->command->info('8 Professional Marksheet Templates seeded into Certificates successfully! ✅');
    }
}
