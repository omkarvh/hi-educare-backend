@extends('adminlte::page')

@section('title', 'Issue / Return Book')
{{-- Return feedback uses toastr; enable it explicitly rather than assume. --}}
@section('plugins.Toastr', true)

@section('content')
@include('school.library.partials.header', ['activeTab' => 'issue_return'])
@include('school.partials._alerts')

<div class="row">
    {{-- Issue --}}
    <div class="col-lg-6 mb-3">
        <div class="tpl-card no-hover tpl-form h-100">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-hand-holding"></i> Issue a Book</h5>
            </div>
            <form action="{{ route('school.library.issue-return.store') }}" method="POST">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Select Member (Student/Staff) <span class="text-danger">*</span></label>
                        <select name="member_id" id="member_search" class="form-control" required></select>
                    </div>
                    <div class="form-group">
                        <label>Search Book <span class="text-danger">*</span></label>
                        <select name="library_book_id" id="book_search" class="form-control" required></select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group mb-0">
                            <label for="issue_date">Issue Date <span class="text-danger">*</span></label>
                            <input type="date" name="issue_date" id="issue_date" class="form-control"
                                   value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6 form-group mb-0">
                            <label for="due_date">Due Date <span class="text-danger">*</span></label>
                            <input type="date" name="due_date" id="due_date" class="form-control"
                                   value="{{ date('Y-m-d', strtotime('+14 days')) }}" required>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary">
                        <i class="fas fa-check mr-1"></i> Issue Book
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Return --}}
    <div class="col-lg-6 mb-3">
        <div class="tpl-card no-hover tpl-form h-100">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-undo"></i> Return a Book</h5>
            </div>
            <div class="tpl-card-body">
                <div class="form-group">
                    <label>Select Member to View Issued Books</label>
                    <select id="return_member_search" class="form-control"></select>
                </div>
                <div id="issued-books-list">
                    <div class="lib-hint"><i class="fas fa-info-circle mr-1"></i>Select a member to see the books they have issued.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-history"></i> Recently Issued Books</h5>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table mb-0">
            <thead>
                <tr>
                    <th>Book Title</th>
                    <th>Member Name</th>
                    <th>Issue Date</th>
                    <th>Due Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentIssues as $issue)
                    <tr>
                        {{-- Book may have been deleted since it was issued. --}}
                        <td class="lib-issue-title">{{ $issue->book->title ?? 'Deleted book' }}</td>
                        <td>
                            @if($issue->member)
                                {{ $issue->member->user->name ?? trim($issue->member->first_name . ' ' . $issue->member->last_name) }}
                            @else
                                <span class="tpl-chip is-red">Unknown / deleted member</span>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ $issue->issue_date->format('d M, Y') }}</td>
                        <td class="text-nowrap">{{ $issue->due_date->format('d M, Y') }}</td>
                        <td>
                            <span class="tpl-chip {{ $issue->status == 'issued' ? 'is-amber' : 'is-green' }}">
                                {{ ucfirst($issue->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-0">
                            <div class="tpl-empty">
                                <div class="tpl-empty-ico"><i class="fas fa-book"></i></div>
                                <div class="tpl-empty-title">No recent issues</div>
                                <div class="tpl-empty-sub">Books you issue will appear here.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop

@section('css')
<style>
    .lib-hint { font-size: 13px; color: var(--tpl-text-3); }
    .lib-issue-title { font-weight: 600; color: var(--tpl-text); }

    /* Issued-book rows injected by the return lookup. */
    .lib-return-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 12px;
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
        margin-bottom: 8px;
        font-size: 13px;
    }
    .lib-return-row:last-child { margin-bottom: 0; }
    .lib-return-title { flex: 1 1 auto; min-width: 0; color: var(--tpl-text); font-weight: 600; }
    .lib-return-due { font-size: 11.5px; font-weight: 400; color: var(--tpl-text-3); display: block; }
</style>
@stop

@push('js')
<script>
$(document).ready(function() {
    // Initialize Select2 for issuing books
    $('#member_search').select2({
        placeholder: 'Search by Name or Admission No...',
        minimumInputLength: 2,
        ajax: {
            url: '{{ route('school.library.search.members') }}',
            dataType: 'json',
            delay: 250,
            processResults: data => ({ results: data.results }),
        }
    });

    $('#book_search').select2({
        placeholder: 'Search for an available book...',
        minimumInputLength: 2,
        ajax: {
            url: '{{ route('school.library.search.books') }}',
            dataType: 'json',
            delay: 250,
            processResults: data => ({ results: data.results }),
        }
    });

    // Keep the due date from landing before the issue date.
    $('#issue_date').on('change', function () {
        $('#due_date').attr('min', $(this).val());
    }).trigger('change');

    // due_date is a cast date, so it arrives as an ISO timestamp — show just the day.
    function fmtDate(iso) {
        const d = new Date(iso);
        return isNaN(d) ? String(iso).slice(0, 10)
                        : d.toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' });
    }

    // --- Return Book Logic ---
    const returnMemberSearch = $('#return_member_search').select2({
        placeholder: 'Search for a member to return a book...',
        minimumInputLength: 2,
        ajax: {
            url: '{{ route('school.library.search.members') }}',
            dataType: 'json',
            delay: 250,
            processResults: data => ({ results: data.results }),
        }
    });

    returnMemberSearch.on('select2:select', function(e) {
        const memberId = e.params.data.id;
        const list = $('#issued-books-list');
        list.html('<div class="lib-hint"><i class="fas fa-spinner fa-spin mr-1"></i>Loading…</div>');

        $.ajax({
            url: '{{ route('school.library.get.issued-books') }}',
            data: { member_id: memberId },
            success: function(data) {
                list.empty();
                if (data.length > 0) {
                    data.forEach(function(issue) {
                        const title = (issue.book && issue.book.title) ? issue.book.title : 'Deleted book';
                        const due = issue.due_date ? `<span class="lib-return-due">Due ${fmtDate(issue.due_date)}</span>` : '';
                        list.append(`
                            <div class="lib-return-row">
                                <div class="lib-return-title">${title}${due}</div>
                                <button class="btn tpl-btn-primary btn-sm return-btn" data-issue-id="${issue.id}">
                                    <i class="fas fa-undo mr-1"></i> Return
                                </button>
                            </div>
                        `);
                    });
                } else {
                    list.html('<div class="lib-hint text-success"><i class="fas fa-check-circle mr-1"></i>This member has no books to return.</div>');
                }
            },
            error: function() {
                list.html('<div class="lib-hint text-danger"><i class="fas fa-exclamation-triangle mr-1"></i>Could not load issued books.</div>');
            }
        });
    });

    // Event delegation for dynamically added return buttons
    $('#issued-books-list').on('click', '.return-btn', function() {
        if (!confirm('Are you sure you want to mark this book as returned?')) return;

        const button = $(this);
        const issueId = button.data('issue-id');
        const url = `/school/library/issue-return/${issueId}`;
        const original = button.html();

        button.html('<i class="fas fa-spinner fa-spin mr-1"></i> Returning…').prop('disabled', true);

        $.ajax({
            url: url,
            type: 'POST', // Sent as POST, but Laravel treats it as PUT via _method
            data: {
                _token: '{{ csrf_token() }}',
                _method: 'PUT'
            },
            success: function(response) {
                if (response.success) {
                    const row = button.closest('.lib-return-row');
                    const list = $('#issued-books-list');
                    row.remove();
                    if (list.find('.lib-return-row').length === 0) {
                        list.html('<div class="lib-hint text-success"><i class="fas fa-check-circle mr-1"></i>This member has no books to return.</div>');
                    }
                    if (window.toastr) { toastr.success(response.message || 'Book returned.'); }
                } else {
                    if (window.toastr) { toastr.error(response.message || 'Could not return the book.'); }
                    button.html(original).prop('disabled', false);
                }
            },
            error: function(xhr) {
                // 422 (already returned) and 500 both carry a useful message.
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'An error occurred.';
                if (window.toastr) { toastr.error(msg); } else { alert(msg); }
                button.html(original).prop('disabled', false);
            }
        });
    });
});
</script>
@endpush
