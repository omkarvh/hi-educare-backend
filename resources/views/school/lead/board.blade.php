@extends('adminlte::page')

@section('title', 'Lead Pipeline')

@section('content')
    @include('school.lead.partials.header', ['activeTab' => 'board'])
    @include('school.partials._alerts')

    @can('lead.enquiry.manage')
        <div class="d-flex justify-content-end mb-2">
            <button type="button" class="btn tpl-btn-primary btn-sm" data-toggle="modal" data-target="#newLeadModal"><i class="fas fa-plus mr-1"></i> New Lead</button>
        </div>
    @endcan

    <style>
        .kanban { display: flex; gap: 14px; overflow-x: auto; padding-bottom: 14px; -webkit-overflow-scrolling: touch; }
        .kanban-col { flex: 0 0 300px; max-width: 300px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; display: flex; flex-direction: column; max-height: calc(100vh - 230px); }
        .kanban-col.drag-over { border-color: #4f46e5; box-shadow: 0 0 0 2px rgba(79,70,229,.15); }
        .kanban-col-head { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; background: #f8fafc; border-radius: 10px 10px 0 0; }
        .kanban-col-title { font-weight: 600; font-size: .85rem; color: #0f172a; display: flex; align-items: center; gap: 8px; }
        .kanban-dot { width: 10px; height: 10px; border-radius: 50%; flex: 0 0 10px; }
        .kanban-count { background: #e2e8f0; color: #475569; border-radius: 20px; padding: 1px 9px; font-size: .72rem; font-weight: 600; }
        .kanban-body { padding: 10px; overflow-y: auto; flex: 1 1 auto; min-height: 60px; }
        .lead-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 11px 12px; margin-bottom: 9px; cursor: grab; box-shadow: 0 1px 2px rgba(16,24,40,.04); transition: box-shadow .15s, transform .05s; }
        .lead-card:hover { box-shadow: 0 4px 10px rgba(16,24,40,.10); }
        .lead-card.dragging { opacity: .5; }
        .lead-card-name { font-weight: 600; color: #0f172a; font-size: .9rem; text-decoration: none; }
        .lead-card-name:hover { color: #4f46e5; }
        .lead-card-meta { color: #64748b; font-size: .76rem; margin-top: 3px; display: flex; flex-wrap: wrap; gap: 4px 10px; }
        .lead-badge { display: inline-block; font-size: .68rem; font-weight: 600; padding: 1px 7px; border-radius: 20px; background: #eef2ff; color: #4f46e5; }
        .lead-badge.task { background: #fef3c7; color: #b45309; }
        .kanban-empty { color: #94a3b8; font-size: .78rem; text-align: center; padding: 18px 6px; }
    </style>

    <div class="kanban" id="kanban">
        @foreach($stages as $stage)
            @php($cards = $byStage[$stage->id] ?? collect())
            <div class="kanban-col" data-stage-id="{{ $stage->id }}">
                <div class="kanban-col-head">
                    <span class="kanban-col-title">
                        <span class="kanban-dot" style="background: {{ $stage->color ?? '#64748b' }}"></span>
                        {{ $stage->name }}
                    </span>
                    <span class="kanban-count">{{ $cards->count() }}</span>
                </div>
                <div class="kanban-body" data-stage-id="{{ $stage->id }}">
                    @forelse($cards as $lead)
                        <div class="lead-card" draggable="true" data-lead-id="{{ $lead->id }}">
                            <a href="{{ route('school.leads.show', $lead->id) }}" class="lead-card-name">{{ $lead->student_name ?: 'Unnamed lead' }}</a>
                            <div class="lead-card-meta">
                                @if($lead->schoolClass)<span><i class="fas fa-chalkboard mr-1"></i>{{ $lead->schoolClass->name ?? $lead->class_name }}</span>
                                @elseif($lead->class_name)<span><i class="fas fa-chalkboard mr-1"></i>{{ $lead->class_name }}</span>@endif
                                @if($lead->phone)<span><i class="fas fa-phone mr-1"></i>{{ $lead->phone }}</span>@endif
                            </div>
                            <div class="lead-card-meta">
                                @if($lead->leadSource)<span class="lead-badge">{{ $lead->leadSource->name }}</span>@endif
                                @if($lead->open_tasks_count > 0)<span class="lead-badge task"><i class="fas fa-bell mr-1"></i>{{ $lead->open_tasks_count }} task{{ $lead->open_tasks_count > 1 ? 's' : '' }}</span>@endif
                                @if($lead->converted_student_id)<span class="lead-badge" style="background:#dcfce7;color:#15803d"><i class="fas fa-check mr-1"></i>Enrolled</span>@endif
                            </div>
                        </div>
                    @empty
                        <div class="kanban-empty">No leads</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    @can('lead.enquiry.manage')
        @include('school.lead.partials.create-modal')
    @endcan
@stop

@section('js')
@if($errors->any())
<script>document.addEventListener('DOMContentLoaded', function () { if (window.jQuery) $('#newLeadModal').modal('show'); });</script>
@endif
<script>
(function () {
    const token = '{{ csrf_token() }}';
    const moveUrlTpl = '{{ url('school/leads/board') }}'; // + /{id}/move
    let dragged = null;

    document.querySelectorAll('.lead-card').forEach(card => {
        card.addEventListener('dragstart', e => {
            dragged = card;
            card.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
        });
        card.addEventListener('dragend', () => {
            card.classList.remove('dragging');
            dragged = null;
        });
    });

    document.querySelectorAll('.kanban-col').forEach(col => {
        const body = col.querySelector('.kanban-body');
        col.addEventListener('dragover', e => { e.preventDefault(); col.classList.add('drag-over'); });
        col.addEventListener('dragleave', () => col.classList.remove('drag-over'));
        col.addEventListener('drop', e => {
            e.preventDefault();
            col.classList.remove('drag-over');
            if (!dragged) return;

            const leadId = dragged.dataset.leadId;
            const stageId = col.dataset.stageId;
            const fromBody = dragged.parentElement;
            if (fromBody === body) return;

            const emptyMsg = body.querySelector('.kanban-empty');
            if (emptyMsg) emptyMsg.remove();
            body.prepend(dragged);
            updateCounts();

            fetch(`${moveUrlTpl}/${leadId}/move`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ stage_id: stageId })
            }).then(r => {
                if (!r.ok) throw new Error('move failed');
            }).catch(() => {
                // Roll back on failure.
                fromBody.appendChild(dragged);
                updateCounts();
                alert('Could not move the lead. Please refresh and try again.');
            });
        });
    });

    function updateCounts() {
        document.querySelectorAll('.kanban-col').forEach(col => {
            const n = col.querySelectorAll('.lead-card').length;
            col.querySelector('.kanban-count').textContent = n;
            const body = col.querySelector('.kanban-body');
            if (n === 0 && !body.querySelector('.kanban-empty')) {
                const d = document.createElement('div');
                d.className = 'kanban-empty';
                d.textContent = 'No leads';
                body.appendChild(d);
            }
        });
    }
})();
</script>
@stop
