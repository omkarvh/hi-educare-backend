{{-- resources/views/partials/footer.blade.php --}}

<footer class="main-footer">
    {{-- Right Aligned Content --}}
    <div class="float-right d-none d-sm-inline">
        <b>Version</b> 3.6.0
    </div>
    
    {{-- Left Aligned Content - name + link both derive from config/APP_URL, so a
         fresh install needs no manual edit here. --}}
    <strong>© {{ date('Y') }} <a href="{{ url('/') }}">{{ config('app.name', 'Projectworlds') }}</a>.</strong> All rights reserved.
</footer>