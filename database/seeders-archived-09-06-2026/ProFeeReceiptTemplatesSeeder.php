<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Certificate; // We use Certificates table for all templates

class ProFeeReceiptTemplatesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // ---------------------------------------------------------
        // 1. Pro | Standard Corporate Fee Receipt (A4 Portrait)
        // ---------------------------------------------------------
        $corporateA4 = <<<'HTML'
<div style="font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 30px; border: 1px solid #e0e0e0; box-shadow: 0 4px 8px rgba(0,0,0,0.05); background-color: #ffffff;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #2c3e50; padding-bottom: 20px; margin-bottom: 30px;">
        <div style="display: flex; align-items: center;">
            <img src="[school_logo_url]" alt="School Logo" style="max-height: 80px; margin-right: 20px;">
            <div>
                <h1 style="margin: 0; color: #2c3e50; font-size: 24px; text-transform: uppercase; letter-spacing: 1px;">[school_name]</h1>
                <p style="margin: 5px 0 0 0; color: #7f8c8d; font-size: 13px;">[school_address]</p>
                <p style="margin: 2px 0 0 0; color: #7f8c8d; font-size: 13px;">Phone: [school_phone] | Email: [school_email]</p>
            </div>
        </div>
        <div style="text-align: right;">
            <h2 style="margin: 0; color: #34495e; font-size: 28px; text-transform: uppercase;">FEE RECEIPT</h2>
            <div style="margin-top: 15px; padding: 10px; background-color: #f8f9fa; border-radius: 4px; display: inline-block; text-align: left;">
                <p style="margin: 0 0 5px 0; font-size: 14px;"><strong>Receipt No:</strong> <span style="color: #e74c3c;">[receipt_no]</span></p>
                <p style="margin: 0; font-size: 14px;"><strong>Date:</strong> [payment_date]</p>
            </div>
        </div>
    </div>

    <div style="display: flex; justify-content: space-between; margin-bottom: 30px;">
        <div style="width: 60%;">
            <h3 style="margin: 0 0 10px 0; color: #2c3e50; font-size: 16px; border-bottom: 1px solid #ecf0f1; padding-bottom: 5px;">Student Details</h3>
            <table style="width: 100%; font-size: 14px;">
                <tr><td style="padding: 4px 0; width: 35%; color: #7f8c8d;">Student Name:</td><td style="padding: 4px 0; font-weight: bold;">[student_name]</td></tr>
                <tr><td style="padding: 4px 0; color: #7f8c8d;">Admission No:</td><td style="padding: 4px 0;">[admission_no]</td></tr>
                <tr><td style="padding: 4px 0; color: #7f8c8d;">Class & Section:</td><td style="padding: 4px 0;">[class_name] - [section_name]</td></tr>
                <tr><td style="padding: 4px 0; color: #7f8c8d;">Father's Name:</td><td style="padding: 4px 0;">[father_name]</td></tr>
            </table>
        </div>
        <div style="width: 35%;">
            <h3 style="margin: 0 0 10px 0; color: #2c3e50; font-size: 16px; border-bottom: 1px solid #ecf0f1; padding-bottom: 5px;">Payment Info</h3>
            <table style="width: 100%; font-size: 14px;">
                <tr><td style="padding: 4px 0; color: #7f8c8d;">Payment Mode:</td><td style="padding: 4px 0; text-transform: capitalize;">[payment_mode]</td></tr>
                <tr><td style="padding: 4px 0; color: #7f8c8d;">Transaction ID:</td><td style="padding: 4px 0;">[transaction_id]</td></tr>
                <tr><td style="padding: 4px 0; color: #7f8c8d;">Status:</td><td style="padding: 4px 0; color: #27ae60; font-weight: bold;">SUCCESS</td></tr>
            </table>
        </div>
    </div>

    <div style="margin-bottom: 30px;">
        [fee_group_breakdown_table]
    </div>

    <div style="display: flex; justify-content: flex-end; margin-bottom: 30px;">
        <div style="width: 50%; background-color: #fce4ec; border-radius: 6px; padding: 15px; border-left: 4px solid #e91e63;">
            <table style="width: 100%; font-size: 16px;">
                <tr>
                    <td style="padding: 5px 0; color: #333; font-weight: bold;">Amount Paid:</td>
                    <td style="padding: 5px 0; text-align: right; font-weight: bold; font-size: 20px; color: #e91e63;">[currency_symbol] [total_paid]</td>
                </tr>
                <tr>
                    <td colspan="2" style="padding-top: 10px; font-size: 13px; color: #555; font-style: italic;">
                        Amount in words: [total_in_words] Only.
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 50px; padding-top: 20px; border-top: 1px solid #ecf0f1;">
        <div style="text-align: center; width: 30%;">
            <p style="margin: 0; font-size: 12px; color: #95a5a6;">System Generated Receipt</p>
            <p style="margin: 5px 0 0 0; font-size: 12px; color: #95a5a6;">(No physical signature required)</p>
        </div>
        <div style="text-align: center;">
            <img src="[qr_code_url]" alt="QR Code" style="width: 90px; height: 90px; border: 1px solid #ddd; padding: 5px; border-radius: 4px;">
            <p style="margin: 5px 0 0 0; font-size: 11px; color: #7f8c8d;">Scan to Verify</p>
        </div>
        <div style="text-align: center; width: 30%;">
            <div style="border-bottom: 1px solid #333; height: 40px; margin-bottom: 5px;"></div>
            <p style="margin: 0; font-size: 14px; font-weight: bold; color: #2c3e50;">Authorized Signatory</p>
        </div>
    </div>
    
    <div style="text-align: center; margin-top: 30px; font-size: 11px; color: #bdc3c7;">
        Thank you for your timely payment. For any discrepancies, please contact the accounts office within 7 days.
    </div>
