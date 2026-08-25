{{--
    ID Cards module header — title + tab bar, shared by every page in the module.
    Expects $activeTab: students | staff | designs
--}}
<style>
    .idc-title-area { margin-bottom: 18px; }
    .idc-title-area h3 { font-weight: 700; color: var(--tpl-text); font-size: 1.5rem; margin-bottom: 2px; }
    .idc-title-area p { color: var(--tpl-text-3); font-size: .9rem; margin-bottom: 0; }
    .idc-tabs {
        display: flex; flex-wrap: wrap; align-items: stretch; gap: 0 20px;
        border-bottom: 1px solid var(--tpl-border); margin-bottom: 22px;
    }
    .idc-tab {
        padding: 10px 4px; color: var(--tpl-text-3); font-weight: 500; font-size: .9rem;
        text-decoration: none; position: relative; display: flex; align-items: center; white-space: nowrap;
    }
    .idc-tab:hover { color: var(--tpl-primary); text-decoration: none; }
    .idc-tab.active { color: var(--tpl-primary); font-weight: 600; }
    .idc-tab.active::after {
        content: ''; position: absolute; bottom: -1px; left: 0; right: 0;
        height: 2px; background-color: var(--tpl-primary);
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="idc-title-area">
        <h3><i class="fas fa-id-card mr-2" style="color: var(--tpl-primary);"></i>ID Cards</h3>
        <p>Print student and staff identity cards — pick people, pick a design, print the sheet.</p>
    </div>
    <div>
        @can('certificates.template.manage')
        <a href="{{ route('school.certificate-templates.create', ['category' => 'id_card']) }}" class="btn tpl-btn-primary">
            <i class="fas fa-plus mr-1"></i> <span class="d-none d-md-inline">New Card Design</span>
        </a>
        @endcan
    </div>
</div>

<div class="idc-tabs">
    @can('certificates.generate.manage')
    <a href="{{ route('school.id-cards.students') }}" class="idc-tab {{ ($activeTab ?? '') === 'students' ? 'active' : '' }}">
        <i class="fas fa-user-graduate mr-1"></i> Student ID Cards
    </a>
    @endcan
    @can('hr.staff.manage')
    <a href="{{ route('school.id-cards.staff') }}" class="idc-tab {{ ($activeTab ?? '') === 'staff' ? 'active' : '' }}">
        <i class="fas fa-id-badge mr-1"></i> Staff ID Cards
    </a>
    @endcan
    @can('certificates.template.manage')
    <a href="{{ route('school.id-cards.designs') }}" class="idc-tab {{ ($activeTab ?? '') === 'designs' ? 'active' : '' }}">
        <i class="fas fa-palette mr-1"></i> Card Designs
    </a>
    @endcan
</div>
