@extends('adminlte::page')
@section('title', 'Report Card Setups')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h3 class="m-0 text-dark font-weight-bold">Report Card Setups</h3>
    <button type="button" class="btn btn-outline-info bg-white shadow-sm font-weight-bold" data-toggle="modal" data-target="#guideModal">
        <i class="fas fa-magic mr-1 text-info"></i> How Report Cards Work
    </button>
</div>
@stop

@section('content')
<div class="card card-outline card-primary shadow-sm">
    <div class="card-header border-bottom-0 pb-0 d-flex justify-content-between align-items-center">
        <h3 class="card-title text-primary font-weight-bold"><i class="fas fa-file-invoice mr-2"></i> Manage Report Card Configurations</h3>
        <div class="card-tools ml-auto">
            <a href="{{ route('school.report-card-setups.create') }}" class="btn btn-primary shadow-sm">
                <i class="fas fa-plus-circle mr-1"></i> Add New Setup
            </a>
        </div>
    </div>
    <div class="card-body table-responsive pt-3">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                <button type="button" class="close text-white" data-dismiss="alert" aria-hidden="true">×</button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm">
                <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
                <button type="button" class="close text-white" data-dismiss="alert" aria-hidden="true">×</button>
            </div>
        @endif
        <table class="table table-bordered table-striped">
            <thead class="bg-info text-white">
                <tr>
                    <th width="20%">Name</th>
                    <th width="30%">Template Used</th>
                    <th width="20%">Exams & Weightage Included</th>
                    <th width="10%" class="text-center">Visible to Parents</th>
                    <th width="20%" class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($setups as $setup)
                <tr>
                    <td class="align-middle font-weight-bold">{{ $setup->name }}</td>
                    {{-- template can be null: the design was deleted, or the setup was
                         saved before a template existed. Never let that 500 the list. --}}
                    <td class="align-middle text-muted">
                        @if($setup->template)
                            {{ $setup->template->name }}
                        @else
                            <span class="badge badge-warning" title="The template this setup pointed to no longer exists. Edit the setup and pick another.">
                                <i class="fas fa-exclamation-triangle mr-1"></i> Template missing
                            </span>
                        @endif
                    </td>
                    <td class="align-middle">
                        {{-- ▼▼▼ THIS SECTION IS UPDATED ▼▼▼ --}}
                        @foreach($setup->exams as $exam)
                            <span class="badge badge-info shadow-sm mr-1 mb-1">
                                <i class="fas fa-percentage mr-1"></i> {{ $exam->name }} ({{ (float)$exam->pivot->weightage }}%)
                            </span>
                        @endforeach
                    </td>
                    <td class="align-middle text-center">
                        @if($setup->is_published)
                            <span class="badge badge-success shadow-sm px-2 py-1"><i class="fas fa-eye mr-1"></i> Published</span>
                        @else
                            <span class="badge badge-secondary shadow-sm px-2 py-1"><i class="fas fa-eye-slash mr-1"></i> Hidden</span>
                        @endif
                    </td>
                    <td class="align-middle text-center">
                        <a href="{{ route('school.report-card-setups.edit', $setup) }}" class="btn btn-sm btn-info shadow-sm mb-1"><i class="fas fa-edit"></i></a>
                        
                        @if($setup->is_published)
                            <form action="{{ route('school.report-card-setups.unpublish', $setup) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-warning shadow-sm mb-1" title="Hide from Parent App"><i class="fas fa-eye-slash"></i></button>
                            </form>
                        @else
                            <form action="{{ route('school.report-card-setups.publish', $setup) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success shadow-sm mb-1" title="Publish to Parent App"><i class="fas fa-upload"></i></button>
                            </form>
                        @endif

                        <form action="{{ route('school.report-card-setups.destroy', $setup) }}" method="POST" class="d-inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger shadow-sm mb-1" title="Delete Configuration" onclick="return confirm('WARNING: Are you sure you want to delete this configuration? Automatically published PDFs on parent apps will disappear.')"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-4 text-muted"><i class="fas fa-file-pdf fa-2x mb-3 d-block mx-auto text-light"></i> No report card configurations found. Let's build your first one!</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Extra Large Documentation Modal -->
<div class="modal fade" id="guideModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content shadow-lg border-0">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-layer-group text-info mr-2"></i> Mastering Report Card Setups</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body bg-light p-4">
        
        <div class="alert alert-info shadow-sm mb-4 border-info">
            <h6 class="font-weight-bold mb-1"><i class="fas fa-lightbulb mr-2"></i> The core concept: Exams vs. Report Cards</h6>
            <p class="mb-0 text-dark">Entering marks into an 'Exam' merely saves raw data. A <strong>Report Card Setup</strong> is the actual printing engine. It tells the system <em>how</em> to calculate those marks, what design to use, and when to show it to parents.</p>
        </div>
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="card border-primary shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-primary border-bottom pb-2"><i class="fas fa-balance-scale mr-2"></i> The Weightage Engine (Combining Exams)</h6>
                        <p class="text-sm mb-3 text-dark">You are not restricted to generating a report for just a single exam! You can combine multiple historical exams together to formulate a final grade.</p>
                        <div class="bg-light p-2 rounded border">
                            <i class="fas fa-code-branch text-muted mr-1"></i> <strong>Example Architecture:</strong>
                            <ul class="text-sm text-muted mb-0 pl-3 mt-1">
                                <li>Term 1 Exam: <strong>[50% Weightage]</strong></li>
                                <li>Term 2 Exam: <strong>[50% Weightage]</strong></li>
                            </ul>
                            <small class="d-block mt-2 text-primary font-weight-bold">Result = 100% Final Yearly Score calculated automatically.</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 mb-3">
                <div class="card border-success shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-success border-bottom pb-2"><i class="fas fa-mobile-alt mr-2"></i> The "Publish" Mechanics</h6>
                        <p class="text-sm mb-3 text-dark">By default, every setup you create is hidden (Unpublished). This is a safety feature.</p>
                        <ul class="text-sm text-muted pl-3 mb-0">
                            <li class="mb-2"><strong>Unpublished:</strong> Allows you, the admin, to generate and review the PDFs internally to ensure the math is flawless.</li>
                            <li><strong>Published:</strong> Instantly pushes the finalized digital Report Card directly into the Student/Parent Mobile App. Unpublishing it pulls it right back down!</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-warning shadow-sm mt-1 mb-0">
            <div class="card-body bg-white">
                <h6 class="font-weight-bold text-warning border-bottom pb-2"><i class="fas fa-palette mr-2"></i> Selecting a Template</h6>
                <p class="text-sm mb-0 text-dark">
                    When you click "Add New Setup", you will be forced to select a <strong>Template</strong>. The template dictates the structural design (portrait vs landscape, layout of tables, graphical analytics) of the final PDF. The platform math dynamically shapes itself to fit whichever aesthetic template you choose.
                </p>
            </div>
        </div>

      </div>
      <div class="modal-footer pb-3 border-top-0 d-flex justify-content-center">
        <button type="button" class="btn btn-secondary btn-lg px-5 shadow-sm" data-dismiss="modal">I Understand</button>
      </div>
    </div>
  </div>
</div>
@stop