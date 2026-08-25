@extends('adminlte::page')

@section('title', 'Auto-send Settings')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Auto-send Settings</h3>
        <small class="text-muted">Send personalised cards automatically on birthdays &amp; festivals</small>
    </div>
    <a href="{{ route('school.engagement.designs.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-palette mr-1"></i> Manage designs
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<form method="POST" action="{{ route('school.engagement.settings.update') }}" class="tpl-form">
    @csrf @method('PUT')

    <div class="row">
        <div class="col-lg-8">
            {{-- Birthdays --}}
            <div class="tpl-card mb-3 no-hover">
                <div class="tpl-card-head"><h3 class="tpl-card-title"><i class="fas fa-birthday-cake"></i> Birthday cards</h3></div>
                <div class="tpl-card-body">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div><strong>Students</strong><br><small class="text-muted">Send a card to parents on a student's birthday</small></div>
                        <label class="tpl-switch">
                            <input type="checkbox" name="birthday_students_enabled" value="1" @checked(old('birthday_students_enabled', $setting->birthday_students_enabled))>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="form-group">
                        <label for="bsd">Student birthday design</label>
                        <select name="birthday_student_certificate_id" id="bsd" class="form-control">
                            <option value="">— None —</option>
                            @foreach($birthdayDesigns as $d)
                                <option value="{{ $d->id }}" @selected(old('birthday_student_certificate_id', $setting->birthday_student_certificate_id) == $d->id)>{{ $d->name }}</option>
                            @endforeach
                        </select>
                        @if($birthdayDesigns->isEmpty())
                            <small class="text-muted">No birthday designs yet — <a href="{{ route('school.engagement.designs.create', ['category' => 'birthday_card']) }}">create one</a>.</small>
                        @endif
                    </div>

                    <hr>

                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div><strong>Staff</strong><br><small class="text-muted">Send a card to staff on their birthday</small></div>
                        <label class="tpl-switch">
                            <input type="checkbox" name="birthday_staff_enabled" value="1" @checked(old('birthday_staff_enabled', $setting->birthday_staff_enabled))>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="form-group mb-0">
                        <label for="bstd">Staff birthday design</label>
                        <select name="birthday_staff_certificate_id" id="bstd" class="form-control">
                            <option value="">— None —</option>
                            @foreach($birthdayDesigns as $d)
                                <option value="{{ $d->id }}" @selected(old('birthday_staff_certificate_id', $setting->birthday_staff_certificate_id) == $d->id)>{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Festivals --}}
            <div class="tpl-card mb-3 no-hover">
                <div class="tpl-card-head"><h3 class="tpl-card-title"><i class="fas fa-gift"></i> Festival greetings</h3></div>
                <div class="tpl-card-body">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div><strong>Festival cards</strong><br><small class="text-muted">Push a card to all app users on each festival you opt into</small></div>
                        <label class="tpl-switch">
                            <input type="checkbox" name="festivals_enabled" value="1" @checked(old('festivals_enabled', $setting->festivals_enabled))>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="form-group mb-0">
                        <label for="fd">Festival design</label>
                        <select name="festival_certificate_id" id="fd" class="form-control">
                            <option value="">— None —</option>
                            @foreach($festivalDesigns as $d)
                                <option value="{{ $d->id }}" @selected(old('festival_certificate_id', $setting->festival_certificate_id) == $d->id)>{{ $d->name }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted">Choose which festivals to greet in <a href="{{ route('school.engagement.festivals.index') }}">Festival Greetings</a>.</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="tpl-card mb-3 no-hover">
                <div class="tpl-card-head"><h3 class="tpl-card-title"><i class="fas fa-clock"></i> Timing</h3></div>
                <div class="tpl-card-body">
                    <div class="form-group mb-0">
                        <label for="st">Daily send time</label>
                        <input type="time" name="send_time" id="st" class="form-control" value="{{ old('send_time', $setting->send_time ?: '09:00') }}" required>
                        <small class="text-muted">In your school's timezone. Cards go out around this hour.</small>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save settings</button>
                </div>
            </div>
            <div class="tpl-aside-title"><i class="fas fa-lightbulb"></i> How it works</div>
            <ul class="tpl-tips">
                <li>Cards are <strong>personalised</strong> with the student's name, photo and age.</li>
                <li>Delivered as a <strong>push image</strong> and attached to the birthday email.</li>
                <li>Each greeting is sent <strong>once per day</strong> — safe against retries.</li>
                <li>Text birthday messages still send even without a card design.</li>
            </ul>
        </div>
    </div>
</form>
@stop
