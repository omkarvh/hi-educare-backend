@extends('adminlte::page')

@section('title', 'Compliance Packs')

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0"><i class="fas fa-box-open mr-2"></i>Compliance Packs</h3>
            <small class="text-muted">Install the country/board pack for your school. Uninstalling never deletes saved field values.</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.dashboard') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back</a>
        </div>
    </div>

    @if($suggested)
        <div class="tpl-banner d-flex flex-wrap align-items-center mb-3">
            <i class="fas fa-lightbulb mr-2"></i>
            <div class="flex-grow-1">Suggested for your school: <strong>{{ $suggested->label() }}</strong>.</div>
            <form method="POST" action="{{ route('school.compliance.packs.install') }}" class="mb-0">
                @csrf
                <input type="hidden" name="pack_key" value="{{ $suggested->key() }}">
                <input type="hidden" name="primary" value="1">
                <button class="btn tpl-btn-primary btn-sm">Install &amp; make primary</button>
            </form>
        </div>
    @endif

    <div class="tpl-grid-cards">
        @foreach($packs as $key => $pack)
            @php($isInstalled = in_array($key, $installedKeys, true))
            @php($isPrimary = $primaryKey === $key)
            <div class="tpl-card no-hover" @if($isInstalled) style="border-color: var(--tpl-primary-border);" @endif>
                <div class="tpl-card-body d-flex flex-column h-100">
                    <div class="d-flex align-items-center mb-2">
                        <span class="tpl-ico {{ $isPrimary ? 'is-green' : 'is-blue' }} mr-2"><i class="{{ $pack->icon() }}"></i></span>
                        <strong>{{ $pack->label() }}</strong>
                        @if($isPrimary)
                            <span class="tpl-chip is-green ml-auto">Primary</span>
                        @elseif($isInstalled)
                            <span class="tpl-chip is-muted ml-auto">Installed</span>
                        @endif
                    </div>
                    <div class="tpl-card-meta flex-grow-1">{{ $pack->description() }}</div>

                    <div class="mt-3 d-flex flex-wrap" style="gap:.4rem;">
                        @if(!$isInstalled)
                            <form method="POST" action="{{ route('school.compliance.packs.install') }}" class="mb-0">
                                @csrf
                                <input type="hidden" name="pack_key" value="{{ $key }}">
                                <button class="btn tpl-btn-primary btn-sm"><i class="fas fa-plus mr-1"></i>Install</button>
                            </form>
                        @else
                            @unless($isPrimary)
                                <form method="POST" action="{{ route('school.compliance.packs.primary') }}" class="mb-0">
                                    @csrf
                                    <input type="hidden" name="pack_key" value="{{ $key }}">
                                    <button class="btn tpl-btn-ghost btn-sm"><i class="fas fa-star mr-1"></i>Make primary</button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('school.compliance.packs.uninstall') }}" class="mb-0"
                                  onsubmit="return confirm('Uninstall {{ $pack->label() }}? Saved field values are kept.');">
                                @csrf
                                <input type="hidden" name="pack_key" value="{{ $key }}">
                                <button class="btn tpl-btn-ghost btn-sm text-danger"><i class="fas fa-times mr-1"></i>Uninstall</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@stop
