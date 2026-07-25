@extends('adminlte::page')
@section('title', 'Book Issue Report')

@section('content_header')
 <x-reports.quick-menu />
    <h3>Library: Book Issue Report</h3>
@stop

@section('content')

<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Filter Records</h3></div>
    <div class="card-body">
        <form action="{{ route('school.reports.library.book-issue-report') }}" method="GET">
            <input type="hidden" name="filter" value="1">
            <div class="row">
                <div class="col-md-4">
                    <x-adminlte-select name="status" label="Status">
                        <option value="all" {{ request('status') == 'all' ? 'selected' : '' }}>All Issued Books</option>
                        <option value="overdue" {{ request('status') == 'overdue' ? 'selected' : '' }}>Overdue Books Only</option>
                    </x-adminlte-select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-block">Generate</button>
                </div>
            </div>
        </form>
    </div>
</div>

@if(isset($reportData))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Issued Books List</h3>
        <form action="{{ route('school.reports.library.export.book-issue-report') }}" method="POST">
            @csrf
            <input type="hidden" name="status" value="{{ request('status') }}">
            <button type="submit" class="btn btn-sm btn-default"><i class="fas fa-file-pdf"></i> Export to PDF</button>
        </form>
    </div>
    <div class="card-body">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Book Title</th>
                    <th>Member Name</th>
                    <th>Member Type</th>
                    <th>Issue Date</th>
                    <th>Due Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['issues'] as $issue)
                <tr class="{{ $issue->due_date < today() ? 'table-danger' : '' }}">
                    <td>{{ $issue->libraryBook?->title ?? 'N/A' }}</td>
                    <td>{{ $issue->member?->user?->name ?? $issue->member?->fullName ?? 'N/A' }}</td>
                    <td>{{ $issue->member_type ? Str::afterLast($issue->member_type, '\\') : 'N/A' }}</td>
                    <td>{{ $issue->issue_date->format('d/m/Y') }}</td>
                    <td>
                        {{ $issue->due_date->format('d/m/Y') }}
                        @if($issue->due_date < today())
                           <span class="badge badge-danger">Overdue</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center">No issued books found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@stop