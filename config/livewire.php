<?php

/*
| Konfigurasi Livewire yang diubah dari bawaan. Opsi lain tetap memakai nilai bawaan Livewire.
*/
return [
    /*
    | csp_safe: Livewire/Alpine memakai build tanpa eval() / new Function(),
    | sehingga Content-Security-Policy tidak perlu 'unsafe-eval' (xss, browser_security).
    */
    'csp_safe' => env('LIVEWIRE_CSP_SAFE', true),
];
