<?php

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Models\SmsEnvoi;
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

        $historique = SmsEnvoi::query()
            ->when($entrepriseId, fn ($q) => $q->where('entreprise_id', $entrepriseId))
            ->with(['personnel', 'envoyePar'])
            ->latest()
            ->paginate(20);

        $solde = $sms->getBalance();

        return view('admin.sms.index', [
            'destinataires' => $destinataires,
            'historique' => $historique,
            'solde' => $solde,
            'provider' => $sms->getProvider(),
            'smsActif' => $sms->isEnabled(),
        ]);
    }

    public function send(Request $request, SmsService $sms)
    {
        $entrepriseId = Auth::user()->entreprise_id;

        $data = $request->validate([
            'message' => ['required', 'string', 'max:459'],
            'mode' => ['required', 'in:tous,selection'],
            'personnel_ids' => ['required_if:mode,selection', 'array'],
            'personnel_ids.*' => ['integer'],
        ]);

        $personnelsQuery = Personnel::query()
            ->where('is_active', true)
            ->whereNotNull('telephone')
            ->when($entrepriseId, fn ($q) => $q->where('entreprise_id', $entrepriseId));

        if ($data['mode'] === 'selection') {
            $personnelsQuery->whereIn('id', $data['personnel_ids'] ?? []);
        }

        $personnels = $personnelsQuery->get();

        if ($personnels->isEmpty()) {
            return back()->withErrors(['personnel_ids' => 'Aucun destinataire valide trouvé.']);
        }

        $envoyes = 0;
        foreach ($personnels as $personnel) {
            $ok = $sms->sendToPersonnel($personnel, $data['message']);

            SmsEnvoi::create([
                'entreprise_id' => $personnel->entreprise_id,
                'personnel_id' => $personnel->id,
                'telephone' => $personnel->telephone_code_pays . $personnel->telephone,
                'message' => $data['message'],
                'statut' => $ok ? 'ok' : 'erreur',
                'erreur' => $ok ? null : "Échec de l'envoi — voir les logs de l'application",
                'envoye_par_id' => Auth::id(),
            ]);

            if ($ok) {
                $envoyes++;
            }
        }

        return back()->with('success', "{$envoyes}/{$personnels->count()} SMS envoyé(s) avec succès.");
    }
}
