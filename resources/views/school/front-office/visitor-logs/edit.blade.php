@extends('adminlte::page')

@section('title', 'Edit Visitor Entry')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Visitor Entry</h3>
    <small class="text-muted">Update this visitor log</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<form action="{{ route('school.front-office.visitor-logs.update', $visitorLog) }}" method="POST" enctype="multipart/form-data" class="tpl-form">
    @csrf
    @method('PUT')
    <div class="row">
        {{-- Left Column for Details --}}
        <div class="col-lg-7 mb-3">
            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-user"></i> Visitor Details</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Visitor Name <span class="text-danger">*</span></label>
                            <input type="text" name="visitor_name" class="form-control" value="{{ old('visitor_name', $visitorLog->visitor_name) }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Phone Number <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $visitorLog->phone) }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Purpose of Visit <span class="text-danger">*</span></label>
                            <input type="text" name="purpose" class="form-control" value="{{ old('purpose', $visitorLog->purpose) }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Person to Meet <span class="text-danger">*</span></label>
                            <input type="text" name="person_to_meet" class="form-control" value="{{ old('person_to_meet', $visitorLog->person_to_meet) }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>ID Card Number</label>
                            <input type="text" name="id_card_number" class="form-control" value="{{ old('id_card_number', $visitorLog->id_card_number) }}">
                        </div>
                        <div class="col-md-12 form-group mb-0">
                            <label>Notes</label>
                            <textarea name="notes" class="form-control" rows="3">{{ old('notes', $visitorLog->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column for Photo Capture --}}
        <div class="col-lg-5 mb-3">
            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-camera"></i> Visitor Photo</h5>
                </div>
                <div class="tpl-card-body text-center">
                    {{-- Display Current Photo --}}
                    <div class="mb-3">
                        @if($visitorLog->photo)
                            <img id="currentPhoto" src="{{ \App\Support\Media::url($visitorLog->photo) }}" alt="Current Photo" class="img-thumbnail" style="max-width: 320px; max-height: 240px;">
                        @endif
                        <video id="webcam" width="320" height="240" autoplay class="border bg-light d-none" style="max-width:100%;"></video>
                        <canvas id="canvas" width="320" height="240" class="d-none border bg-light" style="max-width:100%;"></canvas>
                    </div>
                    <button type="button" id="startCameraBtn" class="btn tpl-btn-ghost"><i class="fas fa-camera mr-1"></i> Start Camera</button>
                    <button type="button" id="captureBtn" class="btn tpl-btn-primary d-none"><i class="fas fa-camera mr-1"></i> Capture Photo</button>
                    <hr>
                    <label>Or Upload New Photo</label>
                    <input type="file" name="photo" class="form-control-file d-block mx-auto">
                    <input type="hidden" name="photo_data" id="photo_data">
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12 mb-4">
            <button type="submit" class="btn tpl-btn-primary btn-lg"><i class="fas fa-save mr-1"></i> Update Entry</button>
            <a href="{{ route('school.front-office.visitor-logs.index') }}" class="btn tpl-btn-ghost btn-lg">Cancel</a>
        </div>
    </div>
</form>
@stop

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', (event) => {
        const startCameraBtn = document.getElementById('startCameraBtn');
        const video = document.getElementById('webcam');
        const canvas = document.getElementById('canvas');
        const captureBtn = document.getElementById('captureBtn');
        const photoDataInput = document.getElementById('photo_data');
        const fileInput = document.querySelector('input[name="photo"]');
        const currentPhoto = document.getElementById('currentPhoto');
        let stream = null;

        startCameraBtn.addEventListener('click', function() {
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                navigator.mediaDevices.getUserMedia({ video: true }).then(function(mediaStream) {
                    stream = mediaStream;
                    video.srcObject = stream;
                    video.play();

                    // Toggle UI elements
                    if(currentPhoto) currentPhoto.style.display = 'none';
                    video.style.display = 'inline-block';
                    startCameraBtn.style.display = 'none';
                    captureBtn.style.display = 'inline-block';

                }).catch(function(error) {
                    console.log("Something went wrong!", error);
                    alert('Could not access the camera. Please ensure you have given permission.');
                });
            }
        });

        captureBtn.addEventListener('click', function() {
            video.style.display = 'none';
            canvas.style.display = 'inline-block';

            const context = canvas.getContext('2d');
            context.drawImage(video, 0, 0, 320, 240);

            const imageData = canvas.toDataURL('image/png');
            photoDataInput.value = imageData;
            fileInput.value = '';

            // Stop the camera stream
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
            }
            captureBtn.style.display = 'none';
            startCameraBtn.style.display = 'inline-block';
            startCameraBtn.innerText = 'Retake Photo';
        });

        fileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                }
                video.style.display = 'none';
                canvas.style.display = 'none';
                startCameraBtn.style.display = 'inline-block';
                captureBtn.style.display = 'none';
                if(currentPhoto) currentPhoto.style.display = 'inline-block';
                photoDataInput.value = '';
            }
        });
    });
</script>
@endpush
