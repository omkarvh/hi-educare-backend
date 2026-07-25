
{{-- Fields for FAQ section (Repeater) --}}
<h4>FAQ Items</h4>
<div id="faq-container">
    @foreach(old('content.faqs', $section->content['faqs'] ?? []) as $index => $faq)
        <div class="faq-item row mb-3 p-3 border rounded">
            <div class="col-md-5"><label>Question</label><input type="text" name="content[faqs][{{$index}}][question]" class="form-control" value="{{ $faq['question'] ?? '' }}"></div>
            <div class="col-md-6"><label>Answer</label><textarea name="content[faqs][{{$index}}][answer]" class="form-control" rows="2">{{ $faq['answer'] ?? '' }}</textarea></div>
            <div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-danger remove-faq">Remove</button></div>
        </div>
    @endforeach
</div>
<button type="button" id="add-faq" class="btn btn-success mt-2">Add FAQ</button>

@push('js')
<script>
$(document).ready(function() {
    $("#add-faq").click(function() {
        var index = Date.now();
        var faqHtml = `
            <div class="faq-item row mb-3 p-3 border rounded">
                <div class="col-md-5"><label>Question</label><input type="text" name="content[faqs][${index}][question]" class="form-control"></div>
                <div class="col-md-6"><label>Answer</label><textarea name="content[faqs][${index}][answer]" class="form-control" rows="2"></textarea></div>
                <div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-danger remove-faq">Remove</button></div>
            </div>`;
        $("#faq-container").append(faqHtml);
    });
    $(document).on('click', '.remove-faq', function() {
        $(this).closest('.faq-item').remove();
    });
});
</script>
@endpush
