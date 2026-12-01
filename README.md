# PARELON (riscrittura PHP)

Riscrittura in Laravel/PostgreSQL di **Parlamento Elettronico Online** (PARELON), la piattaforma di democrazia diretta del gruppo consiliare M5S Lazio, in origine un fork di [LiquidFeedback](https://liquidfeedback.com).

A differenza dell'originale, questo progetto **non usa un sistema di delega**: voto diretto, quorum automatico, maggioranza semplice con ballottaggio. Il piano completo (filosofia, decisioni architetturali, modello dati per fase, roadmap) è nel documento di progetto condiviso con il team.

## Stato

**Fase 1 — Fondamenta** (in corso): progetto Laravel, autenticazione, modello `Member`.

Nessuna registrazione libera: i membri vengono invitati (`php artisan member:invite`) e attivano l'account tramite il link generato.

## Requisiti

- PHP 8.3+, Composer
- PostgreSQL 16+
- Node 18+ (asset build)

## Setup locale

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configura `DB_*` in `.env` per puntare al tuo PostgreSQL locale, poi:

```bash
php artisan migrate
php artisan db:seed   # crea un membro admin di esempio (admin@parelon.test / password)
npm install && npm run build
php artisan serve
```

## Invitare un membro

```bash
php artisan member:invite "Nome" "Cognome" "email@esempio.it" [--admin]
```

Stampa il link di attivazione (valido 7 giorni) da inviare al membro.

## Test

```bash
cp .env.example .env.testing   # poi punta DB_DATABASE a un database di test separato
php artisan test
```

## Qualità del codice

```bash
./vendor/bin/pint
```
