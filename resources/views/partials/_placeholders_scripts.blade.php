@section('css')
<style>
    /* Placeholder tags */
    #placeholders-card kbd {
        cursor: pointer;
        margin: 2px;
        display: inline-block;
        transition: all 0.15s;
        position: relative;
        font-size: 0.82rem;
        padding: 3px 7px;
    }

    #placeholders-card kbd:hover {
        background-color: #007bff;
        color: #fff;
        transform: scale(1.05);
    }

    #placeholders-card kbd.inserted {
        background-color: #28a745 !important;
        color: #fff !important;
    }

    .placeholder-group {
        padding: 6px 0;
        border-bottom: 1px solid #f0f0f0;
    }

    .placeholder-group:last-child {
        border-bottom: none;
    }

    .placeholder-group.hidden-group {
        display: none;
    }

    kbd.hidden-tag {
        display: none !important;
    }

    /* Tooltip style */
    .placeholder-tooltip {
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        background: #333;
        color: #fff;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 11px;
        white-space: nowrap;
        pointer-events: none;
        z-index: 1000;
        opacity: 0;
        transition: opacity 0.15s;
    }

    #placeholders-card kbd:hover .placeholder-tooltip {
        opacity: 1;
    }
</style>
@append

@section('js')
<script>
    $(document).ready(function() {
        var editorSelector = '{{ $editor_selector ?? "#template_editor" }}';

        // Get correct SVG placeholder based on tag keywords
        function getPlaceholderSvg(src) {
            src = src.toLowerCase();
            if (src.includes('logo')) {
                return '/local-cdn-cache/images/placeholder-logo.svg';
            }
            if (src.includes('qr') || src.includes('barcode')) {
                return '/local-cdn-cache/images/placeholder-qr.svg';
            }
            if (src.includes('photo') || src.includes('avatar') || src.includes('signature') || src.includes('image') || src.includes('img')) {
                return '/local-cdn-cache/images/placeholder-avatar.svg';
            }
            if (src.includes('[') || src.includes(']')) {
                return '/local-cdn-cache/images/placeholder-avatar.svg';
            }
            return null;
        }

        // Intercept image load errors globally (swaps dynamic placeholder tags with pretty local vector SVGs)
        function patchPlaceholderImages(scope) {
            $(scope).find('img').each(function() {
                var src = $(this).attr('src') || '';
                var svg = getPlaceholderSvg(src);
                if (svg) {
                    $(this).attr('src', svg);
                }
            });
        }

        patchPlaceholderImages(document);

        // Global event capturing for runtime dynamic element insertion
        window.addEventListener('error', function(e) {
            if (e.target.tagName && e.target.tagName.toLowerCase() === 'img') {
                var src = e.target.getAttribute('src') || '';
                var svg = getPlaceholderSvg(src);
                if (svg) {
                    e.target.src = svg;
                }
            }
        }, true);

        // Periodically verify the editor's content editable div to fix newly inserted elements instantly
        setInterval(function() {
            patchPlaceholderImages('.note-editable');
        }, 1000);

        // Placeholder Click → Insert into editor with feedback
        $(document).on('click', '#placeholders-card kbd', function(e) {
            e.stopPropagation();
            var $kbd = $(this);
            var text = $kbd.clone().children().remove().end().text().trim();

            // Insert into Summernote
            $(editorSelector).summernote('editor.saveRange');
            $(editorSelector).summernote('editor.restoreRange');
            $(editorSelector).summernote('editor.focus');
            $(editorSelector).summernote('editor.insertText', text);

            // Visual feedback
            $kbd.addClass('inserted');
            setTimeout(function() { $kbd.removeClass('inserted'); }, 800);
        });

        // Placeholder Search
        $('#placeholder-search').on('input', function() {
            var query = $(this).val().toLowerCase().trim();

            if (!query) {
                // Show all
                $('#placeholders-card kbd').removeClass('hidden-tag');
                $('.placeholder-group').removeClass('hidden-group');
                return;
            }

            // Filter tags
            $('#placeholders-card kbd').each(function() {
                var tagText = $(this).text().toLowerCase();
                var desc = ($(this).attr('data-desc') || '').toLowerCase();
                var match = tagText.includes(query) || desc.includes(query);
                $(this).toggleClass('hidden-tag', !match);
            });

            // Hide groups with no visible tags
            $('.placeholder-group').each(function() {
                var hasVisible = $(this).find('kbd:not(.hidden-tag)').length > 0;
                $(this).toggleClass('hidden-group', !hasVisible);
            });
        });

        // Add tooltips to kbd tags
        $('#placeholders-card kbd[data-desc]').each(function() {
            var desc = $(this).attr('data-desc');
            if (desc) {
                $(this).append('<span class="placeholder-tooltip">' + desc + '</span>');
            }
        });

        // ==========================================
        // AI Prompt Generator Logic
        // ==========================================
        $('#aiPromptModal').on('show.bs.modal', function () {
            // Get current editor content
            var currentHtml = $(editorSelector).summernote('code');
            
            // Clean up empty paragraphs common in Summernote
            if (currentHtml === '<p><br></p>' || currentHtml.replace(/<[^>]*>?/gm, '').trim() === '') {
                currentHtml = '';
            }

            var promptText = "Act as an expert HTML/CSS designer. I am uploading an image of a target design. Please " + 
                            (currentHtml ? "MODIFY the provided HTML" : "CREATE an HTML template") + 
                            " to match the uploaded image as closely as possible.\n\n" +
                            "REQUIREMENTS:\n" +
                            "1. Use pure HTML and inline CSS. Do not use external stylesheets.\n" +
                            "2. The output will be rendered inside a Summernote WYSIWYG editor, so use standard table structures, basic inline styles, and avoid complex CSS (like grid) that Summernote might strip out.\n" +
                            "3. The design must be modern, responsive, and print-ready.\n" +
                            "4. Only return the " + (currentHtml ? "modified " : "") + "HTML code. Do not wrap it in <html> or <body> tags.\n\n" +
                            "AVAILABLE PLACEHOLDERS (Use these to populate dynamic data):\n" +
                            "- Student: [student_name], [first_name], [middle_name], [last_name], [dob], [dob_words], [gender], [admission_no], [admission_date], [mother_tongue], [place_of_birth], [nationality], [student_phone], [student_email], [category], [religion], [caste], [sub_caste], [blood_group], [house], [national_id], [pen_number], [is_bpl], [is_rte]\n" +
                            "- Parents: [father_name], [father_middle_name], [father_phone], [father_email], [father_occupation], [father_qualification], [father_annual_income], [father_aadhaar], [mother_name], [mother_middle_name], [mother_phone], [mother_occupation], [mother_qualification], [mother_aadhaar], [guardian_name], [guardian_phone], [guardian_email], [guardian_relation], [emergency_contact]\n" +
                            "- Academic: [roll_no], [class], [section], [class_section], [academic_session], [rank], [result_status], [attendance_percentage], [present_days], [total_days]\n" +
                            "- Visual/Tables: [consolidated_marks_table], [grading_scale_table], [cocurricular_table], [component:health_status], [component:personal_qualities], [component:abbreviations], [component:attendance], [total_marks_table_modern], [qr_code]\n" +
                            "- Images/Dates: [student_photo_url], [father_photo_url], [mother_photo_url], [school_logo_url], [principal_signature_url], [qr_code_url], [current_date]\n" +
                            "- Fees: [receipt_no], [payment_date], [payment_mode], [transaction_id], [total_paid], [total_in_words], [student_overall_balance_due], [wallet_balance], [currency_symbol], [currency_code], [fee_group_breakdown_table], [fee_breakdown_grouped_table], [fee_breakdown_detailed_table]\n" +
                            "- Address: [current_address], [permanent_address], [transport_route], [transport_stop], [hostel_name], [room_number]\n" +
                            "- Bank & Health: [account_no], [bank_name], [ifsc], [height], [weight], [medical_history]\n" +
                            "- Staff: [staff_name], [staff_no], [designation], [department], [phone], [date_of_joining], [blood_group], [staff_photo_url], [barcode_url]\n";
            
            if (currentHtml) {
                promptText += "\nCURRENT HTML LAYOUT:\n```html\n" + currentHtml + "\n```";
            } else {
                promptText += "\n(Create the template from scratch based on the image.)";
            }

            $('#ai-generated-prompt').val(promptText);
        });

        // Copy Prompt Button
        $('#btn-copy-prompt').on('click', function() {
            var promptTextarea = document.getElementById('ai-generated-prompt');
            promptTextarea.select();
            promptTextarea.setSelectionRange(0, 99999); /* For mobile devices */

            try {
                var successful = document.execCommand('copy');
                if (successful) {
                    var originalText = $(this).html();
                    $(this).html('<i class="fas fa-check mr-1"></i> Copied!');
                    $(this).removeClass('btn-primary').addClass('btn-success');
                    
                    var btn = $(this);
                    setTimeout(function() {
                        btn.html(originalText);
                        btn.removeClass('btn-success').addClass('btn-primary');
                    }, 2000);
                }
            } catch (err) {
                alert('Oops, unable to copy. Please copy manually.');
            }
        });
    });
</script>
@append
