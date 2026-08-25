@if(session('success'))
    <div class="tpl-banner is-success mb-3"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="tpl-banner is-danger mb-3"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
@endif
@if(isset($errors) && $errors->any())
    <div class="tpl-banner is-danger mb-3">
        <i class="fas fa-exclamation-triangle"></i>
        <ul class="mb-0 pl-3 mt-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
