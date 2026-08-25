@extends('adminlte::page')

@section('title', 'Lead Management Guide')

@section('content')
    @include('school.lead.partials.header', ['activeTab' => 'guide'])

    <div class="row">
        <div class="col-lg-8">
            <div class="mb-3">@include('school.lead.partials.flow-diagram')</div>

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

                    <h6 style="font-weight:700" class="mt-4">4. Fill the application as you go</h6>
                    <p class="text-muted" style="font-size:.88rem">The <strong>Application</strong> tab on a lead holds everything an admission needs — date of birth, gender, parents, address, health, previous school. Save it section by section as you learn it; partial answers are fine. Anything the enquiry already captured (name, parent, mobile number, email) counts as filled in, so you never re-type it.</p>
                    <p class="text-muted" style="font-size:.88rem">The <strong>readiness meter</strong> shows what is still missing before this child can be admitted. The lead list has a <em>Ready to admit</em> filter so you can work that queue directly.</p>
                    <p class="text-muted" style="font-size:.88rem">Better still, <strong>ask the parent to fill it in</strong> — one click on the Application tab sends them a link to a self-service page where they complete their own details and upload their documents. No login: they enter their application number and the mobile number they applied with. Choose which fields they see under <strong>Sources &amp; Stages</strong>.</p>

                    <h6 style="font-weight:700" class="mt-4">5. Admit</h6>
                    <p class="text-muted" style="font-size:.88rem">Once the application is complete, <strong>Quick Admit</strong> creates the student, the parent login and the class enrolment after you confirm just three things — admission number, roll number and @term('section'). Verified documents and the applicant's photo are carried across automatically.</p>
                    <p class="text-muted" style="font-size:.88rem">Not ready, or something needs changing? <strong>Convert to Student</strong> opens the full admission form, pre-filled from the lead. Either way the lead is marked as won and linked to the new student — you can admit from any stage, and admitting is what closes the funnel.</p>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card tpl-card">
                <div class="card-body">
                    <h6 style="font-weight:700" class="mb-3"><i class="fas fa-cog mr-1" style="color:#4f46e5"></i> Customise it</h6>
                    <p class="text-muted" style="font-size:.85rem">Under <strong>Sources &amp; Stages</strong> you can rename, recolour and reorder pipeline stages, and manage the list of lead sources — no developer needed.</p>
                    <p class="text-muted" style="font-size:.85rem">Each stage has a fixed <em>kind</em> that tells the system what it means — for example, admitting a student always moves the lead to your <em>Won</em> stage, whatever you have named it — so your naming never breaks the automation.</p>
                    @can('lead.settings.manage')
                    <a href="{{ route('school.leads.settings.index') }}" class="btn tpl-btn-primary btn-sm btn-block"><i class="fas fa-sliders-h mr-1"></i> Open settings</a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@stop
