@extends('adminlte::page')
@section('title', 'Broadcast History')

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0">Broadcast History</h3>
        <small class="text-muted">{{ $showAll ? 'All sessions' : 'This session' }} &mdash; messages sent to parents and staff</small>
    </div>
    <div class="d-flex flex-wrap" style="gap:8px;">
        @if($showAll)
            <a href="{{ route('school.communicate.broadcast.index') }}" class="btn tpl-btn-ghost">
                <i class="fas fa-filter mr-1"></i> This session only
            </a>
        @else
            <a href="{{ route('school.communicate.broadcast.index', ['session' => 'all']) }}" class="btn tpl-btn-ghost">
                <i class="fas fa-layer-group mr-1"></i> View all sessions
            </a>
        @endif
        <a href="{{ route('school.communicate.broadcast.create') }}" class="btn tpl-btn-primary">
            <i class="fas fa-plus mr-1"></i> Compose New Broadcast
        </a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@php
    // Icon + label per delivery channel, so the list stays in step with the composer.
    $channelMeta = [
        'mail'     => ['fas fa-envelope', 'Email'],
        'sms'      => ['fas fa-sms', 'SMS'],
        'whatsapp' => ['fab fa-whatsapp', 'WhatsApp'],
        'push'     => ['fas fa-bell', 'Push Notification'],
    ];
@endphp

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-paper-plane"></i> Previously Sent Messages</h5>
        <span class="tpl-chip is-muted">{{ number_format($broadcasts->total()) }} {{ Str::plural('broadcast', $broadcasts->total()) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table mb-0">
            <thead>
                <tr>
                    <th class="tpl-td-num">#</th>
                    <th>Date</th>
                    <th>Subject</th>
                    <th>Channels</th>
                    <th>Target</th>
                    <th class="text-center" title="Sent / Delivered / Opened">Analytics (S/D/O)</th>
                    <th>Status</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($broadcasts as $broadcast)
                <tr>
                    <td class="tpl-td-num">{{ $broadcasts->firstItem() + $loop->index }}</td>
                    <td class="text-nowrap">
                        {{ $broadcast->created_at->format('d M, Y') }}
                        <div class="bc-sub">{{ $broadcast->created_at->format('h:i A') }}</div>
                    </td>
                    <td>
                        <div class="bc-subject">{{ $broadcast->subject }}</div>
                        <div class="bc-sub">By {{ $broadcast->sender->name ?? 'N/A' }}</div>
                    </td>
                    <td class="text-nowrap">
                        @foreach($broadcast->channels as $channel)
                            @php $meta = $channelMeta[$channel] ?? ['fas fa-paper-plane', Str::title($channel)]; @endphp
                            <span class="bc-chan" title="{{ $meta[1] }}"><i class="{{ $meta[0] }}"></i></span>
                        @endforeach
                    </td>
                    <td>
                        <span class="tpl-chip is-indigo">
                            {{ Str::title(str_replace('_', ' ', $broadcast->recipient_details['group'] ?? 'Unknown')) }}
                        </span>
                    </td>
                    <td class="text-center text-nowrap">
                        <span class="bc-stat" title="Sent">{{ $broadcast->stats['sent'] }}</span>
                        <span class="bc-sep">/</span>
                        <span class="bc-stat is-ok" title="Delivered">{{ $broadcast->stats['delivered'] }}</span>
                        <span class="bc-sep">/</span>
                        <span class="bc-stat is-open" title="Opened">{{ $broadcast->stats['opened'] }}</span>
                        {{-- failed_count is computed by the controller but was never surfaced. --}}
                        @if(!empty($broadcast->stats['failed']))
                            <span class="tpl-chip is-red ml-2" title="Failed deliveries">{{ $broadcast->stats['failed'] }} failed</span>
                        @endif
                    </td>
                    <td>
                        @if($broadcast->status == 'completed')
                            <span class="tpl-chip is-green">Completed</span>
                        @elseif($broadcast->status == 'pending')
                            <span class="tpl-chip is-amber">Processing…</span>
                        @else
                            <span class="tpl-chip is-muted">{{ ucfirst($broadcast->status) }}</span>
                        @endif
                    </td>
                    <td class="text-right text-nowrap">
                        <button type="button" class="tpl-icon-btn" title="View message"
                                data-toggle="modal" data-target="#viewModal-{{ $broadcast->id }}">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="p-0">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-paper-plane"></i></div>
                            <div class="tpl-empty-title">No broadcasts yet</div>
                            <div class="tpl-empty-sub">Messages you send appear here with their delivery stats.</div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($broadcasts->hasPages())
    <div class="tpl-card-foot justify-content-between">
        <small class="text-muted">
            Showing {{ $broadcasts->firstItem() }}–{{ $broadcasts->lastItem() }} of {{ number_format($broadcasts->total()) }}
        </small>
        {{-- The controller already applied withQueryString() to the paginator. --}}
        <div>{{ $broadcasts->links() }}</div>
    </div>
    @endif
</div>

{{-- Modals live outside the table: a component between <tr>s is invalid markup. --}}
@foreach($broadcasts as $broadcast)
    <x-adminlte-modal id="viewModal-{{ $broadcast->id }}" title="View Message" theme="primary" size="lg">
        <h5><strong>Subject:</strong> {{ $broadcast->subject }}</h5>
        <hr>
        <div>
            {!! $broadcast->body !!}
        </div>
        <x-slot name="footerSlot">
            <x-adminlte-button theme="secondary" label="Close" data-dismiss="modal" />
        </x-slot>
    </x-adminlte-modal>
@endforeach
@stop

@section('css')
<style>
    .bc-subject { font-weight: 600; color: var(--tpl-text); }
    .bc-sub { font-size: 11.5px; color: var(--tpl-text-3); }

    .bc-chan {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 6px;
        background: var(--tpl-primary-soft);
        color: var(--tpl-primary);
        font-size: 12px;
        margin-right: 3px;
    }

    .bc-stat { font-weight: 600; color: var(--tpl-text-2); }
    .bc-stat.is-ok { color: var(--tpl-green); }
    .bc-stat.is-open { color: var(--tpl-amber); }
    .bc-sep { color: var(--tpl-text-muted); margin: 0 2px; }

    .tpl-card-foot .pagination { margin: 0; }
</style>
@stop
