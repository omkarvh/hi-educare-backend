@php
    // Lifecycle status colour map (Student::STATUS_*).
    $map = [
        'active'     => ['Active', 'badge-success'],
        'inactive'   => ['Inactive', 'badge-secondary'],
        'left'       => ['Left', 'badge-danger'],
        'passed_out' => ['Passed Out', 'badge-info'],
    ];
    [$label, $class] = $map[$status] ?? [ucfirst((string) $status ?: 'Unknown'), 'badge-light'];
@endphp
<span class="badge {{ $class }}">{{ $label }}</span>
