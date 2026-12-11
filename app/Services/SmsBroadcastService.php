<?php

namespace App\Services;

use App\Models\Personnel;
use App\Models\SmsEnvoi;
use Illuminate\Database\Eloquent\Collection;

/**
 * Orchestre l'envoi d'un SMS à un groupe de personnel (tous les employés,
 * une sélection manuelle, ou une liste de contacts) et journalise chaque
 * envoi dans sms_envois. Utilisé par SmsAdminController (SMS libre) et
 * EvenementAdminController (SMS lié à un événement).
 */
class SmsBroadcastService
{
    public function __construct(protected SmsService $sms)
    {
    }

    public function resoudreDestinataires(?int $entrepriseId, string $mode, array $personnelIds = [], ?int $listeContactId = null): Collection
    {
        $query = Personnel::query()
            ->where('is_active', true)
            ->whereNotNull('telephone')
            ->when($entrepriseId, fn ($q) => $q->where('entreprise_id', $entrepriseId));

        if ($mode === 'selection') {
            $query->whereIn('id', $personnelIds);
        } elseif ($mode === 'liste') {
            $query->whereHas('listesContacts', fn ($q) => $q->where('listes_contacts.id', $listeContactId));
        }

        return $query->get();
    }

    public function envoyer(Collection $personnels, string $message, ?int $evenementId, ?int $envoyeParId): array
    {
        $envoyes = 0;

        foreach ($personnels as $personnel) {
            $ok = $this->sms->sendToPersonnel($personnel, $message);

            SmsEnvoi::create([
                'entreprise_id' => $personnel->entreprise_id,
                'personnel_id' => $personnel->id,
                'evenement_id' => $evenementId,
                'telephone' => $personnel->telephone_code_pays . $personnel->telephone,
                'message' => $message,
                'statut' => $ok ? 'ok' : 'erreur',
                'erreur' => $ok ? null : "Échec de l'envoi — voir les logs de l'application",
                'envoye_par_id' => $envoyeParId,
            ]);

            if ($ok) {
                $envoyes++;
            }
        }

        return ['envoyes' => $envoyes, 'total' => $personnels->count()];
    }
}
