{{--
    AJAX submit for the login form — shared by auth.login and all auth.login_variants.*

    Originally only the default design submitted over fetch, so a school that picked one of the
    four alternate designs still got a full page reload on a wrong password: fonts re-fetched,
    background animation re-seeded, the form wiped. This partial is the shared behaviour.

    View-agnostic by necessity: the five designs share no CSS system and no markup conventions
    (the default is hand-written CSS, the variants are Tailwind and mostly dark). So this works
    off the DOM rather than off classes —

      - it binds to  form[data-ajax-login]
      - for each failed field it reuses an existing [data-error-for="<field>"] slot if the host
        provides one, and otherwise creates its own .axl-error node under the input
      - it marks the failed input with .axl-invalid, which hosts may style however they like
      - it swaps the submit button's content for a spinner and restores it on failure

    Progressive enhancement, not a JS dependency: the form keeps its real action/method, so if
    this script never runs the browser performs a normal POST and login still works.

    Requires: the host's <form> carries `data-ajax-login`.
--}}

<style>
    .axl-error {
        margin: 6px 0 0;
        font-size: .82rem;
        font-weight: 600;
        color: #e11d48;
        line-height: 1.4;
    }
    .axl-invalid {
        border-color: #f87171 !important;
    }
    .axl-spinner {
        display: inline-block;
        width: 16px;
        height: 16px;
        vertical-align: -3px;
        margin-right: 8px;
        border-radius: 50%;
        border: 2.5px solid rgba(255, 255, 255, .4);
        border-top-color: currentColor;
        animation: axl-spin .6s linear infinite;
    }
    @keyframes axl-spin { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) {
        .axl-spinner { animation-duration: 1.6s; }
    }
</style>

<script>
(function () {
    var form = document.querySelector('form[data-ajax-login]');
    if (!form || !window.fetch) return;

    var button = form.querySelector('button[type="submit"], input[type="submit"]');

    function slotFor(field) {
        // Prefer a slot the host laid out itself, so its own styling and spacing win.
        var existing = form.querySelector('[data-error-for="' + field + '"]');
        if (existing) return existing;

        var input = form.querySelector('[name="' + field + '"]');
        if (!input) return null;

        // Otherwise create one, and keep it so repeated failures reuse the same node.
        var created = document.createElement('p');
        created.className = 'axl-error';
        created.setAttribute('data-error-for', field);
        created.setAttribute('data-axl-generated', '1');

        var anchor = input.parentElement || input;
        anchor.insertAdjacentElement('afterend', created);

        return created;
    }

    function clearErrors() {
        form.querySelectorAll('[data-error-for]').forEach(function (el) {
            el.textContent = '';
            el.classList.remove('show');
            if (el.dataset.axlGenerated) el.style.display = 'none';
        });
        form.querySelectorAll('.axl-invalid').forEach(function (el) {
            el.classList.remove('axl-invalid');
        });
    }

    function showErrors(errors) {
        var firstField = null;

        Object.keys(errors).forEach(function (field) {
            var message = Array.isArray(errors[field]) ? errors[field][0] : errors[field];
            var slot = slotFor(field);

            if (slot) {
                slot.textContent = message;
                slot.classList.add('show');
                slot.style.display = '';
            }

            var input = form.querySelector('[name="' + field + '"]');
            if (input) {
                input.classList.add('axl-invalid');
                if (!firstField) firstField = input;
            }
        });

        // Send the user straight to the field that failed rather than making them hunt.
        if (firstField) firstField.focus();
    }

    function loading(on) {
        if (!button) return;
        button.disabled = on;

        if (on) {
            button.dataset.axlOriginal = button.innerHTML;
            button.innerHTML = '<span class="axl-spinner"></span>Signing in…';
        } else if (button.dataset.axlOriginal) {
            button.innerHTML = button.dataset.axlOriginal;
            delete button.dataset.axlOriginal;
        }
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        clearErrors();
        loading(true);

        try {
            var res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (res.ok) {
                var data = await res.json();
                window.location.assign(data.redirect || '/');
                return; // hold the spinner through the navigation
            }

            if (res.status === 422) {
                var body = await res.json();
                showErrors(body.errors || {});
            } else if (res.status === 419) {
                // Expired session/CSRF. A reload is genuinely correct here — it is the one case
                // we cannot recover in place, and it mints a fresh token.
                window.location.reload();
                return;
            } else if (res.status === 429) {
                showErrors({ email: 'Too many attempts. Please wait a moment and try again.' });
            } else {
                showErrors({ email: 'Something went wrong. Please try again.' });
            }
        } catch (err) {
            // Offline or network failure — surface it rather than swallowing it.
            showErrors({ email: 'Could not reach the server. Check your connection and try again.' });
        }

        loading(false);
    });
})();
</script>
