@extends('adminlte::page')

@section('title', 'Change Password')

@section('content_header')
    <h1>My Settings</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-6">
            <form action="{{ route('school.my-settings.update-password') }}" method="POST">
                @csrf
                <x-adminlte-card title="Change Your Password" theme="primary" icon="fas fa-key">
                    
                    @if(session('success'))
                        <x-adminlte-alert theme="success" title="Success" dismissable>
                            {{ session('success') }}
                        </x-adminlte-alert>
                    @endif

                    <p class="text-muted">
                        For your security, please provide your current password to verify your identity before setting a new one.
                    </p>

                    {{-- Current Password Field --}}
                    <x-adminlte-input name="current_password" label="Current Password" type="password" placeholder="Enter your current password">
                        <x-slot name="prependSlot"><div class="input-group-text"><i class="fas fa-lock"></i></div></x-slot>
                    </x-adminlte-input>

                     {{-- New Password Field --}}
                    <x-adminlte-input name="password" label="New Password" type="password" placeholder="Enter your new password">
                        <x-slot name="prependSlot"><div class="input-group-text"><i class="fas fa-key"></i></div></x-slot>
                    </x-adminlte-input>

                     {{-- Confirm New Password Field --}}
                    <x-adminlte-input name="password_confirmation" label="Confirm New Password" type="password" placeholder="Confirm your new password">
                        <x-slot name="prependSlot"><div class="input-group-text"><i class="fas fa-key"></i></div></x-slot>
                    </x-adminlte-input>

                    <x-slot name="footerSlot">
                        <x-adminlte-button type="submit" label="Update Password" theme="primary" class="ml-auto"/>
                    </x-slot>

                </x-adminlte-card>
            </form>
        </div>
    </div>
@stop