</div>
HTML;

        // ---------------------------------------------------------
        // 2. Pro | Minimalist Fee Receipt (A5 Landscape)
        // ---------------------------------------------------------
        $minimalistA5 = <<<'HTML'
<div style="font-family: 'Segoe UI', Arial, sans-serif; width: 100%; max-width: 800px; margin: 0 auto; color: #333;">
    <!-- Designed for A5 Landscape Printing (210 x 148 mm) -->
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 15px;">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <div style="display: flex; align-items: center;">
                    <img src="[school_logo_url]" alt="Logo" style="height: 60px; margin-right: 15px;">
                    <div>
                        <h2 style="margin: 0; font-size: 20px;">[school_name]</h2>
                        <div style="font-size: 11px; color: #666; margin-top: 3px;">[school_address] | Tel: [school_phone]</div>
                    </div>
                </div>
            </td>
            <td style="width: 40%; text-align: right; vertical-align: top;">
                <h1 style="margin: 0; font-size: 24px; font-weight: 300; letter-spacing: 2px; color: #555;">RECEIPT</h1>
                <div style="margin-top: 8px; font-size: 13px;">
                    <strong>No:</strong> [receipt_no]<br>
                    <strong>Date:</strong> [payment_date]
                </div>
            </td>
        </tr>
    </table>

    <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 13px;">
        <tr>
            <td style="width: 50%; padding: 10px; border: 1px solid #ddd; background: #fafafa; vertical-align: top;">
                <div style="margin-bottom: 5px;"><strong>Received From:</strong> [student_name]</div>
                <div style="margin-bottom: 5px;"><strong>Admission No:</strong> [admission_no]</div>
                <div><strong>Class:</strong> [class_name] - [section_name]</div>
            </td>
            <td style="width: 50%; padding: 10px; border: 1px solid #ddd; background: #fafafa; vertical-align: top;">
                <div style="margin-bottom: 5px;"><strong>Payment Method:</strong> [payment_mode]</div>
                <div style="margin-bottom: 5px;"><strong>Transaction Ref:</strong> [transaction_id]</div>
                <div style="font-size: 18px; font-weight: bold; margin-top: 10px; text-align: center; color: #2196F3;">
                    [currency_symbol] [total_paid]
                </div>
            </td>
        </tr>
    </table>

    <div style="min-height: 120px;">
        [fee_group_breakdown_table]
    </div>

    <table style="width: 100%; margin-top: 20px; font-size: 12px;">
        <tr>
            <td style="width: 70%; vertical-align: bottom;">
                <strong>Amount in Words:</strong><br>
                <span style="font-style: italic;">[currency_code] [total_in_words] Only</span>
            </td>
            <td style="width: 30%; text-align: center; vertical-align: bottom;">
                <div style="border-bottom: 1px dotted #999; height: 30px; margin-bottom: 5px;"></div>
                Cashier Signature
            </td>
        </tr>
    </table>
