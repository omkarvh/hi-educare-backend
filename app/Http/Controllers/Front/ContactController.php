<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\ContactFormMail;
use Illuminate\Support\Facades\Session;

class ContactController extends Controller
{
    public function submit(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
            'captcha' => 'required|integer',
        ]);

        if ($request->captcha != session('contact_captcha_answer')) {
            return response()->json(['status' => 'error', 'message' => 'Incorrect math answer. Please try again.'], 422);
        }

        // Send Email
        try {
            // Get admin email from settings or default
            $adminEmail = \App\Models\Setting::where('key', 'school_email')->value('value') ?? env('MAIL_FROM_ADDRESS');
            
            Mail::to($adminEmail)->send(new ContactFormMail($request->all()));

            return response()->json(['status' => 'success', 'message' => 'Your message has been sent successfully!']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Failed to send email. Please try again later. ' . $e->getMessage()], 500);
        }
    }

    public function refreshCaptcha()
    {
        $num1 = rand(1, 10);
        $num2 = rand(1, 10);
        $answer = $num1 + $num2;
        
        Session::put('contact_captcha_answer', $answer);

        return response()->json([
            'question' => "$num1 + $num2 = ?",
            'status' => 'success'
        ]);
    }
}
