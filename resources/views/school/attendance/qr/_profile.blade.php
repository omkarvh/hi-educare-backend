@php
    $isStudent = $type === 'student';
    $photo = $profile['photo'] ?: asset('vendor/qr-attendance/attendance_card.png');
    $awaitingOut = $today['exists'] && $today['in'] && !$today['out'];
@endphp

<div class="qr-profile text-center">
    <span class="tpl-chip {{ $isStudent ? 'is-indigo' : 'is-violet' }} mb-3">
        {{ $isStudent ? __('Student') : __('Staff') }}
    </span>

    <img src="{{ $photo }}" alt="{{ $profile['name'] }}" class="qr-avatar">

    <h4 class="qr-name mb-0">{{ $profile['name'] }}</h4>
    <div class="qr-code-line">{{ $profile['code'] }}</div>
    <div class="qr-meta mb-3">{{ $profile['line2'] }}</div>

    @if ($today['complete'])
        <div class="qr-state is-done">
            <i class="fas fa-check-circle"></i>
            <div>
                <strong>{{ __('Attendance already complete for today.') }}</strong>
                <div class="qr-times">
                    <span><i class="fas fa-sign-in-alt"></i> {{ __('In') }}: {{ $today['in'] }}</span>
                    <span><i class="fas fa-sign-out-alt"></i> {{ __('Out') }}: {{ $today['out'] }}</span>
                </div>
            </div>
        </div>
    @elseif ($awaitingOut)
        <div class="qr-state is-pending">
            <i class="fas fa-sign-in-alt"></i>
            <div>
                <strong>{{ __('In time') }}: {{ $today['in'] }}</strong>
                <div class="qr-times"><span>{{ __('Scanning again will mark the OUT time.') }}</span></div>
            </div>
        </div>
        <div class="qr-actions">
            <button type="button" class="btn tpl-btn-primary qr-submit" data-type="{{ $type }}" data-id="{{ $id }}">
                <i class="fas fa-sign-out-alt mr-1"></i> {{ __('Mark OUT') }}
            </button>
            <button type="button" class="btn tpl-btn-ghost qr-cancel">
                <i class="fas fa-times mr-1"></i> {{ __('Cancel') }}
            </button>
        </div>
    @else
        @unless ($setting->auto_attendance)
            <div class="qr-status-picker">
                <label class="qr-status-label">{{ __('Mark attendance as') }}</label>
                <div class="qr-status-opts">
                    @foreach (['Present', 'Late', 'Half Day', 'Absent'] as $st)
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" class="custom-control-input" id="qrst_{{ $loop->index }}"
                                   name="qr_status" value="{{ $st }}" {{ $st === 'Present' ? 'checked' : '' }}>
                            <label class="custom-control-label" for="qrst_{{ $loop->index }}">{{ __($st) }}</label>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="qr-actions">
                <button type="button" class="btn tpl-btn-primary qr-submit" data-type="{{ $type }}" data-id="{{ $id }}">
                    <i class="fas fa-check mr-1"></i> {{ __('Submit Attendance') }}
                </button>
                <button type="button" class="btn tpl-btn-ghost qr-cancel">
                    <i class="fas fa-times mr-1"></i> {{ __('Cancel') }}
                </button>
            </div>

            {{-- The camera stays paused while this panel is up, so the operator can
                 pick a status without a stray re-scan wiping their selection. --}}
            <p class="qr-paused-note mt-3 mb-0">
                <i class="fas fa-pause-circle"></i> {{ __('Scanning is paused until you submit or cancel.') }}
            </p>
        @else
            <div class="qr-submitting"><i class="fas fa-spinner fa-pulse"></i> {{ __('Submitting...') }}</div>
            <input type="hidden" class="qr-auto-submit" data-type="{{ $type }}" data-id="{{ $id }}">
        @endunless
    @endif
</div>

{{-- Styling for this partial lives in school/attendance/qr/index.blade.php (@section('css')),
     the only page it is injected into — keeping it there avoids re-parsing a <style> block
     on every scan. --}}
