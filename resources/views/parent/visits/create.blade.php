@extends('adminlte::page')

@section('title', 'Schedule Visit')

@section('content_header')
    <div class="d-flex align-items-center">
        <a href="{{ route('parent.visits.index') }}" class="btn btn-link text-dark p-0 mr-3">
            <i class="fas fa-chevron-left fa-lg"></i>
        </a>
        <h1 class="m-0 font-weight-bold">Schedule Visit</h1>
    </div>
@stop

@section('css')
<style>
    body { background-color: #f8fafc; }
    
    .form-card {
        background: #fff;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        margin-bottom: 30px;
    }
    .form-label {
        font-weight: 700;
        color: #1e3a8a;
        margin-bottom: 12px;
    }
    
    .visitor-option {
        display: block;
        position: relative;
        cursor: pointer;
        margin-bottom: 15px;
    }
    .visitor-option input {
        position: absolute;
        opacity: 0;
        cursor: pointer;
    }
    .visitor-card {
        display: flex;
        align-items: center;
        padding: 15px;
        background: #f8fafc;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        transition: all 0.2s ease;
    }
    .visitor-option:hover input ~ .visitor-card {
        background: #f1f5f9;
    }
    .visitor-option input:checked ~ .visitor-card {
        border-color: #3b82f6;
        background: #eff6ff;
    }
    .visitor-radio-circle {
        height: 20px;
        width: 20px;
        background-color: #fff;
        border: 2px solid #cbd5e1;
        border-radius: 50%;
        margin-right: 15px;
        position: relative;
    }
    .visitor-option input:checked ~ .visitor-card .visitor-radio-circle {
        border-color: #3b82f6;
    }
    .visitor-option input:checked ~ .visitor-card .visitor-radio-circle:after {
        content: "";
        position: absolute;
        top: 4px; left: 4px;
        width: 8px; height: 8px;
        border-radius: 50%;
        background: #3b82f6;
    }
    .visitor-photo {
        width: 45px;
        height: 45px;
        border-radius: 8px;
        object-fit: cover;
        margin-right: 15px;
        background: #e2e8f0;
    }
    .visitor-details h6 {
        margin: 0 0 2px;
        font-weight: 700;
        color: #1e3a8a;
        text-transform: uppercase;
        font-size: 0.95rem;
    }
    .visitor-details p {
        margin: 0;
        color: #64748b;
        font-size: 0.85rem;
    }
    
    .form-control {
        border-radius: 8px;
        padding: 10px 15px;
        border: 1px solid #cbd5e1;
        height: auto;
    }
    .form-control:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
</style>
@stop

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        
        <form action="{{ route('parent.visits.store') }}" method="POST">
            @csrf
            <div class="form-card">
                <h5 class="form-label">Select visitor</h5>
                
                @foreach($visitors as $index => $visitor)
                <label class="visitor-option">
                    <input type="radio" name="visitor_index" value="{{ $index }}" {{ $index == 0 ? 'checked' : '' }} required>
                    <div class="visitor-card">
                        <div class="visitor-radio-circle"></div>
                        @if($visitor['photo'])
                            <img src="{{ \App\Support\Media::url($visitor['photo']) }}" alt="{{ $visitor['relation'] }}" class="visitor-photo">
                        @else
                            <div class="visitor-photo d-flex align-items-center justify-content-center bg-primary text-white font-weight-bold">
                                {{ substr($visitor['name'], 0, 1) }}
                            </div>
                        @endif
                        <div class="visitor-details">
                            <h6>{{ $visitor['name'] }}</h6>
                            <p>{{ $visitor['relation'] }}</p>
                        </div>
                    </div>
                </label>
                <!-- Hidden inputs to pass the selected data -->
                <div class="d-none visitor-data" id="vdata_{{ $index }}">
                    <input type="hidden" class="v-name" value="{{ $visitor['name'] }}">
                    <input type="hidden" class="v-rel" value="{{ $visitor['relation'] }}">
                    <input type="hidden" class="v-phone" value="{{ $visitor['phone'] }}">
                </div>
                @endforeach
                
                <input type="hidden" name="visitor_name" id="selected_visitor_name" value="{{ $visitors[0]['name'] ?? '' }}">
                <input type="hidden" name="relation" id="selected_relation" value="{{ $visitors[0]['relation'] ?? '' }}">
                <input type="hidden" name="phone" id="selected_phone" value="{{ $visitors[0]['phone'] ?? '' }}">

                <div class="form-group mt-4">
                    <label class="form-label">Appointment Date & Time</label>
                    <input type="datetime-local" name="appointment_datetime" class="form-control @error('appointment_datetime') is-invalid @enderror" required min="{{ \Carbon\Carbon::now()->format('Y-m-d\TH:i') }}">
                    @error('appointment_datetime') <span class="invalid-feedback">{{ $message }}</span> @enderror
                </div>
                
                <div class="form-group mt-3">
                    <label class="form-label">Person to Meet (Optional)</label>
                    <input type="text" name="person_to_meet" class="form-control @error('person_to_meet') is-invalid @enderror" placeholder="e.g. {{ term('class') }} Teacher, Principal">
                    @error('person_to_meet') <span class="invalid-feedback">{{ $message }}</span> @enderror
                </div>

                <div class="form-group mt-3">
                    <label class="form-label">Purpose of Visit</label>
                    <textarea name="purpose" rows="3" class="form-control @error('purpose') is-invalid @enderror" placeholder="Describe the reason for your visit..." required></textarea>
                    @error('purpose') <span class="invalid-feedback">{{ $message }}</span> @enderror
                </div>
                
                <button type="submit" class="btn btn-primary btn-block btn-lg mt-4" style="border-radius: 8px; font-weight: 600;">
                    Confirm Appointment
                </button>
            </div>
        </form>
        
    </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        $('input[name="visitor_index"]').on('change', function() {
            let idx = $(this).val();
            let dataDiv = $('#vdata_' + idx);
            $('#selected_visitor_name').val(dataDiv.find('.v-name').val());
            $('#selected_relation').val(dataDiv.find('.v-rel').val());
            $('#selected_phone').val(dataDiv.find('.v-phone').val());
        });
    });
</script>
@stop
