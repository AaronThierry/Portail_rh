<?php

namespace App\Http\Controllers;

use App\Models\ListeContact;
use App\Models\Personnel;
use App\Models\SmsEnvoi;
use App\Services\SmsBroadcastService;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SmsAdminController extends Controller
{
    public function index(SmsService $sms)
    {
        $entrepriseId = Auth::user()->entreprise_id;

        $destinataires = Personnel::query()
            ->where('is_active', true)
            ->whereNotNull('telephone')
            ->when($entrepriseId, fn ($q) => $q->where('entreprise_id', $entrepriseId))
            ->orderBy('nom')
            ->get();

        $listesContacts = ListeContact::query()
            ->when($entrepriseId, fn ($q) => $q->where('entreprise_id', $entrepriseId))
            ->withCount('membres')
            ->orderBy('nom')
            ->get();

        $historique = SmsEnvoi::query()
            ->when($entrepriseId, fn ($q) => $q->where('entreprise_id', $entrepriseId))
            ->with(['personnel', 'envoyePar'])
            ->latest()
            ->paginate(20);

        $solde = $sms->getBalance();

        return view('admin.sms.index', [
            'destinataires' => $destinataires,
            'listesContacts' => $listesContacts,
            'historique' => $historique,
            'solde' => $solde,
            'provider' => $sms->getProvider(),
            'smsActif' => $sms->isEnabled(),
        ]);
    }

    public function send(Request $request, SmsBroadcastService $broadcast)
    {
        $entrepriseId = Auth::user()->entreprise_id;

        $data = $request->validate([
            'message' => ['required', 'string', 'max:459'],
            'mode' => ['required', 'in:tous,selection,liste'],
            'personnel_ids' => ['required_if:mode,selection', 'array'],
            'personnel_ids.*' => ['integer'],
            'liste_contact_id' => ['required_if:mode,liste', 'nullable', 'integer'],
        ]);

        $personnels = $broadcast->resoudreDestinataires(
            $entrepriseId,
            $data['mode'],
            $data['personnel_ids'] ?? [],
            $data['liste_contact_id'] ?? null,
        );

        if ($personnels->isEmpty()) {
            return back()->withErrors(['personnel_ids' => 'Aucun destinataire valide trouvé.']);
        }

        $resultat = $broadcast->envoyer($personnels, $data['message'], null, Auth::id());

        return back()->with('success', "{$resultat['envoyes']}/{$resultat['total']} SMS envoyé(s) avec succès.");
    }
}
