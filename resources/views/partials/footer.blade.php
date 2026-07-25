{{-- resources/views/partials/footer.blade.php --}}

<footer class="main-footer">
    {{-- Right Aligned Content --}}
    <div class="float-right d-none d-sm-inline">
        <b>Version</b> 2.0
    </div>
    
    {{-- Left Aligned Content - Now with dynamic values --}}
    <strong>© {{ date('Y') }} <a href="{{ url('https://projectworlds.com/') }}">{{ config('app.name', 'Projectworlds') }}</a>.</strong> All rights reserved.
</footer>