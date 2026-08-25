<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\AdmissionEnquiry;
use App\Models\AdmissionFormField;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use App\Notifications\OnlineAdmissionSubmissionNotification;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

use App\Models\SchoolClass;

class AdmissionController extends Controller
{
    use \App\Http\Controllers\Concerns\CapturesLeads;

    /**
     * Show the admission form for a specific school using its slug.
     */
    public function show($slug)
    {
        $school = School::where('slug', $slug)->where('status', 'active')->firstOrFail();

        // --- DOMAIN HARDENING ---
        // Only enforce on genuine custom-domain requests (is_school_domain).
        // On the central domain, current_school may be set by ApplySchoolSmtp
        // for any logged-in school user, and that must not block access to
        // another school's public admission form.
        $currentSchool = config('app.is_school_domain') ? config('app.current_school') : null;
        if ($currentSchool && $currentSchool->id !== $school->id) {
            abort(404);
        }

        // Builder schools serve the admission form natively as a website page.
        // Redirect the standalone /apply link there so QR codes / shared links
        // still work but land on the themed, on-brand form. Non-builder schools
        // keep the standalone form below.
        if (school_website_uses_builder($school)) {
            if ($currentSchool && $currentSchool->id === $school->id) {
                return redirect('/admission');
            }

            return redirect()->route('school.website.builder.admission.slug', $school->slug);
        }

        // Fetch custom fields configured by the school
        $customFields = AdmissionFormField::where('school_id', $school->id)
            ->orderBy('sort_order')
            ->get();

        // Fetch classes belonging to this school
        // orderedByLevel() is a LOCAL scope, so withoutGlobalScopes() (used here to
        // escape SchoolScope on a public page) does not disable it.
        $classes = SchoolClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderedByLevel()
            ->get();

        return view('public.admission_form', compact('school', 'customFields', 'classes'));
    }

