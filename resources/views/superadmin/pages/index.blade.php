@extends('adminlte::page')

@section('title', 'All Pages')

@section('content_header')
    <h1>
        Manage Pages
        <a href="{{ route('superadmin.pages.create') }}" class="btn btn-primary float-right"><i class="fas fa-plus"></i> Add New Page</a>
    </h1>
@stop

@section('content')

@include('partials.demo-settings-lock', ['message' => 'this is public website content — read-only in demo mode: saving, publishing and deleting are disabled for security.'])

<div class="card card-primary card-outline">
    <div class="card-body">
        <table class="table table-bordered table-striped" id="pages-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>URL Slug</th>
                    <th>Status</th>
                    <th>Last Updated</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pages as $page)
                <tr>
                    <td>{{ $page->id }}</td>
                    <td>{{ $page->title }}</td>
                    <td><a href="{{ url($page->slug) }}" target="_blank">/{{ $page->slug }} <i class="fas fa-external-link-alt small"></i></a></td>
                    <td>
                        @if($page->is_published)
                            <span class="badge badge-success">Published</span>
                        @else
                            <span class="badge badge-warning">Draft</span>
                        @endif
                    </td>
                    <td>{{ $page->updated_at->diffForHumans() }}</td>
                    <td>
                        <a href="{{ route('superadmin.pages.edit', $page->id) }}" class="btn btn-sm btn-info"><i class="fas fa-edit"></i> Edit</a>
                        <form action="{{ route('superadmin.pages.destroy', $page->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        $('#pages-table').DataTable({
            "order": [[ 0, "desc" ]]
        });
    });
</script>
@stop
