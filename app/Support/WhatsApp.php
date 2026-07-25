<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\School;

/**
 * Manual ("click-to-chat") WhatsApp links — the no-gateway channel.
 *
 * Builds https://wa.me/<e164>?text=<message> URLs. The staff member is already
 * signed in to WhatsApp Web / Desktop / their phone, so clicking opens a real
 * chat with the message pre-typed; they press send themselves. No Meta API, no
 * template approval, no per-message cost.
 *
 * Always wa.me — never whatsapp:// (dead on desktop browsers) and never
 * web.whatsapp.com/send (deprecated, breaks on mobile).
 *
 * Note: click-to-chat cannot attach files. To "send a receipt", put a link to
 * the PDF in the message body.
 */
class WhatsApp
{
    /** Fallback dial code when the school has no country set. */
    private const DEFAULT_DIAL_CODE = '91';

    /**
     * Build a click-to-chat URL, or null when the number is unusable.
     *
     * Returning null (rather than a broken link) is what lets the Blade
     * component render a disabled button instead of sending staff to an error.
     */
    public static function link(?string $phone, ?string $message = null, ?School $school = null): ?string
    {
        if (!self::enabled($school)) {
            return null;
        }

        $number = self::normalize($phone, $school);

        if ($number === null) {
            return null;
        }

        $url = 'https://wa.me/' . $number;

        if (filled($message)) {
            $url .= '?text=' . rawurlencode($message);
        }

        return $url;
    }

    /**
     * Normalize a stored phone number to bare E.164 digits (no +, no spaces).
     *
     * Handles the shapes actually found in the DB: "98765 43210",
     * "+91-98765-43210", "098765 43210", "919876543210".
     */
    public static function normalize(?string $phone, ?School $school = null): ?string
    {
        if (blank($phone)) {
            return null;
        }

        $hadPlus = str_starts_with(trim($phone), '+');
        $digits  = preg_replace('/\D/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        // A leading 0 is domestic trunk notation and is never part of E.164.
        $digits = ltrim($digits, '0');

        if ($digits === '') {
            return null;
        }

        // "+..." was already written internationally; trust it as-is.
        if (!$hadPlus) {
            $dial = self::dialCode($school);

            // Only prepend when the number isn't already international. A local
            // number is at most 10 digits in every market we support, so
            // anything longer already carries its country code.
            if (strlen($digits) <= 10) {
                $digits = $dial . $digits;
            }
        }

        // Shortest valid E.164 is 8 digits, longest is 15.
        if (strlen($digits) < 8 || strlen($digits) > 15) {
            return null;
        }

        return $digits;
    }

    /**
     * The school's dial code as bare digits (e.g. "91").
     */
    public static function dialCode(?School $school = null): string
    {
        $school ??= self::currentSchool();
        $code = $school?->country_code;

        if (blank($code)) {
            return self::DEFAULT_DIAL_CODE;
        }

        // country_code may hold an ISO alpha-2 ("IN") or an already-dialable
        // value ("+91" / "91"), depending on where the school was created.
        if (preg_match('/^\+?\d+$/', (string) $code)) {
            return ltrim((string) $code, '+');
        }

        $dial = config('countries.' . strtoupper((string) $code) . '.dial_code');

        return $dial ? ltrim((string) $dial, '+') : self::DEFAULT_DIAL_CODE;
    }

    /**
     * True when the number can actually be messaged — used to decide whether a
     * WhatsApp button renders enabled.
     */
    public static function usable(?string $phone, ?School $school = null): bool
    {
        return self::enabled($school) && self::normalize($phone, $school) !== null;
    }

    /**
     * Whether the school has manual WhatsApp buttons switched on.
     *
     * Off by school choice (Notification Settings) turns every wa.me button
     * in the app back into "no number on file" — same disabled state, no
     * per-screen toggle needed. Defaults to true: schools shouldn't have to
     * opt in to something that costs them nothing and needs no setup.
     */
    public static function enabled(?School $school = null): bool
    {
        $school ??= self::currentSchool();

        return $school === null || $school->manual_whatsapp_enabled !== false;
    }

    /**
     * Render the shared <x-wa-button> markup as an HTML string.
     *
     * For call sites that build raw HTML (e.g. a Yajra DataTables addColumn
     * closure) rather than a Blade view, so every WhatsApp button — DataTable
     * or not — still comes from the one component.
     */
    public static function button(
        ?string $phone,
        ?string $message = null,
        string $label = 'Send',
        string $size = 'xs',
        ?School $school = null,
        ?string $class = null
    ): string {
        return view('components.wa-button', [
            'phone'   => $phone,
            'message' => $message,
            'label'   => $label,
            'size'    => $size,
            'school'  => $school,
            'class'   => $class,
        ])->render();
    }

    /**
     * Render a message body, substituting {{variable}} placeholders.
     *
     * Same syntax as App\Services\Notifications\TemplateRenderer, so a manual
     * message body and an automated one stay interchangeable.
     *
     * @param  array<string, mixed>  $data
     */
    public static function render(string $body, array $data = []): string
    {
        return preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
            fn (array $m) => (string) ($data[$m[1]] ?? ''),
            $body
        ) ?? $body;
    }

    private static function currentSchool(): ?School
    {
        $school = config('app.current_school');

        return $school instanceof School ? $school : null;
    }
}
