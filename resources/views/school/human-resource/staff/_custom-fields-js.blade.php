{{--
    Companion script for _custom-fields.blade.php — include from @section('js'),
    where jQuery and Bootstrap's tab plugin are already loaded.

    Two jobs, both because the inputs live on a tab that is closed by default:
      1. a required field left blank must be pointed at, not silently swallowed;
      2. a server-side validation error must reopen this tab, otherwise the
         admin lands on step 1 with a message about a field they cannot see.
--}}
<script>
(function () {
    var pane = document.getElementById('customTab');
    if (!pane) return;

    var form = pane.closest('form');
    if (!form) return;

    function showCustomTab() {
        var link = document.querySelector('a[href="#customTab"]');
        if (link && window.jQuery) {
            window.jQuery(link).tab('show');
        }
    }

    if (pane.querySelector('.is-invalid')) {
        showCustomTab();
    }

    form.addEventListener('submit', function (e) {
        var controls = pane.querySelectorAll('[data-cf-required="1"]');

        for (var i = 0; i < controls.length; i++) {
            var el = controls[i];
            var empty = el.type === 'file'
                ? (!el.files || el.files.length === 0)
                : !String(el.value || '').trim();

            if (!empty) {
                el.classList.remove('is-invalid');
                continue;
            }

            e.preventDefault();
            el.classList.add('is-invalid');
            showCustomTab();
            el.focus();
            return;
        }
    });
})();
</script>
