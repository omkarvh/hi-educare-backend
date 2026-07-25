{{-- Shared add-row helper for the simple Phase-4 forms. Included by several
     forms; @once keeps it single. Fresh indexes start high to avoid clashing
     with server-rendered rows; the JSON content column doesn't care. --}}
@once('lp-form-repeater-js')
<script>
    window.lpRepeaterIdx = window.lpRepeaterIdx || 500;
    function lpAddRow(wrapperId, arrayKey, fields) {
        var i = window.lpRepeaterIdx++;
        var div = document.createElement('div');
        div.className = 'border rounded p-2 mb-2 position-relative ' + wrapperId.replace('-rows', '') + '-row';
        var html = '<button type="button" class="btn btn-xs btn-danger position-absolute" style="top: 4px; right: 4px;" onclick="this.parentElement.remove()">&times;</button>';
        fields.forEach(function (f) {
            html += '<label class="small mb-0">' + f.charAt(0).toUpperCase() + f.slice(1).replace(/_/g, ' ') + '</label>' +
                '<input type="text" name="content[' + arrayKey + '][' + i + '][' + f + ']" class="form-control form-control-sm mb-1">';
        });
        div.innerHTML = html;
        document.getElementById(wrapperId).appendChild(div);
    }
</script>
@endonce
