<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Predefined Units of Measurement
    |--------------------------------------------------------------------------
    | Shown in item forms as a dropdown. "Other" lets the user type a custom
    | unit which is stored verbatim on the item.
    */
    'units' => [
        'pcs'    => 'Pieces (pcs)',
        'box'    => 'Box',
        'pkt'    => 'Packet',
        'set'    => 'Set',
        'pair'   => 'Pair',
        'dozen'  => 'Dozen',
        'ream'   => 'Ream',
        'kg'     => 'Kilogram (kg)',
        'gram'   => 'Gram (g)',
        'litre'  => 'Litre (L)',
        'ml'     => 'Millilitre (ml)',
        'metre'  => 'Metre (m)',
        'roll'   => 'Roll',
        'bottle' => 'Bottle',
        'unit'   => 'Unit',
    ],

    /*
    | Number of days ahead used by the dashboard "Expiring Soon" widget.
    */
    'expiry_window_days' => 30,
];
