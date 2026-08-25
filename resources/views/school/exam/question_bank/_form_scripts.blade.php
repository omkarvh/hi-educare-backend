{{--
    Shared create/edit page scripts: the rich-text editor and the class→subject
    cascade. Kept in one partial so the two pages cannot drift.
--}}
<script src="{{ asset('local-cdn-cache/katex/katex.min.js') }}"></script>
<script src="{{ asset('local-cdn-cache/katex/contrib/auto-render.min.js') }}"></script>
<script>
    $(document).ready(function () {
        // ── Draft vs publish ────────────────────────────────────────────
        // Both footer buttons save the same form; the one clicked decides the
        // state. The hidden field starts at the question's CURRENT state, so a
        // submit that goes through neither button (Enter in a field) leaves a
        // published question published and a draft a draft.
        $('[data-save-state]').on('click', function () {
            var button = $(this);
            $('#questionIsActive').val(button.data('save-state'));

            // The draft button is type="button" — see the form footer — so it
            // has to submit the form itself.
            if (button.attr('type') !== 'submit') {
                button.closest('form').trigger('submit');
            }
        });

        // ── KaTeX live preview ──────────────────────────────────────────
        // Summernote holds the value in its own editable div, so read it back
        // through the API rather than off the textarea (which only syncs on
        // submit).
        var previewBox = document.getElementById('katex-preview');
        var previewBody = document.getElementById('katex-preview-body');

        function refreshPreview(html) {
            if (!previewBox || !previewBody) return;

            var value = (html || '').trim();
            if (!value || value === '<p><br></p>') { previewBox.style.display = 'none'; return; }

            previewBox.style.display = '';
            previewBody.innerHTML = value;

            if (window.renderMathInElement) {
                window.renderMathInElement(previewBody, {
                    delimiters: [
                        { left: '$$', right: '$$', display: true },
                        { left: '\\[', right: '\\]', display: true },
                        { left: '$',  right: '$',  display: false },
                        { left: '\\(', right: '\\)', display: false }
                    ],
                    // A half-typed formula is the normal state while writing —
                    // it must not throw and blank the preview.
                    throwOnError: false
                });
            }
        }

        $('#question_editor').summernote({
            callbacks: {
                onChange: refreshPreview,
                onInit: function () { refreshPreview($('#question_editor').summernote('code')); }
            },
            height: 200,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });

        // Class → subject cascade. Preserves the currently-selected subject on
        // the edit screen, which the previous version dropped on every change.
        var preselectedSubject = $('#subject_id').val();

        $('#class_id').on('change', function () {
            var classId = $(this).val();

            if (!classId) {
                $('#subject_id').html('<option value="">-- Select @term('class') First --</option>');
                return;
            }

            $('#subject_id').html('<option value="">-- Loading... --</option>');

            $.ajax({
                url: '/school/get-subjects-by-class/' + classId,
                success: function (data) {
                    $('#subject_id').html('<option value="">-- Select @term('subject') --</option>');
                    data.forEach(function (subject) {
                        var name = subject.name;
                        if (subject.subject_code) name += ' (' + subject.subject_code + ')';
                        var selected = String(subject.id) === String(preselectedSubject) ? ' selected' : '';
                        $('#subject_id').append('<option value="' + subject.id + '"' + selected + '>' + name + '</option>');
                    });
                }
            });
        });

        // ── Inline "+ New" topic ────────────────────────────────────────
        // Posts to the topics controller and selects the new row, so tagging a
        // question never costs the author a half-filled form. The controller
        // answers JSON for exactly this caller.
        $('#qtQuickAddToggle').on('click', function (e) {
            e.preventDefault();
            $('#qtQuickAdd').toggle();
            $('#qtQuickAddName').trigger('focus');
        });

        $('#qtQuickAddSave').on('click', function () {
            var name = $.trim($('#qtQuickAddName').val());
            var subjectId = $('#subject_id').val();
            var hint = $('#qtQuickAddHint');

            if (!name) return;

            if (!subjectId) {
                // The topic belongs to a subject; without one there is nowhere
                // to file it.
                hint.text('Choose a @term('subject') above first.').addClass('text-danger');
                return;
            }

            var button = $(this).prop('disabled', true);
            hint.removeClass('text-danger').text('Adding…');

            $.ajax({
                url: '{{ route('school.online-exam.question-topics.store') }}',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                data: { name: name, subject_id: subjectId },
                success: function (response) {
                    if (response.topic) {
                        // An existing topic of the same name comes back too, so
                        // a duplicate selects the original instead of making one.
                        if (!$('#questionTopicSelect option[value="' + response.topic.id + '"]').length) {
                            $('#questionTopicSelect').append(
                                $('<option>').val(response.topic.id).text(response.topic.name)
                            );
                        }
                        $('#questionTopicSelect').val(response.topic.id);
                    }

                    $('#qtQuickAddName').val('');
                    $('#qtQuickAdd').hide();
                    hint.text('Filed under the @term('subject') selected above.');
                },
                error: function (xhr) {
                    var message = (xhr.responseJSON && xhr.responseJSON.message)
                        || 'Could not add that topic.';
                    hint.text(message).addClass('text-danger');
                },
                complete: function () {
                    button.prop('disabled', false);
                }
            });
        });
    });
</script>
