<?php

namespace App\Console\Commands;

use App\Models\Member;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InviteMember extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'member:invite
        {name : Nome}
        {surname : Cognome}
        {email : Indirizzo email}
        {--admin : Rende il membro amministratore}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Invita un nuovo membro: crea il suo account e genera il link di attivazione';

    public function handle(): int
    {
        $inviteCode = Str::random(40);

        $member = Member::create([
            'name' => $this->argument('name'),
            'surname' => $this->argument('surname'),
            'email' => $this->argument('email'),
            'password' => Hash::make(Str::random(32)),
            'invite_code' => $inviteCode,
            'invite_code_expiry' => now()->addDays(7),
            'is_admin' => $this->option('admin'),
        ]);

        $url = route('activation.create', ['code' => $inviteCode]);

        $this->info("Membro creato: {$member->name} {$member->surname} <{$member->email}>");
        $this->line("Link di attivazione (valido 7 giorni): {$url}");

        return self::SUCCESS;
    }
}
