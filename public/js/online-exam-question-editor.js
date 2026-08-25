/**
 * Question Bank — type-aware authoring editor.
 *
 * Renders the answer-definition part of the form from the SELECTED TYPE'S OWN
 * schema(), which the server serialises into `window.OE_TYPE_SCHEMAS`. Adding a
 * tenth question type therefore needs a PHP class and a registry line, and no
 * change to this file or to any Blade template — which is the whole point of
 * the type registry.
 *
 * Everything it produces is posted under `payload[...]`, and
 * QuestionPayloadBuilder on the server turns that into the type's
 * content/answer_key pair. Ids for existing rows are round-tripped in hidden
 * inputs: regenerating them would invalidate the answer key of every question
 * already authored and every stored student response pointing at it.
 */
(function () {
    'use strict';

    const schemas = window.OE_TYPE_SCHEMAS || {};
    const existing = window.OE_EXISTING || null;

    const typeSelect = document.getElementById('question_type');
    const host = document.getElementById('type-editor');
    const gradingNote = document.getElementById('grading-note');

    if (!typeSelect || !host) return;

    // ── helpers ─────────────────────────────────────────────────────────────

    function el(tag, attrs, children) {
        const node = document.createElement(tag);
        Object.entries(attrs || {}).forEach(([k, v]) => {
            if (v === null || v === undefined || v === false) return;
            if (k === 'class') node.className = v;
            else if (k === 'html') node.innerHTML = v;
            else if (k === 'text') node.textContent = v;
            else node.setAttribute(k, v);
        });
        (children || []).forEach((c) => c && node.appendChild(c));
        return node;
    }

    function field(label, control, help) {
        return el('div', { class: 'form-group' }, [
            label ? el('label', { class: 'font-weight-bold', text: label }) : null,
            control,
            help ? el('small', { class: 'form-text text-muted', text: help }) : null,
        ]);
    }

    function sectionTitle(text) {
        return el('h6', { class: 'text-uppercase text-muted mt-3 mb-2', text: text, style: 'letter-spacing:.04em;font-size:.75rem;' });
    }

    /** Stable-ish id for a brand-new repeater row. */
    let seq = 0;
    function newId(prefix) {
        seq += 1;
        return prefix + '_' + Date.now().toString(36) + seq;
    }

    // ── repeater (choices / items / columns) ────────────────────────────────

    /**
     * @param name    payload key, e.g. 'choices'
     * @param rows    [{id, html}]
     * @param opts    {prefix, min, withRadio, withCheckbox, answer}
     */
    function repeater(name, rows, opts) {
        opts = opts || {};
        const list = el('div', { class: 'oe-repeater', 'data-name': name });

        function addRow(row) {
            const id = (row && row.id) || newId(opts.prefix || 'c');
            const value = (row && row.html) || '';

            let selector = null;
            if (opts.withRadio) {
                selector = el('input', {
                    type: 'radio',
                    name: 'payload[answer]',
                    value: id,
                    title: 'Mark as the correct answer',
                });
                if (opts.answer === id) selector.checked = true;
            } else if (opts.withCheckbox) {
                selector = el('input', {
                    type: 'checkbox',
                    name: 'payload[answer][]',
                    value: id,
                    title: 'Mark as a correct answer',
                });
                if (Array.isArray(opts.answer) && opts.answer.indexOf(id) !== -1) selector.checked = true;
            }

            const rowEl = el('div', { class: 'input-group mb-2 oe-row' }, [
                selector
                    ? el('div', { class: 'input-group-prepend' }, [
                          el('span', { class: 'input-group-text' }, [selector]),
                      ])
                    : null,
                el('input', { type: 'hidden', name: 'payload[' + name + '][][id]', value: id }),
                el('input', {
                    type: 'text',
                    class: 'form-control',
                    name: 'payload[' + name + '][][html]',
                    value: value,
                    placeholder: opts.placeholder || 'Option text',
                }),
                el('div', { class: 'input-group-append' }, [
                    el('button', {
                        type: 'button',
                        class: 'btn btn-outline-danger oe-remove',
                        html: '<i class="fas fa-times"></i>',
                        title: 'Remove',
                    }),
                ]),
            ]);

            // The hidden id input must carry the id its text row belongs to, so
            // the two arrays stay aligned when a middle row is removed.
            rowEl.dataset.rowId = id;
            list.appendChild(rowEl);
            return rowEl;
        }

        (rows && rows.length ? rows : new Array(opts.min || 2).fill(null)).forEach(addRow);

        list.addEventListener('click', function (e) {
            const btn = e.target.closest('.oe-remove');
            if (!btn) return;
            const rowsNow = list.querySelectorAll('.oe-row');
            if (rowsNow.length <= (opts.min || 2)) {
                alert('At least ' + (opts.min || 2) + ' entries are required.');
                return;
            }
            btn.closest('.oe-row').remove();
            document.dispatchEvent(new CustomEvent('oe:rows-changed'));
        });

        const addBtn = el('button', {
            type: 'button',
            class: 'btn btn-sm btn-outline-secondary',
            html: '<i class="fas fa-plus"></i> Add',
        });
        addBtn.addEventListener('click', function () {
            addRow(null);
            document.dispatchEvent(new CustomEvent('oe:rows-changed'));
        });

        return { list: list, addBtn: addBtn, wrapper: el('div', {}, [list, addBtn]) };
    }

    function currentRows(name) {
        const out = [];
        host.querySelectorAll('.oe-repeater[data-name="' + name + '"] .oe-row').forEach(function (row) {
            const id = row.dataset.rowId;
            const text = row.querySelector('input[type="text"]');
            out.push({ id: id, html: text ? text.value : '' });
        });
        return out;
    }

    // ── per-type editors ────────────────────────────────────────────────────

    const editors = {
        mcq_single: function (content, key) {
            const r = repeater('choices', content.choices, {
                withRadio: true,
                answer: key.choice,
                min: 2,
            });
            return [field('Options — select the correct one', r.wrapper, 'The radio button marks the answer.')];
        },

        mcq_multi: function (content, key) {
            const r = repeater('choices', content.choices, {
                withCheckbox: true,
                answer: key.choices || [],
                min: 2,
            });
            const partial = el('input', { type: 'checkbox', name: 'payload[partial_credit]', value: '1', class: 'mr-2' });
            if (content.partial_credit !== false) partial.checked = true;

            return [
                field('Options — tick every correct one', r.wrapper),
                el('div', { class: 'form-group' }, [
                    el('label', { class: 'd-flex align-items-center mb-0' }, [
                        partial,
                        el('span', { text: 'Award partial credit' }),
                    ]),
                    el('small', {
                        class: 'form-text text-muted',
                        text: 'Scored as (correct picked − wrong picked) ÷ total correct, so ticking everything scores zero.',
                    }),
                ]),
            ];
        },

        true_false: function (content, key) {
            const wrap = el('div', {});
            [['1', content.true_label || 'True'], ['0', content.false_label || 'False']].forEach(function (pair) {
                const radio = el('input', { type: 'radio', name: 'payload[answer]', value: pair[0], class: 'mr-2' });
                if ((key.value === true && pair[0] === '1') || (key.value === false && pair[0] === '0')) {
                    radio.checked = true;
                }
                wrap.appendChild(
                    el('label', { class: 'd-flex align-items-center mb-2' }, [radio, el('span', { text: pair[1] })])
                );
            });

            return [
                field('The statement is…', wrap),
                el('div', { class: 'form-row' }, [
                    el('div', { class: 'col-md-6' }, [
                        field('Label for “true”', el('input', {
                            type: 'text', class: 'form-control', name: 'payload[true_label]',
                            value: content.true_label || 'True',
                        })),
                    ]),
                    el('div', { class: 'col-md-6' }, [
                        field('Label for “false”', el('input', {
                            type: 'text', class: 'form-control', name: 'payload[false_label]',
                            value: content.false_label || 'False',
                        })),
                    ]),
                ]),
            ];
        },

        match_following: function (content, key) {
            const left = repeater('left', content.left, { prefix: 'l', min: 2, placeholder: 'Prompt' });
            const right = repeater('right', content.right, { prefix: 'r', min: 2, placeholder: 'Match' });
            const pairHost = el('div', { id: 'oe-pair-map' });

            function renderPairs() {
                pairHost.innerHTML = '';
                const lefts = currentRows('left');
                const rights = currentRows('right');

                lefts.forEach(function (l) {
                    const select = el('select', {
                        class: 'form-control',
                        name: 'payload[answer][' + l.id + ']',
                    });
                    select.appendChild(el('option', { value: '', text: '— choose —' }));
                    rights.forEach(function (r) {
                        const opt = el('option', { value: r.id, text: r.html || r.id });
                        if ((key.pairs || {})[l.id] === r.id) opt.selected = true;
                        select.appendChild(opt);
                    });

                    pairHost.appendChild(
                        el('div', { class: 'form-row align-items-center mb-2' }, [
                            el('div', { class: 'col-5' }, [el('div', { class: 'form-control-plaintext', text: l.html || l.id })]),
                            el('div', { class: 'col-1 text-center', html: '<i class="fas fa-arrow-right text-muted"></i>' }),
                            el('div', { class: 'col-6' }, [select]),
                        ])
                    );
                });
            }

            document.addEventListener('oe:rows-changed', renderPairs);
            host.addEventListener('input', function (e) {
                if (e.target.closest('.oe-repeater')) renderPairs();
            });
            setTimeout(renderPairs, 0);

            return [
                el('div', { class: 'form-row' }, [
                    el('div', { class: 'col-md-6' }, [field('Left column (prompts)', left.wrapper)]),
                    el('div', { class: 'col-md-6' }, [field('Right column (matches)', right.wrapper)]),
                ]),
                sectionTitle('Correct pairing'),
                pairHost,
                el('div', {
                    class: 'alert alert-light border small mb-0',
                    html: '<i class="fas fa-lightbulb text-warning"></i> Add one or two extra right-column entries that match nothing — otherwise the last pair can be got by elimination.',
                }),
            ];
        },

        ordering: function (content, key) {
            const r = repeater('items', content.items, { prefix: 'i', min: 3, placeholder: 'Step / item' });
            return [
                field('Items — enter them in the CORRECT order', r.wrapper, 'Students always see them shuffled.'),
                el('div', {
                    class: 'alert alert-light border small mb-0',
                    html: 'Partial credit counts correctly-ordered neighbouring pairs, so a sequence that is right but shifted still earns most of the marks.',
                }),
            ];
        },

        fill_blanks: function (content, key) {
            const template = el('textarea', {
                class: 'form-control',
                name: 'payload[template]',
                rows: '3',
                placeholder: 'The capital of {{1}} is {{2}}.',
            });
            template.value = content.template || '';

            const blanksHost = el('div', { id: 'oe-blanks' });

            function renderBlanks() {
                const found = [];
                const re = /\{\{\s*(\d+)\s*\}\}|\[\[\s*(\d+)\s*\]\]/g;
                let m;
                while ((m = re.exec(template.value)) !== null) {
                    const n = parseInt(m[1] || m[2], 10);
                    if (n > 0 && found.indexOf(n) === -1) found.push(n);
                }

                blanksHost.innerHTML = '';

                if (!found.length) {
                    blanksHost.appendChild(el('p', {
                        class: 'text-muted small mb-0',
                        text: 'Mark blanks in the sentence as {{1}}, {{2}} … and they will appear here.',
                    }));
                    return;
                }

                found.forEach(function (n) {
                    const stored = (key.blanks || {})[String(n)] || [];
                    blanksHost.appendChild(
                        field(
                            'Blank {{' + n + '}} — accepted answers',
                            el('input', {
                                type: 'text',
                                class: 'form-control',
                                name: 'payload[answer][' + n + ']',
                                value: Array.isArray(stored) ? stored.join(', ') : stored,
                                placeholder: 'Paris, paris city',
                            }),
                            'Comma-separated. Add every spelling you would accept.'
                        )
                    );
                });
            }

            template.addEventListener('input', renderBlanks);
            setTimeout(renderBlanks, 0);

            const ignoreCase = el('input', { type: 'checkbox', name: 'payload[ignore_case]', value: '1', class: 'mr-2' });
            ignoreCase.checked = key.ignore_case !== false;

            return [
                field('Sentence with blanks', template, 'Write {{1}}, {{2}} where the blanks go.'),
                sectionTitle('Answers'),
                blanksHost,
                el('label', { class: 'd-flex align-items-center' }, [ignoreCase, el('span', { text: 'Ignore capitalisation' })]),
            ];
        },

        short_answer: function (content, key) {
            const accepted = el('input', {
                type: 'text',
                class: 'form-control',
                name: 'payload[answer]',
                value: (key.accepted || []).join(', '),
                placeholder: 'Newton, Isaac Newton',
            });

            const ignoreCase = el('input', { type: 'checkbox', name: 'payload[ignore_case]', value: '1', class: 'mr-2' });
            ignoreCase.checked = key.ignore_case !== false;

            return [
                field('Accepted answers', accepted,
                    'Comma-separated. LEAVE EMPTY to grade this question by hand — it will go to the manual grading queue instead of being marked wrong.'),
                field('Maximum characters', el('input', {
                    type: 'number', class: 'form-control', name: 'payload[max_length]',
                    value: content.max_length || 200, min: '1',
                })),
                el('label', { class: 'd-flex align-items-center' }, [ignoreCase, el('span', { text: 'Ignore capitalisation' })]),
            ];
        },

        paragraph: function (content) {
            const rubric = el('textarea', { class: 'form-control', name: 'payload[rubric_html]', rows: '4' });
            rubric.value = content.rubric_html || '';

            return [
                el('div', { class: 'form-row' }, [
                    el('div', { class: 'col-md-6' }, [
                        field('Minimum words', el('input', {
                            type: 'number', class: 'form-control', name: 'payload[min_words]',
                            value: content.min_words || 0, min: '0',
                        })),
                    ]),
                    el('div', { class: 'col-md-6' }, [
                        field('Maximum words', el('input', {
                            type: 'number', class: 'form-control', name: 'payload[max_words]',
                            value: content.max_words || 500, min: '0',
                        })),
                    ]),
                ]),
                field('Marking rubric', rubric, 'Shown to whoever grades this. Never shown to the student.'),
            ];
        },

        comprehension: function (content) {
            const passage = el('textarea', { class: 'form-control', name: 'payload[passage_html]', rows: '8' });
            passage.value = content.passage_html || '';

            return [
                field('Passage', passage),
                el('div', {
                    class: 'alert alert-info small mb-0',
                    html: 'This is a <strong>container</strong>. Save it, then add sub-questions that point at it — those are what go on a paper and carry the marks.',
                }),
            ];
        },
    };

    // ── render ──────────────────────────────────────────────────────────────

    function render() {
        const type = typeSelect.value;
        const meta = schemas[type] || {};
        const isCurrent = existing && existing.question_type === type;

        const content = isCurrent && existing.content ? existing.content : {};
        const key = isCurrent && existing.answer_key ? existing.answer_key : {};

        host.innerHTML = '';
        const build = editors[type];

        if (!build) {
            host.appendChild(el('div', { class: 'alert alert-warning', text: 'No editor is available for this question type.' }));
            return;
        }

        build(content, key).forEach(function (node) {
            if (node) host.appendChild(node);
        });

        if (gradingNote) {
            gradingNote.innerHTML = meta.auto === false
                ? '<i class="fas fa-user-edit"></i> Answers to this type may need grading by hand before the paper produces a final score.'
                : '<i class="fas fa-bolt"></i> This type is graded automatically the moment the paper is submitted.';
            gradingNote.className = meta.auto === false ? 'alert alert-warning py-2 small' : 'alert alert-success py-2 small';
        }
    }

    typeSelect.addEventListener('change', render);
    render();
})();
