{{--
    Reusable: makes a Subject <select> depend on a Class <select>, so it only
    ever lists the chosen class's subjects (class_subject pivot) instead of every
    subject in the school.

    Requires $classSubjects — { classId: [{id, name}, …] } — in scope.
    Mark each dependent Subject <select> with:
        data-subject-dep="<class-select-id>"   data-selected="<preselect id or ''>"
    For a FILTER (keeps an "Any" default even with no class picked), also add:
        data-subject-mode="filter"   data-any-label="Any"
    Include this partial once per page (inside the view's js section).
--}}
<script>
(function () {
    var MAP = @json($classSubjects ?? []);

    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

    document.querySelectorAll('[data-subject-dep]').forEach(function (sub) {
        var cls = document.getElementById(sub.getAttribute('data-subject-dep'));
        if (!cls) return;

        var preselect = sub.getAttribute('data-selected') || '';
        var isFilter  = sub.getAttribute('data-subject-mode') === 'filter';
        var anyLabel  = sub.getAttribute('data-any-label') || 'Any';

        function option(id, label, keepPreselect) {
            var sel = (keepPreselect && String(id) === String(preselect)) ? ' selected' : '';
            return '<option value="' + id + '"' + sel + '>' + esc(label) + '</option>';
        }

        function fill(keepPreselect) {
            var id = cls.value, list = (id && MAP[id]) ? MAP[id] : [];
            sub.innerHTML = '';

            if (isFilter) {
                // Filter: always keep the "Any" default; narrow to the class's
                // subjects once one is chosen.
                sub.insertAdjacentHTML('beforeend', '<option value="">' + esc(anyLabel) + '</option>');
                list.forEach(function (s) { sub.insertAdjacentHTML('beforeend', option(s.id, s.name, keepPreselect)); });
                return;
            }

            // Assignment: force a real choice, scoped to the class.
            if (!id) { sub.innerHTML = '<option value="">Select a class first</option>'; return; }
            if (!list.length) { sub.innerHTML = '<option value="">No subjects for this class</option>'; return; }

            sub.insertAdjacentHTML('beforeend', '<option value="">Select</option>');
            list.forEach(function (s) { sub.insertAdjacentHTML('beforeend', option(s.id, s.name, keepPreselect)); });
        }

        cls.addEventListener('change', function () { preselect = ''; fill(false); });
        fill(true);
    });
})();
</script>
