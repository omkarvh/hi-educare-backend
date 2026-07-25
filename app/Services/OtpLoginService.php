<?php

namespace App\Services;

use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OtpLoginService
{
    private const OTP_EXPIRY_MINUTES = 5;
    private const MAX_OTP_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;
    private const RATE_LIMIT_MAX = 5;
    private const RATE_LIMIT_WINDOW = 900; // 15 minutes in seconds
    private const RESEND_COOLDOWN = 60;    // seconds

    /**
     * Resolve a phone number or email to one or more User accounts.
     *
     * @param string $identifier Phone number or email
     * @param string $appContext 'parent' or 'staff'
     * @return Collection<int, array{user: User, school_name: string, user_type: string, phone: string|null}>
     */
    public function resolveUsers(string $identifier, string $appContext = 'parent'): Collection
    {
        $identifier = trim($identifier);
        $results = collect();

        // 1. Try email match first (fastest, no ambiguity)
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $users = User::where('email', $identifier)->with('school')->get();
            foreach ($users as $user) {
                $results->push([
                    'user'        => $user,
                    'school_name' => $user->school->name ?? 'Unknown',
                    'user_type'   => $user->user_type,
                    'phone'       => $this->resolvePhoneForUser($user),
                ]);
            }
            return $results->unique(fn(array $item) => $item['user']->id);
        }

        // 2. Normalize phone number for search
        $normalizedPhone = $this->normalizePhone($identifier);
        $phoneVariants = $this->getPhoneVariants($normalizedPhone);

        // 3. Staff phone lookup (for staff app context or universal)
        if ($appContext === 'staff' || $appContext === 'all') {
            $staffRecords = Staff::whereIn('phone', $phoneVariants)
                ->with('user.school')
                ->get();

            foreach ($staffRecords as $staff) {
                if ($staff->user) {
                    $results->push([
                        'user'        => $staff->user,
                        'school_name' => $staff->user->school->name ?? 'Unknown',
                        'user_type'   => $staff->user->user_type,
                        'phone'       => $staff->phone,
                    ]);
                }
            }
        }

        // 4. Parent/Student phone lookup (for parent app context or universal)
        if ($appContext === 'parent' || $appContext === 'all') {
            $students = Student::where('status', 'active')
                ->where(function ($q) use ($phoneVariants) {
                    $q->whereIn('father_phone', $phoneVariants)
                      ->orWhereIn('mother_phone', $phoneVariants)
                      ->orWhereIn('guardian_phone', $phoneVariants)
                      ->orWhereIn('student_phone', $phoneVariants);
                })
                ->get();

            // Group by guardian_email to find unique parent accounts
            $groupedByGuardian = $students->groupBy(function (Student $student) {
                return $student->guardian_email ?? $student->parent_email ?? ('student_' . $student->user_id);
            });

            foreach ($groupedByGuardian as $guardianEmail => $studentGroup) {
                /** @var Student $firstStudent */
                $firstStudent = $studentGroup->first();

                // Determine which phone matched
                $matchedPhone = $this->findMatchedPhone($firstStudent, $phoneVariants);

                // Check if this is a student's own phone
                $isStudentPhone = in_array(
                    $this->normalizePhone($firstStudent->student_phone ?? ''),
                    $phoneVariants
                );

                if ($isStudentPhone && $firstStudent->user_id) {
                    // Student logging in with their own phone
                    $studentUser = User::with('school')->find($firstStudent->user_id);
                    if ($studentUser) {
                        $results->push([
                            'user'        => $studentUser,
                            'school_name' => $studentUser->school->name ?? 'Unknown',
                            'user_type'   => 'student',
                            'phone'       => $matchedPhone,
                        ]);
                    }
                }

                // Parent account resolution
                if (!Str::startsWith($guardianEmail, 'student_') && $guardianEmail) {
                    $parentUser = User::where('email', $guardianEmail)
                        ->where('school_id', $firstStudent->school_id)
                        ->with('school')
                        ->first();

                    if ($parentUser) {
                        $results->push([
                            'user'        => $parentUser,
                            'school_name' => $parentUser->school->name ?? 'Unknown',
                            'user_type'   => 'parent',
                            'phone'       => $matchedPhone,
                        ]);
                    } else {
                        // Auto-create parent user
                        $parentUser = $this->autoCreateParentUser($firstStudent);
                        if ($parentUser) {
                            $results->push([
                                'user'        => $parentUser,
                                'school_name' => $parentUser->school->name ?? 'Unknown',
                                'user_type'   => 'parent',
                                'phone'       => $matchedPhone,
                            ]);
                        }
                    }
                }
            }
        }

        return $results->unique(fn(array $item) => $item['user']->id);
    }

    /**
     * Generate and send OTP to a user.
     *
     * @return array{otp_sent: bool, channels: string[], masked_contact: string|null, expires_in: int, error?: string}
     */
    public function sendOtp(User $user, ?string $phone = null): array
    {
        // Rate limit check
        $cacheKey = 'otp_rate:' . $user->id;
        $attempts = (int) Cache::get($cacheKey, 0);

        if ($attempts >= self::RATE_LIMIT_MAX) {
            return [
                'otp_sent'  => false,
                'channels'  => [],
                'error'     => 'Too many OTP requests. Please try again later.',
                'retry_after' => Cache::get($cacheKey . ':ttl', self::RATE_LIMIT_WINDOW),
            ];
        }

        // Generate 6-digit OTP
        $otp = (string) random_int(100000, 999999);

        // Store hashed OTP
        $user->forceFill([
            'otp'              => Hash::make($otp),
            'otp_expires_at'   => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
            'otp_attempts'     => 0,
            'otp_locked_until' => null,
        ])->save();

        // Increment rate limit counter
        Cache::put($cacheKey, $attempts + 1, self::RATE_LIMIT_WINDOW);

        // Determine channels
        $channels = $this->determineChannels($user);

        // Send notification
        try {
            $user->notify(new LoginOtpNotification($otp, $user->school, $phone));
        } catch (\Exception $e) {
            Log::error('OTP Login Send Failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'phone'   => $phone,
            ]);
        }

        // Mask the phone/email for display
        $maskedContact = $phone
            ? str_repeat('•', max(0, strlen($phone) - 4)) . substr($phone, -4)
            : $this->maskEmail($user->email);

        return [
            'otp_sent'       => true,
            'channels'       => $channels,
            'masked_contact' => $maskedContact,
            'expires_in'     => self::OTP_EXPIRY_MINUTES * 60,
        ];
    }

    /**
     * Verify an OTP for a user.
     *
     * @return array{success: bool, token?: string, user?: User, firebase_config?: mixed, error?: string}
     */
    public function verifyOtp(User $user, string $otp): array
    {
        // Check lockout
        if ($user->otp_locked_until && now()->isBefore($user->otp_locked_until)) {
            $secondsLeft = (int) now()->diffInSeconds($user->otp_locked_until);
            return [
                'success'     => false,
                'error'       => "Account temporarily locked. Try again in {$secondsLeft} seconds.",
                'locked_until' => $user->otp_locked_until->toIso8601String(),
            ];
        }

        // Check OTP exists
        if (!$user->otp || !$user->otp_expires_at) {
            return [
                'success' => false,
                'error'   => 'No OTP has been requested. Please request a new one.',
            ];
        }

        // Check expiry
        if (now()->isAfter($user->otp_expires_at)) {
            $user->forceFill(['otp' => null, 'otp_expires_at' => null])->save();
            return [
                'success' => false,
                'error'   => 'OTP has expired. Please request a new one.',
            ];
        }

        // Check dynamic OTP
        $isValidOtp = Hash::check($otp, $user->otp);

        if (!$isValidOtp) {
            // Increment attempt counter
            $attempts = ($user->otp_attempts ?? 0) + 1;
            $updates = ['otp_attempts' => $attempts];

            if ($attempts >= self::MAX_OTP_ATTEMPTS) {
                $updates['otp_locked_until'] = now()->addMinutes(self::LOCKOUT_MINUTES);
                $updates['otp'] = null;
                $updates['otp_expires_at'] = null;
            }

            $user->forceFill($updates)->save();

            $remaining = self::MAX_OTP_ATTEMPTS - $attempts;
            $message = $remaining > 0
                ? "Invalid OTP. {$remaining} attempts remaining."
                : 'Too many failed attempts. Account locked for ' . self::LOCKOUT_MINUTES . ' minutes.';

            return [
                'success' => false,
                'error'   => $message,
            ];
        }

        // --- OTP Valid ---

        // Clear OTP data
        $user->forceFill([
            'otp'              => null,
            'otp_expires_at'   => null,
            'otp_attempts'     => 0,
            'otp_locked_until' => null,
        ])->save();

        // Authorization guard (same as existing AuthController)
        if ($user->user_type === 'student') {
            $student = Student::where('user_id', $user->id)->first();
            if (!$student || $student->status !== 'active') {
                return [
                    'success' => false,
                    'error'   => 'Account disabled. Contact administration.',
                ];
            }
        } elseif ($user->user_type === 'parent') {
            $hasActiveChild = Student::where('status', 'active')
                ->where(function ($query) use ($user) {
                    $query->where('guardian_email', $user->email)
                          ->orWhere('parent_email', $user->email);
                })->exists();

            if (!$hasActiveChild) {
                return [
                    'success' => false,
                    'error'   => 'No active students found. Account suspended.',
                ];
            }
        }

        // Issue token (revoke old ones)
        $user->tokens()->delete();
        $token = $user->createToken('mobile_app')->plainTextToken;
        $user->load('school', 'staff');

        // Firebase config
        $firebaseConfig = null;
        if ($user->school?->fcm_enabled) {
            $fcmService = app(\App\Services\FcmService::class);
            if ($fcmService->isConfigured()) {
                $firebaseConfig = json_decode(
                    \App\Models\Setting::where('key', 'fcm_app_config')->value('value'),
                    true
                );
            }
        }

        return [
            'success'         => true,
            'token'           => $token,
            'user'            => $user,
            'firebase_config' => $firebaseConfig,
        ];
    }

    /**
     * Check resend cooldown.
     */
    public function canResend(User $user): bool
    {
        $cacheKey = 'otp_resend:' . $user->id;
        return !Cache::has($cacheKey);
    }

    /**
     * Set resend cooldown.
     */
    public function setResendCooldown(User $user): void
    {
        Cache::put('otp_resend:' . $user->id, true, self::RESEND_COOLDOWN);
    }

    /**
     * Get remaining resend cooldown seconds.
     */
    public function getResendCooldown(User $user): int
    {
        $cacheKey = 'otp_resend:' . $user->id;
        if (!Cache::has($cacheKey)) {
            return 0;
        }
        // Approximate: we set 60s TTL, so remaining is roughly 60 - elapsed
        return self::RESEND_COOLDOWN;
    }

    /**
     * Auto-create a parent User account from a student record.
     */
    private function autoCreateParentUser(Student $student): ?User
    {
        $guardianEmail = $student->guardian_email ?? $student->parent_email;

        if (!$guardianEmail) {
            Log::warning('OTP Login: Cannot auto-create parent — no guardian_email', [
                'student_id' => $student->id,
            ]);
            return null;
        }

        // Double-check no user exists (race condition guard)
        $existing = User::where('email', $guardianEmail)
            ->where('school_id', $student->school_id)
            ->first();

        if ($existing) {
            return $existing;
        }

        try {
            $user = User::create([
                'name'      => $student->father_name ?? $student->guardian_name ?? 'Parent',
                'email'     => $guardianEmail,
                'password'  => Hash::make(Str::random(32)),
                'user_type' => 'parent',
                'school_id' => $student->school_id,
            ]);

            Log::info('OTP Login: Auto-created parent account', [
                'user_id'    => $user->id,
                'student_id' => $student->id,
                'email'      => $guardianEmail,
            ]);

            return $user->load('school');
        } catch (\Exception $e) {
            Log::error('OTP Login: Failed to auto-create parent', [
                'error'      => $e->getMessage(),
                'student_id' => $student->id,
            ]);
            return null;
        }
    }

    /**
     * Normalize a phone number for comparison.
     */
    private function normalizePhone(string $phone): string
    {
        // Remove all non-numeric characters
        $normalized = preg_replace('/[^0-9]/', '', $phone);

        // Remove leading zero
        if (str_starts_with($normalized, '0')) {
            $normalized = substr($normalized, 1);
        }

        return $normalized;
    }

    /**
     * Generate phone variants for fuzzy matching.
     * E.g., "9876543210" → ["9876543210", "09876543210", "919876543210", "+919876543210"]
     */
    private function getPhoneVariants(string $normalized): array
    {
        $variants = [
            $normalized,
            '0' . $normalized,
        ];

        // Add common country code prefixes (India: 91)
        if (strlen($normalized) === 10) {
            $variants[] = '91' . $normalized;
            $variants[] = '+91' . $normalized;
        }

        // If it already has country code, add without
        if (strlen($normalized) > 10) {
            $variants[] = substr($normalized, -10);
        }

        return array_unique($variants);
    }

    /**
     * Find which phone column matched for a student.
     */
    private function findMatchedPhone(Student $student, array $phoneVariants): ?string
    {
        $fields = ['father_phone', 'mother_phone', 'guardian_phone', 'student_phone'];

        foreach ($fields as $field) {
            $value = $student->{$field};
            if ($value && in_array($this->normalizePhone($value), array_map([$this, 'normalizePhone'], $phoneVariants))) {
                return $value;
            }
        }

        return $phoneVariants[0] ?? null;
    }

    /**
     * Determine which notification channels are available for a user.
     */
    private function determineChannels(User $user): array
    {
        $channels = [];

        // Check email deliverability
        if ($user->isDeliverable($user->email)) {
            $channels[] = 'email';
        }

        // Check WhatsApp availability
        $school = $user->school;
        $hasSchoolWhatsApp = $school && $school->whatsapp_enabled;
        $hasPlatformWhatsApp = !empty(\App\Models\Setting::where('key', 'platform_whatsapp_api_key')->value('value'));

        if ($hasSchoolWhatsApp || $hasPlatformWhatsApp) {
            $channels[] = 'whatsapp';
        }

        return $channels;
    }

    /**
     * Mask an email for display (e.g., "d***@email.com").
     */
    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return '****';
        }

        $local = $parts[0];
        $domain = $parts[1];

        $maskedLocal = substr($local, 0, 1) . str_repeat('•', max(0, strlen($local) - 1));

        return $maskedLocal . '@' . $domain;
    }

    /**
     * Resolve phone number for a user (for OTP sending).
     */
    private function resolvePhoneForUser(User $user): ?string
    {
        if ($user->staff && !empty($user->staff->phone)) {
            return $user->staff->phone;
        }

        if ($user->user_type === 'parent') {
            $child = Student::where('guardian_email', $user->email)
                ->where('school_id', $user->school_id)
                ->where('status', 'active')
                ->first();

            if ($child) {
                return $child->guardian_phone ?? $child->father_phone ?? $child->mother_phone;
            }
        }

        if ($user->student) {
            return $user->student->student_phone ?? $user->student->father_phone;
        }

        return null;
    }
}
