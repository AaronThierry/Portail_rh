<?php

namespace App\Http\Controllers;

use App\Models\ListeContact;
use App\Models\Personnel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ListeContactAdminController extends Controller
{
    public function index()
    {
        $entrepriseId = Auth::user()->entreprise_id;

        $listes = ListeContact::query()
            ->when($entrepriseId, fn ($q) => $q->where('entreprise_id', $entrepriseId))
            ->with('membres')
            ->orderBy('nom')
            ->get();

        $personnels = Personnel::query()
            ->where('is_active', true)
            ->when($entrepriseId, fn ($q) => $q->where('entreprise_id', $entrepriseId))
            ->orderBy('nom')
            ->get();

        return view('admin.listes-contacts.index', compact('listes', 'personnels'));
    }

    public function store(Request $request)
    {
        $data = $this->validerDonnees($request);

        $liste = ListeContact::create([
            'entreprise_id' => Auth::user()->entreprise_id,
            'nom' => $data['nom'],
            'description' => $data['description'] ?? null,
            'created_by' => Auth::id(),
        ]);

        $liste->membres()->sync($data['personnel_ids'] ?? []);

        return back()->with('success', 'Liste de contacts créée.');
    }

    public function update(Request $request, ListeContact $liste)
    {
        $this->verifierPerimetre($liste);

        $data = $this->validerDonnees($request);

        $liste->update([
            'nom' => $data['nom'],
            'description' => $data['description'] ?? null,
        ]);

        $liste->membres()->sync($data['personnel_ids'] ?? []);

        return back()->with('success', 'Liste de contacts mise à jour.');
    }

    public function destroy(ListeContact $liste)
    {
        $this->verifierPerimetre($liste);

        $liste->delete();

        return back()->with('success', 'Liste de contacts supprimée.');
    }

    protected function validerDonnees(Request $request): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'personnel_ids' => ['nullable', 'array'],
            'personnel_ids.*' => ['integer'],
        ]);
    }

    protected function verifierPerimetre(ListeContact $liste): void
    {
        $entrepriseId = Auth::user()->entreprise_id;
        if ($entrepriseId && (int) $liste->entreprise_id !== (int) $entrepriseId) {
            abort(403);
        }
    }
}
