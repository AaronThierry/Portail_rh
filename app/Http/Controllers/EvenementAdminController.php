<?php

namespace App\Http\Controllers;

use App\Models\Evenement;
use App\Models\ListeContact;
use App\Models\Personnel;
use App\Services\SmsBroadcastService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EvenementAdminController extends Controller
{
    public function index()
    {
        $entrepriseId = Auth::user()->entreprise_id;

        $base = Evenement::query()
            ->when($entrepriseId, fn ($q) => $q->where('entreprise_id', $entrepriseId))
            ->withCount('smsEnvois');

        $aVenir = (clone $base)
            ->where('date_debut', '>=', now()->startOfDay())
            ->orderBy('date_debut')
            ->get();

        $passes = (clone $base)
            ->where('date_debut', '<', now()->startOfDay())
            ->orderByDesc('date_debut')
            ->paginate(15);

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

        return view('admin.evenements.index', compact('aVenir', 'passes', 'destinataires', 'listesContacts'));
    }

    public function store(Request $request)
    {
        $data = $this->validerDonnees($request);
        $data['entreprise_id'] = Auth::user()->entreprise_id;
        $data['created_by'] = Auth::id();

        Evenement::create($data);

        return back()->with('success', 'Événement créé.');
    }

    public function update(Request $request, Evenement $evenement)
    {
        $this->verifierPerimetre($evenement);

        $evenement->update($this->validerDonnees($request));

        return back()->with('success', 'Événement mis à jour.');
    }

    public function destroy(Evenement $evenement)
    {
        $this->verifierPerimetre($evenement);

        $evenement->delete();

        return back()->with('success', 'Événement supprimé.');
    }

    public function sendSms(Request $request, Evenement $evenement, SmsBroadcastService $broadcast)
    {
        $this->verifierPerimetre($evenement);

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

        $resultat = $broadcast->envoyer($personnels, $data['message'], $evenement->id, Auth::id());

        return back()->with('success', "{$resultat['envoyes']}/{$resultat['total']} SMS envoyé(s) pour « {$evenement->titre} ».");
    }

    protected function validerDonnees(Request $request): array
    {
        return $request->validate([
            'titre' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'lieu' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:50'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
        ]);
    }

    protected function verifierPerimetre(Evenement $evenement): void
    {
        $entrepriseId = Auth::user()->entreprise_id;
        if ($entrepriseId && (int) $evenement->entreprise_id !== (int) $entrepriseId) {
            abort(403);
        }
    }
}
