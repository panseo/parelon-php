<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Coda FIFO
    |--------------------------------------------------------------------------
    |
    | Numero massimo di issue in stato "active" (cioè non in coda)
    | contemporaneamente per ciascuna area.
    |
    */

    'max_concurrent_issues_per_area' => (int) env('PARELON_MAX_CONCURRENT_ISSUES', 14),

    /*
    |--------------------------------------------------------------------------
    | Durata delle fasi
    |--------------------------------------------------------------------------
    |
    | Giorni che ciascuna fase resta aperta prima che il comando
    | `parelon:advance-issues` la faccia avanzare.
    |
    */

    'phase_days' => [
        'admission' => (int) env('PARELON_ADMISSION_DAYS', 7),
        'discussion' => (int) env('PARELON_DISCUSSION_DAYS', 14),
        'voting' => (int) env('PARELON_VOTING_DAYS', 7),
        'ballottaggio' => (int) env('PARELON_BALLOTTAGGIO_DAYS', 7),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate limiting
    |--------------------------------------------------------------------------
    |
    | Limiti per membro, verificati con query COUNT al momento della
    | creazione — nessuna tabella di contatori dedicata.
    |
    */

    'rate_limits' => [
        'issues_per_area_per_week' => 1,
        'initiatives_per_issue_per_week' => 1,
        'amendments_per_initiative_per_week' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sicurezza (Fase 10)
    |--------------------------------------------------------------------------
    |
    | Blocco temporaneo dell'account dopo troppi tentativi di accesso
    | falliti, tracciato sulla riga del membro (oltre al throttling per
    | IP già fornito da Breeze).
    |
    */

    'security' => [
        'max_failed_logins' => (int) env('PARELON_MAX_FAILED_LOGINS', 5),
        'lockout_minutes' => (int) env('PARELON_LOCKOUT_MINUTES', 15),
    ],

];
