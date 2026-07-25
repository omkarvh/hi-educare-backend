<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscriptionStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        $school = $user->school;

        if (!$school) {
            return $next($request);
        }

        $today = \Carbon\Carbon::today();
        $gracePeriod = (int)(\App\Models\Setting::where('key', 'sub_grace_period_days')->value('value') ?? 3);
        $isWithinGrace = $school->subscription_ends_at && $school->subscription_ends_at->copy()->addDays($gracePeriod)->isFuture();

        // 1. Fully Valid: Active status AND not yet reached expiry date
        if ($school->status === 'active' && ($school->subscription_ends_at && $school->subscription_ends_at->isFuture())) {

            // ONLY show warnings to School Admins
            if ($user->user_type === 'school_admin') {
                $reminderDays = array_map('trim', explode(',', \App\Models\Setting::where('key', 'sub_reminder_days')->value('value') ?? '7, 3, 1'));
                $maxReminder = !empty($reminderDays) ? (int)max($reminderDays) : 7;

                $daysLeft = $today->diffInDays($school->subscription_ends_at, false); // false to allow negative if technically past but marked active

                if ($daysLeft >= 0 && $daysLeft <= $maxReminder) {
                    \Illuminate\Support\Facades\View::share('subscription_warning', [
                        'type' => 'upcoming_expiry',
                        'message' => "Your subscription will expire in " . (int)$daysLeft . " days. Please renew to avoid any interruption.",
                        'link' => route('school.subscription.index'),
                        'theme' => 'warning'
                    ]);
                }
            }

            return $next($request);
        }

        // 2. Grace Period: Expired but within allowed days
        // We allow access but share a warning variable with all views (limit to Admin).
        if ($school->status === 'expired' && $isWithinGrace) {
            if ($user->user_type === 'school_admin') {
                \Illuminate\Support\Facades\View::share('subscription_warning', [
                    'type' => 'grace_period',
                    'message' => 'Your subscription has expired! You are currently in a grace period. Please renew immediately to avoid lockout.',
                    'link' => route('school.subscription.index'),
                    'theme' => 'danger'
                ]);
            }
            return $next($request);
        }

        // --- LOCKOUT LOGIC ---

        // Allow access ONLY to the subscription management pages, onboarding, and the logout route.
        if ($request->routeIs('school.subscription.*') || $request->routeIs('school.onboarding.*') || $request->routeIs('logout')) {
            return $next($request);
        }

        // For all other routes, redirect they to the subscription page with a warning.
        $errorMessage = match ($school->status) {
            'suspended' => 'Your account has been suspended due to an expired subscription and grace period. Please renew to restore access.',
            'inactive' => 'Your account is currently inactive. Please complete your initial payment.',
            default => 'Your trial or subscription has expired. Please choose a plan to continue.'
        };

        return redirect()->route('school.subscription.index')->with('error', $errorMessage);
    }
}
