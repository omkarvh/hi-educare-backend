{{-- Customize-mode controls for a lower dashboard widget. Expects $whidden (bool). --}}
<div class="epx-wg-tools">
    <span class="epx-wg-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></span>
    <button type="button" class="epx-wg-toggle" title="Hide / show this widget"><i class="fas {{ ($whidden ?? false) ? 'fa-eye' : 'fa-eye-slash' }}"></i></button>
</div>