    /**
     * Handle the form submission.
     */
    public function store(Request $request, $slug)
    {
        $school = School::where('slug', $slug)->where('status', 'active')->firstOrFail();

        // --- DOMAIN HARDENING ---
        // Only enforce on genuine custom-domain requests (is_school_domain).
        // On the central domain, current_school may be set by ApplySchoolSmtp
        // for any logged-in school user, and that must not block access to
        // another school's public admission form.
        $currentSchool = config('app.is_school_domain') ? config('app.current_school') : null;
        if ($currentSchool && $currentSchool->id !== $school->id) {
            abort(404);
        }

        // 1. Define Standard Rules
        $rules = [
            'student_name' => 'required|string|max:255',
            'student_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // <--- Add Validation
            'class_name'   => 'required|string|max:255',
            'parent_name'  => 'required|string|max:255',
            'phone'        => 'required|string|max:20',
            'email'        => 'nullable|email|max:255',
            'notes'        => 'nullable|string',
        ];

        // 2. Define Dynamic Rules from Custom Fields
        $customFields = AdmissionFormField::where('school_id', $school->id)->get();
        foreach ($customFields as $field) {
            $ruleSet = [];
            if ($field->is_required) {
                $ruleSet[] = 'required';
            } else {
                $ruleSet[] = 'nullable';
            }
            
            if ($field->field_type == 'file') {
                $ruleSet[] = 'file';
                $ruleSet[] = 'mimes:jpeg,png,jpg,pdf';
                $ruleSet[] = 'max:5120'; // 5MB max
            }
            
            $rules["custom_{$field->field_name}"] = implode('|', $ruleSet);
        }

        // 3. Define Payment Rules if enabled. When an online gateway is configured
        // the applicant can pay online after submitting, so the manual transaction
        // ID is only mandatory when there's no gateway to fall back on.
        $onlineGatewayAvailable = (new \App\Services\GatewayManager())->forSchool($school) !== null;
        if ($school->admission_fee_enabled && !$onlineGatewayAvailable) {
            $rules['payment_transaction_id'] = 'required|string';
        }

        // Validate Request
        $validated = $request->validate($rules);

        // 4. Collect Custom Data into an Array
        $customData = [];
        foreach ($customFields as $field) {
            $key = "custom_{$field->field_name}";
            if ($field->field_type == 'file') {
                if ($request->hasFile($key)) {
                    $customData[$field->field_name] = $request->file($key)->store('admission_documents', \App\Support\Media::diskFor('admission_documents'));
                }
            } else if ($request->has($key)) {
                $customData[$field->field_name] = $request->input($key);
            }
        }


        // Handle Photo Upload
        $photoPath = null;
        if ($request->hasFile('student_photo')) {
            // Store in public/admission_photos folder
            $photoPath = $request->file('student_photo')->store('admission_photos', 'public');
        }


        DB::beginTransaction();
        try {
            // Create the enquiry record
            $enquiry = new AdmissionEnquiry([
                'school_id'      => $school->id,
                'student_name'   => $validated['student_name'],
                'photo'          => $photoPath, // <--- Save Path
                'class_name'     => $validated['class_name'],
                'parent_name'    => $validated['parent_name'],
                'phone'          => $validated['phone'],
                'email'          => $validated['email'],
                'notes'          => $request->notes,
                'source'         => 'Online',
                'enquiry_date'   => now(),
                'status'         => 'Pending',

                // New Fields for Dynamic Data & Payment
                'custom_values'  => $customData,
                'admission_fee'  => $school->admission_fee_enabled ? $school->admission_fee_amount : 0,
                'payment_status' => $school->admission_fee_enabled ? 'Pending' : 'N/A', // Changed to Pending for manual verification
                'transaction_id' => $request->payment_transaction_id ?? null,
            ]);

            // Feed the structured Lead columns so online applications land on the
            // pipeline board with proper source/class/stage/session.
            $this->stampFunnelForPublicLead($enquiry, $school->id, $validated['class_name']);
            // Public tracking code for the applicant status page.
            $enquiry->application_no = $this->generateApplicationNo($school->id);
            $enquiry->save();

            DB::commit();

            // 5. Send Notification (WhatsApp/Email/SMS)
            try {
                $notifiable = Notification::route('mail', $enquiry->email)
                    ->route('sms', $enquiry->phone)
                    ->route('whatsapp', $enquiry->phone);

                $notifiable->notify(new OnlineAdmissionSubmissionNotification($enquiry));
            } catch (\Exception $e) {
                // Log error but don't fail the submission
                Log::error("Notification failed: " . $e->getMessage());
            }

            // 6. Redirect to the Success Page with the Enquiry ID
            return redirect()->route('public.admission.success', ['id' => $enquiry->id]);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Something went wrong: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the Success Page.
     */
    public function success($id)
    {
        $enquiry = AdmissionEnquiry::with('school')->findOrFail($id);
        $school = $enquiry->school;

        // Builder schools get the on-brand success page inside the site chrome.
        if ($school && school_website_uses_builder($school)) {
            $config = \App\Models\SchoolWebsite\Config::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('is_enabled', true)
                ->where('website_mode', 'builder')
                ->first();

            if ($config) {
                // Keep internal links on the right base: root on the school's own
                // domain, else the /sw2/{slug} preview.
                $onOwnDomain = config('app.is_school_domain')
                    && optional(config('app.current_school'))->id === $school->id;
                config(['app.current_school' => $school, 'app.is_school_domain' => true]);
                if (!$onOwnDomain) {
                    app()->instance('school-website.base', '/sw2/'.$school->slug);
                }

                $nav = \App\Models\SchoolWebsite\NavItem::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->whereNull('parent_id')
                    ->where('is_visible', true)
                    ->with(['children' => fn ($q) => $q->where('is_visible', true)])
                    ->orderBy('sort_order')
                    ->get();

                return view('school-website.v2.pages.admission-success', [
                    'enquiry'  => $enquiry,
                    'school'   => $school,
                    'config'   => $config,
                    'colors'   => $config->resolved_colors,
                    'nav'      => $nav,
                    'seoTitle' => 'Application Received — '.$school->name,
                ]);
            }
        }

        return view('public.admission_success', compact('enquiry'));
    }

    /**
     * Applicant self-service status page (no login) — enter application no + phone.
     */
    public function statusForm($slug)
    {
        $school = School::where('slug', $slug)->where('status', 'active')->firstOrFail();

        return view('public.admission_status', ['school' => $school, 'enquiry' => null, 'requirements' => collect()]);
    }

    public function statusLookup(Request $request, $slug)
    {
        $school = School::where('slug', $slug)->where('status', 'active')->firstOrFail();

        $data = $request->validate([
            'application_no' => 'required|string|max:50',
            'phone' => 'required|string|max:20',
        ]);

        $enquiry = AdmissionEnquiry::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('application_no', trim($data['application_no']))
            ->where('phone', trim($data['phone']))
            ->with(['pipelineStage', 'schoolClass', 'documents'])
            ->first();

        if (!$enquiry) {
            return back()->with('error', 'No application found for that number and phone. Please check and try again.')->withInput();
        }

        $requirements = \App\Models\Lead\LeadDocumentRequirement::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->where(function ($q) use ($enquiry) {
                $q->whereNull('school_class_id');
                if ($enquiry->school_class_id) {
                    $q->orWhere('school_class_id', $enquiry->school_class_id);
                }
            })
            ->orderBy('sort_order')->get();

        return view('public.admission_status', compact('school', 'enquiry', 'requirements'));
    }

    /**
     * Start an online payment for the admission fee. Supports the js-modal flow
     * (Razorpay-style, verified server-side) and redirect gateways. Falls back
     * gracefully to the manual path when no gateway / an unsupported flow.
     */
    public function pay(Request $request, $slug, $enquiryId)
    {
        $school = School::where('slug', $slug)->where('status', 'active')->firstOrFail();
        $enquiry = AdmissionEnquiry::withoutGlobalScopes()->where('school_id', $school->id)->findOrFail($enquiryId);

        if ((float) $enquiry->admission_fee <= 0 || $enquiry->payment_status === 'Verified') {
            return redirect()->route('public.admission.success', $enquiry->id);
        }

        $gatewayResult = (new \App\Services\GatewayManager())->forSchool($school);
        if (!$gatewayResult) {
            return redirect()->route('public.admission.success', $enquiry->id)
                ->with('error', 'Online payment is not available right now. Please follow the manual payment instructions or contact the school.');
        }

        $gateway = $gatewayResult['gateway'];
        $credentials = $gatewayResult['credentials'];
        $gatewayName = $gatewayResult['name'];
        $flow = \App\Services\GatewayRegistry::schemaFor($gatewayName)['flow'] ?? 'js_modal';

        $amount = round((float) $enquiry->admission_fee, 2);
        $currency = $school->currency_code ?? 'INR';
        $receipt = 'ADM_' . $enquiry->id . '_' . time();
        $notes = ['type' => 'admission_fee', 'admission_enquiry_id' => $enquiry->id, 'school_id' => $school->id];

        try {
            $order = $gateway->createOrder($amount, $currency, $receipt, $notes);
        } catch (\Throwable $e) {
            Log::error('Admission online order failed: ' . $e->getMessage());
            return redirect()->route('public.admission.success', $enquiry->id)
                ->with('error', 'We could not start the online payment. Please try again or use the manual instructions.');
        }

        // Track the pending order on the enquiry (order_id → later replaced by the
        // verified payment_id).
        $enquiry->transaction_id = $order['order_id'] ?? null;
        $enquiry->payment_status = 'Pending';
        $enquiry->save();

        if ($flow === 'js_modal') {
            return view('public.admission_checkout', [
                'school'       => $school,
                'enquiry'      => $enquiry,
                'gatewayName'  => $gatewayName,
                'keyId'        => $credentials['key_id'] ?? null,
                'orderId'      => $order['order_id'] ?? null,
                'amount'       => $amount,
                'amountInPaise' => (int) round($amount * 100),
                'currency'     => $currency,
            ]);
        }

        if ($flow === 'redirect' && !empty($order['checkout_url'])) {
            // The applicant can pay at the gateway; the school confirms the payment
            // (redirect-return verification is handled per-gateway elsewhere).
            return redirect()->away($order['checkout_url']);
        }

        return redirect()->route('public.admission.success', $enquiry->id)
            ->with('error', 'This payment method must be completed manually. Please follow the school\'s instructions.');
    }

    /**
     * Verify a completed online payment server-side and mark the enquiry paid.
     * Never trusts the client — the gateway must confirm the payment.
     */
    public function verifyOnlinePayment(Request $request, $slug, $enquiryId)
    {
        $school = School::where('slug', $slug)->where('status', 'active')->firstOrFail();
        $enquiry = AdmissionEnquiry::withoutGlobalScopes()->where('school_id', $school->id)->findOrFail($enquiryId);

        $data = $request->validate([
            'order_id' => 'required|string',
            'payment_id' => 'required|string',
            'provider' => 'required|string',
            'razorpay_signature' => 'nullable|string',
        ]);

        if ($enquiry->payment_status === 'Verified') {
            return redirect()->route('public.admission.success', $enquiry->id);
        }

        try {
            $gatewayResult = (new \App\Services\GatewayManager())->forSchool($school);
            $gateway = $gatewayResult['gateway'];
            $verificationData = $gateway->verificationPayload($request);
            $verified = $gateway->verifyPayment($verificationData);
        } catch (\Throwable $e) {
            Log::error('Admission payment verification failed: ' . $e->getMessage());
            $verified = false;
        }

        if (!$verified) {
            return redirect()->route('public.admission.status', $school->slug)
                ->with('error', 'Payment verification is pending. If the amount was deducted, the school will confirm it shortly.');
        }

        $enquiry->payment_status = 'Verified';
        $enquiry->transaction_id = $data['payment_id'];
        $enquiry->save();

        \App\Models\Lead\LeadActivity::create([
            'school_id' => $enquiry->school_id,
            'admission_enquiry_id' => $enquiry->id,
            'user_id' => null,
            'type' => \App\Models\Lead\LeadActivity::TYPE_SYSTEM,
            'subject' => 'Admission fee paid online (' . $data['provider'] . ')',
            'outcome' => 'Paid',
            'completed_at' => now(),
            'meta' => ['payment_id' => $data['payment_id'], 'order_id' => $data['order_id']],
        ]);

        return redirect()->route('public.admission.success', $enquiry->id)->with('success', 'Payment successful! Your admission fee is confirmed.');
    }

    /**
     * Generate and Download PDF.
     */
    public function downloadPdf($id)
    {
        // Temporarily increase memory limit to prevent OOM errors from DomPDF
        ini_set('memory_limit', '512M');
        ini_set('max_execution_time', '120');

        $enquiry = AdmissionEnquiry::with('school')->findOrFail($id);
        $school = $enquiry->school;

        // Load the PDF view
        $pdf = Pdf::loadView('public.admission_pdf', compact('enquiry', 'school'));

        // Return download response
        return $pdf->download('Admission_Form_' . $enquiry->id . '.pdf');
    }
}