</div>
HTML;

        // ---------------------------------------------------------
        // 3. Pro | Thermal POS Receipt (80mm Width)
        // ---------------------------------------------------------
        $thermal80mm = <<<'HTML'
<div style="font-family: 'Courier New', Courier, monospace; width: 300px; margin: 0 auto; color: #000; font-size: 12px; line-height: 1.4; padding: 10px;">
    <!-- 80mm Thermal Printer Width (approx 300px) -->
    
    <div style="text-align: center; margin-bottom: 10px;">
        <img src="[school_logo_url]" alt="Logo" style="max-height: 50px; filter: grayscale(100%); margin-bottom: 5px;">
        <div style="font-weight: bold; font-size: 14px; text-transform: uppercase;">[school_name]</div>
        <div style="font-size: 10px;">[school_address]</div>
        <div style="font-size: 10px;">Tel: [school_phone]</div>
    </div>
    
    <div style="border-top: 1px dashed #000; border-bottom: 1px dashed #000; margin: 10px 0; padding: 5px 0; text-align: center; font-weight: bold; font-size: 14px;">
        FEE RECEIPT
    </div>
    
    <div style="margin-bottom: 10px;">
        RCVD: [payment_date]<br>
        RCPT: [receipt_no]<br>
        MODE: [payment_mode] <br>
        TXN : [transaction_id]
    </div>
    
    <div style="border-bottom: 1px dashed #000; margin-bottom: 10px; padding-bottom: 5px;">
        <strong>STU :</strong> [student_name]<br>
        <strong>ADM :</strong> [admission_no]<br>
        <strong>CLS :</strong> [class_name]-[section_name]
    </div>
    
    <!-- We don't use the full HTML table here, we just show total because thermal space is tight, or rely on the HTML table fitting if custom styled -->
    <div style="margin-bottom: 15px;">
        [fee_group_breakdown_table]
    </div>
    
    <div style="border-top: 1px dashed #000; padding-top: 10px; margin-bottom: 15px;">
        <table style="width: 100%; font-weight: bold; font-size: 16px;">
            <tr>
                <td>TOTAL:</td>
                <td style="text-align: right;">[currency_symbol][total_paid]</td>
            </tr>
        </table>
    </div>

    <div style="text-align: center; margin-bottom: 15px;">
        <img src="[qr_code_url]" alt="QR" style="width: 80px; height: 80px;">
        <div style="font-size: 9px; margin-top: 5px;">Scan for digital copy</div>
    </div>
    
    <div style="text-align: center; font-size: 10px;">
        System Generated Receipt.<br>
        Thank you!
    </div>
    <div style="text-align: center; margin-top: 20px;">
        .
    </div> <!-- Thermal printers need space to cut -->
