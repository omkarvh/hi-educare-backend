@extends('adminlte::page')

@section('title', 'Add New School')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Add New School</h3>
        <small class="text-muted">Provision a new tenant — school, admin account &amp; subscription in one step</small>
    </div>
    <a href="{{ route('superadmin.schools.index') }}" class="btn sce-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Schools
    </a>
</div>
@stop

@section('content')

@if (session('error'))
<div class="alert alert-danger alert-dismissible fade show">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    <i class="fas fa-ban"></i> {{ session('error') }}
</div>
@endif

<div class="row">
    {{-- ============ Main form column ============ --}}
    <div class="col-lg-8">
        <form method="POST" action="{{ route('superadmin.schools.store') }}">
            @csrf

            {{-- Step 1: School & Admin --}}
            <section class="sce-section">
                <div class="sce-section-head">
                    <span class="sce-step">1</span>
                    <div>
                        <h4 class="sce-section-title">School &amp; Admin Details</h4>
                        <p class="sce-section-sub">The school's name and the person who will run it.</p>
                    </div>
                </div>
                <div class="sce-section-body">
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label class="sce-label" for="school_name">School Name <span class="sce-req">*</span></label>
                            <input type="text" class="form-control sce-input @error('school_name') is-invalid @enderror" id="school_name" name="school_name" value="{{ old('school_name') }}" placeholder="e.g. Sunrise International School" required>
                            @error('school_name') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                        </div>
                        <div class="form-group col-md-6">
                            <label class="sce-label" for="admin_name">School Admin Name <span class="sce-req">*</span></label>
                            <input type="text" class="form-control sce-input @error('admin_name') is-invalid @enderror" id="admin_name" name="admin_name" value="{{ old('admin_name') }}" placeholder="Full name of the principal / owner" required>
                            @error('admin_name') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                        </div>
                        <div class="form-group col-md-6">
                            <label class="sce-label" for="admin_email">School Admin Email <span class="sce-req">*</span></label>
                            <input type="email" class="form-control sce-input @error('admin_email') is-invalid @enderror" id="admin_email" name="admin_email" value="{{ old('admin_email') }}" placeholder="Login credentials go to this address" required>
                            @error('admin_email') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                        </div>
                        <div class="form-group col-md-6">
                            <label class="sce-label" for="admin_phone">School / Admin Mobile Number</label>
                            <input type="text" class="form-control sce-input @error('admin_phone') is-invalid @enderror" id="admin_phone" name="admin_phone" value="{{ old('admin_phone') }}" placeholder="e.g. +1 234 567 8900">
                            @error('admin_phone') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                        </div>
                    </div>
                </div>
            </section>

            {{-- Step 2: Subscription --}}
            <section class="sce-section">
                <div class="sce-section-head">
                    <span class="sce-step">2</span>
                    <div>
                        <h4 class="sce-section-title">Subscription</h4>
                        <p class="sce-section-sub">Pick the plan and the initial billing period.</p>
                    </div>
                </div>
                <div class="sce-section-body">
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label class="sce-label" for="plan_id">Subscription Plan <span class="sce-req">*</span></label>
                            <select class="form-control sce-select @error('plan_id') is-invalid @enderror" id="plan_id" name="plan_id" required>
                                <option value="">— Select a plan —</option>
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}" {{ old('plan_id') == $plan->id ? 'selected' : '' }}>
                                        {{ $plan->name }} (Up to {{ $plan->max_students }} Students)
                                    </option>
                                @endforeach
                            </select>
                            @error('plan_id') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                        </div>
                        <div class="form-group col-md-6">
                            <label class="sce-label">Initial Subscription Period <span class="sce-req">*</span></label>
                            <div>
                                <div class="sce-seg">
                                    <label class="sce-seg-opt">
                                        <input type="radio" name="subscription_type" value="monthly" {{ old('subscription_type', 'monthly') == 'monthly' ? 'checked' : '' }}>
                                        <span><i class="far fa-calendar"></i> Monthly</span>
                                    </label>
                                    <label class="sce-seg-opt">
                                        <input type="radio" name="subscription_type" value="yearly" {{ old('subscription_type') == 'yearly' ? 'checked' : '' }}>
                                        <span><i class="far fa-calendar-alt"></i> Yearly</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="sce-label" for="custom_subscription_ends_at">Custom Expiration Date <span class="text-muted font-weight-normal text-lowercase">(optional)</span></label>
                            <input type="date" class="form-control sce-input @error('custom_subscription_ends_at') is-invalid @enderror" id="custom_subscription_ends_at" name="custom_subscription_ends_at" value="{{ old('custom_subscription_ends_at') }}">
                            <small class="sce-hint">Leave empty to auto-calculate from the Monthly/Yearly choice. Set a date to override.</small>
                            @error('custom_subscription_ends_at') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                        </div>
                    </div>
                </div>
            </section>

            {{-- Step 3: Onboarding --}}
            <section class="sce-section">
                <div class="sce-section-head">
                    <span class="sce-step">3</span>
                    <div>
                        <h4 class="sce-section-title">Onboarding <span class="text-muted font-weight-normal" style="font-size:.8rem;">(optional)</span></h4>
                        <p class="sce-section-sub">Pre-seed the new school with a ready-made academic structure.</p>
                    </div>
                </div>
                <div class="sce-section-body">
                    <div class="form-group">
                        <label class="sce-label" for="onboarding_template_id">Onboarding Template</label>
                        <select class="form-control sce-select @error('onboarding_template_id') is-invalid @enderror" id="onboarding_template_id" name="onboarding_template_id">
                            <option value="">— None (admin sets up manually) —</option>
                            @foreach($onboardingTemplates as $template)
                                <option value="{{ $template->id }}" {{ old('onboarding_template_id') == $template->id ? 'selected' : '' }}>
                                    {{ $template->name }}{{ $template->country_code ? ' ['.$template->country_code.']' : ' [Global]' }} — {{ $template->items_count }} item(s)
                                </option>
                            @endforeach
                        </select>
                        <small class="sce-hint">Pre-seeds classes, subjects, grades and fee types; the school inherits the template's region. Leave as "None" to let the school admin run the onboarding wizard themselves.</small>
                        @error('onboarding_template_id') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                    </div>
                </div>
            </section>

            {{-- Sticky action bar --}}
            <div class="sce-actionbar">
                <span class="sce-actionbar-hint"><i class="fas fa-info-circle mr-1"></i> The admin account is created instantly with a generated password.</span>
                <button type="submit" class="btn sce-btn-primary">
                    <i class="fas fa-plus-circle mr-1"></i> Create School
                </button>
            </div>
        </form>
    </div>

    {{-- ============ Right rail: what happens next ============ --}}
    <div class="col-lg-4">
        <div class="sce-side">
            <div class="sce-tips mb-3">
                <div class="sce-tips-title"><i class="fas fa-magic mr-1"></i> What happens when you click Create</div>
                <div class="sce-tip"><i class="fas fa-building"></i><span><b>A new tenant is provisioned</b> — the school gets its own isolated space with a unique URL slug.</span></div>
                <div class="sce-tip"><i class="fas fa-user-shield"></i><span><b>The admin account is created</b> with a secure generated password sent to the admin email.</span></div>
                <div class="sce-tip"><i class="fas fa-rocket"></i><span><b>The plan is activated</b> and the expiry date is set from the billing period you chose.</span></div>
                <div class="sce-tip"><i class="fas fa-seedling"></i><span><b>Onboarding template (if chosen)</b> pre-fills classes, subjects, grades and fee types so the school starts ready-to-use.</span></div>
            </div>
            <div class="sce-tips">
                <div class="sce-tips-title"><i class="far fa-lightbulb mr-1"></i> After creation</div>
                <div class="sce-tip"><i class="fas fa-globe"></i><span>Open the school's <b>Edit</b> page to attach a <b>custom domain</b>, pick a login design and set feature switches.</span></div>
                <div class="sce-tip"><i class="fas fa-mobile-alt"></i><span>Configure <b>mobile app branding</b> (logo &amp; colors) from the same Edit page.</span></div>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
@include('superadmin.schools._form_styles')
@stop
