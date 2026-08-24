<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Library Scanner
    |--------------------------------------------------------------------------
    |
    | Auth scanner QR memakai Sanctum Personal Access Token
    | (Authorization: Bearer) dengan ability literal 'admin'.
    | Token diterbitkan via: php artisan scanner:token
    | Middleware: auth:sanctum + scanner.api (EnsureScannerApi) + throttle:scanner-verify
    |
    */

];
