{{--
    Reusable export buttons. Pass:
      $pdf   = route name for the PDF export
      $excel = route name for the CSV export
    Both inherit the current request's query string (the active filters).
--}}
<div class="btn-group">
    <a href="{{ route($pdf, request()->query()) }}" class="btn btn-sm btn-outline-danger">
        <i class="fas fa-file-pdf mr-1"></i> PDF
    </a>
    <a href="{{ route($excel, request()->query()) }}" class="btn btn-sm btn-outline-success">
        <i class="fas fa-file-excel mr-1"></i> Excel
    </a>
</div>
