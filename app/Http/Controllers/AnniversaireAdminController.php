<?php

namespace App\Http\Controllers;

use App\Models\AnniversaireEnvoi;
use App\Models\Personnel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnniversaireAdminController extends Controller
{
    public function index()
    {
        $entrepriseId = Auth::user()->entreprise_id;

        $personnelsQuery = Personnel::query()
            ->where('is_active', true)
            ->when($entrepriseId, fn ($q) => $q->where('entreprise_id', $entrepriseId));

        // Numéros du personnel — vérification de validité
        $numeros = (clone $personnelsQuery)
            ->orderBy('nom')
            ->get()
            ->map(function ($p) {
                $chiffres = preg_replace('/[^0-9]/', '', (string) $p->telephone);
                return [
                    'personnel' => $p,
                    'numero_valide' => strlen($chiffres) >= 8 && strlen($chiffres) <= 15,
                ];
            });

        // Prochains anniversaires dans les 30 prochains jours (gère le passage d'année)
        $aujourdHui = now()->startOfDay();
        $prochains = (clone $personnelsQuery)
            ->whereNotNull('date_naissance')
            ->get()
            ->map(function ($p) use ($aujourdHui) {
                $anniv = $p->date_naissance->copy()->year($aujourdHui->year)->startOfDay();
                if ($anniv->lt($aujourdHui)) {
                    $anniv->addYear();
                }
                return [
                    'personnel' => $p,
                    'prochaine_date' => $anniv,
                    'dans_jours' => $aujourdHui->diffInDays($anniv),
                ];
            })
            ->filter(fn ($item) => $item['dans_jours'] <= 30)
            ->sortBy('dans_jours')
            ->values();

        // Historique des envois
        $historique = AnniversaireEnvoi::query()
            ->when($entrepriseId, fn ($q) => $q->where('entreprise_id', $entrepriseId))
            ->with('personnel')
            ->latest('date')
            ->latest('id')
            ->paginate(20);

        return view('admin.anniversaires.index', compact('numeros', 'prochains', 'historique'));
    }

    public function updateTelephone(Request $request, Personnel $personnel)
    {
        $entrepriseId = Auth::user()->entreprise_id;
        if ($entrepriseId && (int) $personnel->entreprise_id !== (int) $entrepriseId) {
            abort(403);
        }

        $data = $request->validate([
            'telephone' => ['nullable', 'string', 'max:20'],
            'telephone_code_pays' => ['nullable', 'string', 'max:5'],
        ]);

        $personnel->update($data);

        return back()->with('success', 'Numéro mis à jour.');
    }
}
