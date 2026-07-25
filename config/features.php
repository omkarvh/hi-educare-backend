<?php

/*
|--------------------------------------------------------------------------
| Feature flags
|--------------------------------------------------------------------------
| Kill switches for features that ship dark and are enabled per install.
| Each flag should default to OFF so a deploy is inert until the operator
| explicitly enables it in .env.
*/

return [

    /*
    | Academic session context switcher ("the faucet").
    |
    | When enabled, school-panel users see the effective academic session in
    | the topbar, and users holding the `academics.session.switch` permission
    | can pin the panel to a past/upcoming session (per-user, stored in their
    | own web session — never a global flip of `is_current`).
    |
    | OFF (default): the ApplyAcademicContext middleware no-ops, no UI is
    | rendered, and every session lookup behaves exactly as before.
    */
    'academic_context' => env('FEATURE_ACADEMIC_CONTEXT', false),

];
