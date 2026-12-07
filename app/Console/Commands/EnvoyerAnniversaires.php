<?php

namespace App\Console\Commands;

use App\Models\AnniversaireEnvoi;
use App\Models\Personnel;
use App\Notifications\AnniversaireNotification;
use Illuminate\Console\Command;
use App\Services\SmsService;

class EnvoyerAnniversaires extends Command
{
    protected $signature = 'anniversaires:envoyer';
    protected $description = "Envoie un message de joyeux anniversaire aux employés dont c'est le jour, aujourd'hui";

    public function handle(): int
    {
        $aujourdHui = now();

        $dejaEnvoyes = AnniversaireEnvoi::whereDate('date', $aujourdHui->toDateString())
            ->pluck('personnel_id');

        $personnels = Personnel::query()
            ->where('is_active', true)
            ->whereNotNull('date_naissance')
            ->whereNotNull('user_id')
            ->whereNotIn('id', $dejaEnvoyes)
            ->whereHas('entreprise', fn ($q) => $q->where('is_active', true))
            ->whereMonth('date_naissance', $aujourdHui->month)
            ->whereDay('date_naissance', $aujourdHui->day)
            ->with('user')
            ->get();

        $smsActif = app(SmsService::class)->isEnabled();
        $envoyes = 0;

        foreach ($personnels as $personnel) {
            if (!$personnel->user) {
                continue;
            }

            AnniversaireEnvoi::create([
                'entreprise_id' => $personnel->entreprise_id,
                'personnel_id' => $personnel->id,
                'date' => $aujourdHui->toDateString(),
                'sms_tente' => $smsActif && (bool) $personnel->telephone,
            ]);

            $personnel->user->notify(new AnniversaireNotification($personnel));
            $envoyes++;
        }

        $this->info("{$envoyes} message(s) d'anniversaire envoyé(s).");

        return self::SUCCESS;
    }
}
