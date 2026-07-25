@php
    $map = [
        'draft'             => ['secondary', 'Draft'],
        'pending_hod'       => ['info',      'Pending HOD'],
        'pending_principal' => ['primary',   'Pending Principal'],
        'approved'          => ['success',   'Approved'],
        'rejected'          => ['danger',    'Needs revision'],
    ];
    [$color, $label] = $map[$status] ?? ['secondary', ucfirst($status)];
@endphp
<span class="badge badge-{{ $color }}">{{ $label }}</span>
