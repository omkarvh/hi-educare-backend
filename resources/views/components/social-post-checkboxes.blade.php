{{--
    Social Media Post Checkboxes Component
    
    Usage:
      @include('components.social-post-checkboxes')                   — text-only (FB only, IG disabled)
      @include('components.social-post-checkboxes', ['hasImage' => true])  — with image (FB + IG)
    
    Renders Facebook/Instagram checkboxes only if the school has connected social media.
    Instagram is disabled for text-only content since the IG API requires an image.
--}}
@php
    $socialService = app(\App\Services\SocialMediaService::class);
    $currentSchool = auth()->user()?->school;
    $socialConnected = $currentSchool && $socialService->isConnected($currentSchool);
    $socialConfig = $currentSchool?->social_media_config;
    $hasImage = $hasImage ?? false;
    $igAvailable = $hasImage && !empty($socialConfig['ig_user_id']);
@endphp

@if($socialConnected)
<div class="card card-outline card-primary mt-3 mb-0">
    <div class="card-body py-2 px-3">
        <div class="d-flex align-items-center flex-wrap">
            <span class="mr-3 font-weight-bold text-sm">
                <i class="fas fa-share-alt mr-1"></i> Share to Social Media:
            </span>
            
            {{-- Facebook Checkbox — always available when connected --}}
            <div class="custom-control custom-checkbox mr-4">
                <input type="checkbox" class="custom-control-input" id="post_to_facebook" name="post_to_facebook" value="1" checked>
                <label class="custom-control-label" for="post_to_facebook">
                    <i class="fab fa-facebook text-primary mr-1"></i>
                    {{ $socialConfig['page_name'] ?? 'Facebook' }}
                </label>
            </div>

            {{-- Instagram Checkbox — only enabled when image is available AND IG is linked --}}
            @if(!empty($socialConfig['ig_user_id']))
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="post_to_instagram" name="post_to_instagram" value="1"
                    {{ $igAvailable ? 'checked' : 'disabled' }}>
                <label class="custom-control-label {{ !$igAvailable ? 'text-muted' : '' }}" for="post_to_instagram">
                    <i class="fab fa-instagram mr-1" style="color: {{ $igAvailable ? '#E1306C' : '#aaa' }};"></i>
                    {{ '@' . ($socialConfig['ig_username'] ?? 'Instagram') }}
                    @unless($igAvailable)
                        <small class="text-muted ml-1" title="Instagram requires an image to post">(requires image)</small>
                    @endunless
                </label>
            </div>
            @endif
        </div>
    </div>
</div>
@endif
