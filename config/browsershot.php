<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Centralized Browsershot Configuration
    |--------------------------------------------------------------------------
    |
    | Defines binary paths for Node, NPM, and Chrome. Used by pdf generation
    | controllers to ensure consistent rendering across all modules.
    |
    */

    'node_path' => env('BROWSERSHOT_NODE_PATH', '/www/server/nodejs/v22.22.2/bin/node'),
    
    'npm_path' => env('BROWSERSHOT_NPM_PATH', '/www/server/nodejs/v22.22.2/bin/npm'),
    
    'chrome_path' => env('BROWSERSHOT_CHROME_PATH', '/root/.cache/puppeteer/chrome-headless-shell/linux-146.0.7680.153/chrome-headless-shell-linux64/chrome-headless-shell'),
];