</div>
<style>
    /* Override table styles inside thermal receipt */
    table th, table td { font-size: 11px !important; padding: 2px !important; border: none !important; }
    table thead tr { border-bottom: 1px dashed #000 !important; background: transparent !important; }
    table tfoot tr { border-top: 1px dashed #000 !important; }
    h4 { font-size: 12px !important; margin: 5px 0 !important; text-decoration: underline; }
</style>
HTML;

        // ---------------------------------------------------------
        // 4. Pro | Modern School Invoice (A4 Portrait Colorful)
        // ---------------------------------------------------------
        $modernColorA4 = <<<'HTML'
<div style="font-family: 'Open Sans', 'Roboto', sans-serif; max-width: 800px; margin: 0 auto; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-radius: 8px; overflow: hidden; background: #fff;">
    <!-- Header banner -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); padding: 40px; color: #fff; display: flex; justify-content: space-between; align-items: center;">
        <div style="width: 60%;">
            <h1 style="margin: 0 0 5px 0; font-size: 28px; font-weight: 700; letter-spacing: 1px;">TAX INVOICE / RECEIPT</h1>
            <p style="margin: 0; color: #cddc39; font-size: 15px;">Payment Verified & Confirmed</p>
        </div>
        <div style="text-align: right;">
            <p style="margin: 0; font-size: 14px; opacity: 0.8;">Receipt Number</p>
            <h2 style="margin: 5px 0 0 0; font-size: 24px;">[receipt_no]</h2>
        </div>
    </div>

    <!-- Info Section -->
    <div style="padding: 40px; display: flex; justify-content: space-between; border-bottom: 1px solid #eee;">
        <div style="width: 45%;">
            <p style="font-size: 12px; font-weight: bold; color: #888; text-transform: uppercase; margin: 0 0 10px 0;">Institution</p>
            <h3 style="margin: 0 0 5px 0; color: #333; font-size: 18px;">[school_name]</h3>
            <p style="margin: 0; color: #666; font-size: 14px; line-height: 1.5;">[school_address]<br>[school_phone]<br>[school_email]</p>
        </div>
        <div style="width: 45%;">
            <p style="font-size: 12px; font-weight: bold; color: #888; text-transform: uppercase; margin: 0 0 10px 0;">Billed To (Student)</p>
            <h3 style="margin: 0 0 5px 0; color: #333; font-size: 18px;">[student_name]</h3>
            <p style="margin: 0; color: #666; font-size: 14px; line-height: 1.5;">
                Adm No: <strong>[admission_no]</strong><br>
                Class: <strong>[class_name] - [section_name]</strong><br>
                Parent: [father_name]
            </p>
        </div>
    </div>

    <!-- Transaction Bar -->
    <div style="background-color: #f8f9fe; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <span style="font-size: 12px; color: #888; display: block;">Payment Date</span>
            <span style="font-size: 15px; font-weight: bold; color: #333;">[payment_date]</span>
        </div>
        <div>
            <span style="font-size: 12px; color: #888; display: block;">Method</span>
            <span style="font-size: 15px; font-weight: bold; color: #333; text-transform: capitalize;">[payment_mode]</span>
        </div>
        <div>
            <span style="font-size: 12px; color: #888; display: block;">Transaction ID</span>
            <span style="font-size: 15px; font-weight: bold; color: #333;">[transaction_id]</span>
        </div>
    </div>

    <!-- Line Items -->
    <div style="padding: 40px;">
        <div class="custom-table-wrapper" style="margin-bottom: 30px;">
            [fee_group_breakdown_table]
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; background: #e8f4f8; padding: 25px; border-radius: 8px;">
            <div style="width: 60%;">
                <p style="margin: 0 0 5px 0; font-size: 13px; color: #555;">Amount in Words</p>
                <p style="margin: 0; font-size: 14px; font-weight: bold; color: #00bcd4;">[currency_code] [total_in_words]</p>
            </div>
            <div style="text-align: right;">
                <p style="margin: 0 0 5px 0; font-size: 13px; color: #555;">Grand Total Paid</p>
                <h2 style="margin: 0; font-size: 32px; font-weight: 800; color: #4b6cb7;">[currency_symbol][total_paid]</h2>
            </div>
        </div>
    </div>
</div>
<style>
    .custom-table-wrapper table { border: none !important; }
    .custom-table-wrapper th { background-color: #f1f4f8 !important; border: none !important; padding: 12px 15px !important; color: #555 !important; font-weight: 600 !important; }
    .custom-table-wrapper td { border: none !important; border-bottom: 1px solid #eee !important; padding: 12px 15px !important; color: #444 !important; }
    .custom-table-wrapper tfoot td { border-bottom: none !important; border-top: 2px solid #ddd !important; }
    .custom-table-wrapper h4 { color: #4b6cb7 !important; border-bottom: 2px solid #4b6cb7 !important; display: inline-block; }
</style>
HTML;

        // ---------------------------------------------------------
        // 5. Pro | Essential Fee Slip (Duplicate Copy)
        // ---------------------------------------------------------
        $duplicateSlip = <<<'HTML'
<div style="font-family: Arial, sans-serif; width: 100%; color: #000; font-size: 12px;">
    <!-- DOUBLE RECEIPT: Splitting the page horizontally for Office/Student copies -->
    
    <!-- TOP COPY (Office Copy) -->
    <div style="padding: 20px; border: 1px dashed #999; margin-bottom: 30px; position: relative;">
        <div style="position: absolute; top: 10px; right: 10px; border: 1px solid #000; padding: 3px 8px; font-weight: bold; background: #eee;">OFFICE COPY</div>
        
        <table style="width: 100%; border-bottom: 2px solid #000; margin-bottom: 10px; padding-bottom: 10px;">
            <tr>
                <td style="width: 15%;"><img src="[school_logo_url]" style="height: 50px;"></td>
                <td style="text-align: center;">
                    <h2 style="margin: 0; font-size: 18px; text-transform: uppercase;">[school_name]</h2>
                    <p style="margin: 2px 0 0 0; font-size: 11px;">[school_address]</p>
                </td>
                <td style="width: 15%; text-align: right;">
                    <strong>No:</strong> [receipt_no]<br>
                    <strong>Date:</strong> [payment_date]
                </td>
            </tr>
        </table>
        
        <table style="width: 100%; margin-bottom: 15px;">
            <tr>
                <td style="width: 15%;"><strong>Student:</strong></td><td style="width: 35%; border-bottom: 1px dotted #ccc;">[student_name]</td>
                <td style="width: 15%; padding-left: 10px;"><strong>Adm No:</strong></td><td style="width: 35%; border-bottom: 1px dotted #ccc;">[admission_no]</td>
            </tr>
            <tr>
                <td><strong>Class/Sec:</strong></td><td style="border-bottom: 1px dotted #ccc;">[class_name] - [section_name]</td>
                <td style="padding-left: 10px;"><strong>Method:</strong></td><td style="border-bottom: 1px dotted #ccc;">[payment_mode] / [transaction_id]</td>
            </tr>
        </table>
        
        <div style="margin-bottom: 15px;">
            [fee_group_breakdown_table]
        </div>
        
        <table style="width: 100%; border-top: 2px solid #000; padding-top: 10px;">
            <tr>
                <td style="width: 70%;"><strong>Total Received:</strong> [currency_symbol][total_paid] <br><em>([currency_code] [total_in_words])</em></td>
                <td style="width: 30%; text-align: center;">
                    <br><br>_____________________<br>Authorized Signature
                </td>
            </tr>
        </table>
    </div>

    <!-- CUT HERE LINE -->
    <div style="text-align: center; border-bottom: 1px dashed #000; margin: 10px 0;">✂️----------------------------------------- Fold / Tear Here -----------------------------------------✂️</div>

    <!-- BOTTOM COPY (Student Copy) -->
    <div style="padding: 20px; border: 1px dashed #999; position: relative; margin-top: 30px;">
        <div style="position: absolute; top: 10px; right: 10px; border: 1px solid #000; padding: 3px 8px; font-weight: bold; background: #eee;">STUDENT COPY</div>
        
        <table style="width: 100%; border-bottom: 2px solid #000; margin-bottom: 10px; padding-bottom: 10px;">
            <tr>
                <td style="width: 15%;"><img src="[school_logo_url]" style="height: 50px;"></td>
                <td style="text-align: center;">
                    <h2 style="margin: 0; font-size: 18px; text-transform: uppercase;">[school_name]</h2>
                    <p style="margin: 2px 0 0 0; font-size: 11px;">[school_address]</p>
                </td>
                <td style="width: 15%; text-align: right;">
                    <strong>No:</strong> [receipt_no]<br>
                    <strong>Date:</strong> [payment_date]
                </td>
            </tr>
        </table>
        
        <table style="width: 100%; margin-bottom: 15px;">
            <tr>
                <td style="width: 15%;"><strong>Student:</strong></td><td style="width: 35%; border-bottom: 1px dotted #ccc;">[student_name]</td>
                <td style="width: 15%; padding-left: 10px;"><strong>Adm No:</strong></td><td style="width: 35%; border-bottom: 1px dotted #ccc;">[admission_no]</td>
            </tr>
            <tr>
                <td><strong>Class/Sec:</strong></td><td style="border-bottom: 1px dotted #ccc;">[class_name] - [section_name]</td>
                <td style="padding-left: 10px;"><strong>Method:</strong></td><td style="border-bottom: 1px dotted #ccc;">[payment_mode] / [transaction_id]</td>
            </tr>
        </table>
        
        <div style="margin-bottom: 15px;">
            [fee_group_breakdown_table]
        </div>
        
        <table style="width: 100%; border-top: 2px solid #000; padding-top: 10px;">
            <tr>
                <td style="width: 70%;"><strong>Total Received:</strong> [currency_symbol][total_paid] <br><em>([currency_code] [total_in_words])</em></td>
                <td style="width: 30%; text-align: center;">
                    <br><br>_____________________<br>Authorized Signature
                </td>
            </tr>
        </table>
    </div>
</div>
HTML;

        // ---------------------------------------------------------
        // 6. Pro | CBSE Compliant Fee Receipt
        // ---------------------------------------------------------
        $cbseReceipt = <<<'HTML'
<div style="font-family: Times New Roman, Times, serif; max-width: 800px; margin: 0 auto; color: #000; padding: 20px;">
    <!-- Minimalist, strict tabular format preferred by traditional boards -->
    <table style="width: 100%; text-align: center; margin-bottom: 20px;">
        <tr>
            <td style="width: 15%; text-align: left;"><img src="[school_logo_url]" style="height: 80px;"></td>
            <td style="width: 70%;">
                <h1 style="margin: 0; font-size: 24px; text-transform: uppercase; font-weight: bold;">[school_name]</h1>
                <h3 style="margin: 5px 0; font-size: 14px; font-weight: normal;">Affiliated to C.B.S.E., New Delhi</h3>
                <p style="margin: 0; font-size: 12px;">[school_address] | Ph: [school_phone]</p>
            </td>
            <td style="width: 15%; text-align: right;"><img src="[qr_code_url]" style="height: 70px;"></td>
        </tr>
    </table>

    <div style="text-align: center; font-weight: bold; font-size: 16px; text-decoration: underline; margin-bottom: 20px;">FEE RECEIPT</div>

    <table style="width: 100%; margin-bottom: 20px; font-size: 14px;">
        <tr>
            <td style="width: 15%;"><strong>Receipt No:</strong></td><td style="width: 35%; border-bottom: 1px solid #000;">[receipt_no]</td>
            <td style="width: 15%; padding-left: 20px;"><strong>Date:</strong></td><td style="width: 35%; border-bottom: 1px solid #000;">[payment_date]</td>
        </tr>
        <tr>
            <td style="padding-top: 10px;"><strong>Student Name:</strong></td><td style="padding-top: 10px; border-bottom: 1px solid #000; font-weight: bold;">[student_name]</td>
            <td style="padding-left: 20px; padding-top: 10px;"><strong>Adm. No:</strong></td><td style="padding-top: 10px; border-bottom: 1px solid #000;">[admission_no]</td>
        </tr>
        <tr>
            <td style="padding-top: 10px;"><strong>Father's Name:</strong></td><td style="padding-top: 10px; border-bottom: 1px solid #000;">[father_name]</td>
            <td style="padding-left: 20px; padding-top: 10px;"><strong>Class/Sec:</strong></td><td style="padding-top: 10px; border-bottom: 1px solid #000;">[class_name] - [section_name]</td>
        </tr>
    </table>

    <div style="border: 2px solid #000; padding: 15px; margin-bottom: 20px;">
        <div style="font-weight: bold; text-decoration: underline; margin-bottom: 10px;">FEE PARTICULARS</div>
        [fee_group_breakdown_table]
    </div>

    <table style="width: 100%; font-size: 14px; margin-bottom: 30px;">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <strong>Amount Received in Words:</strong><br>
                <div style="border-bottom: 1px solid #000; padding: 5px 0;">[currency_code] [total_in_words] Only</div>
                <div style="margin-top: 15px;">
                    <strong>Payment Mode:</strong> [payment_mode]<br>
                    <strong>Instrument/Txn No:</strong> [transaction_id]
                </div>
            </td>
            <td style="width: 40%; text-align: right; vertical-align: bottom;">
                <div style="font-size: 20px; font-weight: bold; margin-bottom: 30px;">Total: [currency_symbol][total_paid]</div>
                <div style="font-weight: bold;">Cashier / Accountant</div>
            </td>
        </tr>
    </table>
    
    <div style="font-size: 10px; font-style: italic; border-top: 1px dashed #000; padding-top: 5px;">
        Note: Cheques are subject to realization. This is a computer generated receipt.
    </div>
</div>
<style>
    .custom-table-wrapper table, .custom-table-wrapper th, .custom-table-wrapper td { border: 1px solid #000 !important; color: #000 !important; }
</style>
HTML;

        // ---------------------------------------------------------
        // 7. Pro | Clean Line Thermal Print (58mm POS)
        // ---------------------------------------------------------
        $thermal58mm = <<<'HTML'
<div style="font-family: 'Courier New', Courier, monospace; width: 220px; margin: 0 auto; color: #000; font-size: 10px; line-height: 1.3; padding: 5px;">
    <!-- 58mm Thermal Printer Width (approx 220px) - Narrower than 80mm -->
    
    <div style="text-align: center; margin-bottom: 5px;">
        <div style="font-weight: bold; font-size: 12px; text-transform: uppercase;">[school_name]</div>
        <div style="font-size: 9px;">[school_phone]</div>
    </div>
    
    <div style="border-bottom: 1px dashed #000; margin-bottom: 5px; padding-bottom: 5px; text-align: center;">
        FEE RECEIPT
    </div>
    
    <div style="border-bottom: 1px dashed #000; margin-bottom: 5px; padding-bottom: 5px;">
        Dt:[payment_date]<br>
        R#:[receipt_no]<br>
        St:[student_name]<br>
        Ad:[admission_no] / Cl:[class_name]-[section_name]<br>
        MO:[payment_mode]
    </div>
    
    <div style="margin-bottom: 10px;">
        [fee_group_breakdown_table]
    </div>
    
    <div style="border-top: 1px dotted #000; padding-top: 5px; font-weight: bold; font-size: 12px;">
        TOTAL PAID: [currency_symbol][total_paid]
    </div>

    <div style="text-align: center; font-size: 9px; margin-top: 10px;">
        *** Thank You ***<br>
        .
    </div>
</div>
<style>
    /* Aggressive compression for 58mm POS */
    table { width: 100% !important; margin: 0 !important; }
    table th, table td { font-size: 9px !important; padding: 1px !important; border: none !important; }
    h4 { font-size: 10px !important; margin: 2px 0 !important; text-decoration: underline; }
    table tfoot tr { border-top: 1px dashed #000 !important; }
</style>
HTML;

        $templates = [
            ['name' => 'Pro | Standard Corporate Fee Receipt (A4 Portrait)', 'content' => $corporateA4],
            ['name' => 'Pro | Minimalist Fee Receipt (A5 Landscape)', 'content' => $minimalistA5],
            ['name' => 'Pro | Cashier Thermal POS Receipt (80mm)', 'content' => $thermal80mm],
            ['name' => 'Pro | Modern School Invoice Receipt (A4 Portrait)', 'content' => $modernColorA4],
            ['name' => 'Pro | Essential Fee Slip (Double/Duplicate Copy)', 'content' => $duplicateSlip],
            ['name' => 'Pro | CBSE Compliant Fee Receipt Format', 'content' => $cbseReceipt],
            ['name' => 'Pro | Micro Terminal Express Receipt (58mm)', 'content' => $thermal58mm],
        ];

        // Safely insert or update without truncating. 
        // school_id 71 represents the default Yug International setup used in the demos.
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

        $this->command->info('7 Professional Fee Receipt Templates seeded successfully! ✅');
    }
}
