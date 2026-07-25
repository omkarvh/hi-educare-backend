@extends('adminlte::page')

@section('title', 'Lead Management Guide')

@section('content')
    @include('school.lead.partials.header', ['activeTab' => 'guide'])

    <div class="row">
        <div class="col-lg-8">
            <div class="card tpl-card">
                <div class="card-body">
                    <h5 style="font-weight:700" class="mb-3">How Lead Management works</h5>
                    <p class="text-muted" style="font-size:.9rem">Every admission enquiry — from walk-ins, your website, or the public application form — becomes a <strong>lead</strong>. You work it through a configurable pipeline and, when it's won, convert it into a real student in one click.</p>

                    <h6 style="font-weight:700" class="mt-4">1. Leads arrive automatically</h6>
                    <p class="text-muted" style="font-size:.88rem">Enquiries logged at the front desk, submitted on your website, or sent through the online application form all land here as leads on the first pipeline stage.</p>

                    <h6 style="font-weight:700" class="mt-4">2. Work the pipeline board</h6>
                    <p class="text-muted" style="font-size:.88rem">The <strong>Pipeline Board</strong> shows every lead as a card in its current stage. Drag a card to move it forward — New Enquiry → Contacted → Application → Documents → Entrance Test → Counselling → Offer → Enrolled. Each move is recorded on the lead's timeline.</p>

                    <h6 style="font-weight:700" class="mt-4">3. Log every interaction</h6>
                    <p class="text-muted" style="font-size:.88rem">Open a lead to see its full <strong>activity timeline</strong>. Log calls, WhatsApp messages, visits and notes, and schedule follow-up tasks with a due date so nothing slips.</p>

                    <h6 style="font-weight:700" class="mt-4">4. Convert the winner <span class="badge badge-secondary">coming next</span></h6>
                    <p class="text-muted" style="font-size:.88rem">When a lead reaches the <em>Enrolled</em> stage, a one-click <strong>Convert to Student</strong> action will create the student record, parent login and class enrolment — carrying over everything already captured. (Being built in the next phase.)</p>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card tpl-card">
                <div class="card-body">
                    <h6 style="font-weight:700" class="mb-3"><i class="fas fa-cog mr-1" style="color:#4f46e5"></i> Customise it</h6>
                    <p class="text-muted" style="font-size:.85rem">Under <strong>Sources &amp; Stages</strong> you can rename, recolour and reorder pipeline stages, and manage the list of lead sources — no developer needed.</p>
                    <p class="text-muted" style="font-size:.85rem">Each stage has a fixed <em>kind</em> that tells the system what it means (for example, the <em>Won</em> kind is what unlocks student conversion), so your naming never breaks the automation.</p>
                    @can('lead.settings.manage')
                    <a href="{{ route('school.leads.settings.index') }}" class="btn tpl-btn-primary btn-sm btn-block"><i class="fas fa-sliders-h mr-1"></i> Open settings</a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@stop
