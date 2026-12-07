@extends('layouts.app')

@section('title', 'Anniversaires')
@section('page-title', 'Anniversaires')

@section('styles')
<style>
    .an-table-wrap { overflow-x: auto; }
    .an-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .an-table thead th {
        text-align: left; padding: 10px 16px; font-size: 12px; font-weight: 700;
        text-transform: uppercase; letter-spacing: .04em; color: var(--muted);
        border-bottom: 1px solid var(--line-soft); white-space: nowrap;
    }
    .an-table tbody tr { border-top: 1px solid var(--line-soft); }
    .an-table tbody tr:first-child { border-top: 0; }
    .an-table tbody tr:hover { background: var(--page); }
    .an-table tbody td { padding: 11px 16px; color: var(--ink); vertical-align: middle; }
    .an-person { display: flex; align-items: center; gap: 12px; }
    .an-av { width: 36px; height: 36px; border-radius: 999px; flex-shrink: 0; background: var(--ink); color: #fff; display: flex; align-items: center; justify-content: center; font-family: var(--display); font-weight: 700; font-size: 12px; }
    .dark .an-av { color: var(--page); }
    .an-pname { font-weight: 600; display: block; line-height: 1.3; }
    .an-sub { font-size: 12.5px; color: var(--muted); }
    .an-edit summary { cursor: pointer; font-size: 13px; font-weight: 600; color: var(--brand); list-style: none; }
    .an-edit summary::-webkit-details-marker { display: none; }
    .an-edit-form { display: flex; gap: 8px; align-items: center; margin-top: 8px; flex-wrap: wrap; }
    .an-edit-form input { width: 70px; }
    .an-edit-form input[name="telephone"] { width: 160px; }
    .an-section + .an-section { margin-top: 24px; }
    .an-empty { padding: 24px 16px; text-align: center; color: var(--muted); font-size: 14px; }
</style>
@endsection

@section('content')
<div class="rh-wrap rh-page">

    @if(session('success'))
        <div class="rh-alert ok" role="status"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span>{{ session('success') }}</span></div>
    @endif
    @if($errors->any())
        <div class="rh-alert err" role="alert"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg><span>{{ $errors->first() }}</span></div>
    @endif

    <section class="rh-head">
        <div class="rh-head-txt">
            <h1 class="rh-h1">Anniversaires</h1>
        </div>
    </section>

    <section class="an-section rh-card">
        <h2 style="margin:0 0 14px;font-family:var(--display);font-size:18px;font-weight:700;color:var(--ink)">Prochains anniversaires <span style="color:var(--muted);font-weight:500">(30 prochains jours)</span></h2>

        @if($prochains->isEmpty())
            <p class="an-empty">Aucun anniversaire dans les 30 prochains jours.</p>
        @else
            <div class="an-table-wrap">
                <table class="an-table">
                    <thead><tr><th>Employé</th><th>Date</th><th>Échéance</th></tr></thead>
                    <tbody>
                        @foreach($prochains as $item)
                            @php
                                $p = $item['personnel'];
                                $initiales = mb_strtoupper(mb_substr($p->prenoms ?? '', 0, 1) . mb_substr($p->nom ?? '', 0, 1)) ?: '?';
                                $jours = $item['dans_jours'];
                            @endphp
                            <tr>
                                <td>
                                    <div class="an-person">
                                        <span class="an-av" aria-hidden="true">{{ $initiales }}</span>
                                        <span class="an-pname">{{ trim(($p->prenoms ?? '').' '.($p->nom ?? '')) }}</span>
                                    </div>
                                </td>
                                <td>{{ $item['prochaine_date']->locale('fr')->isoFormat('D MMMM') }}</td>
                                <td>
                                    @if($jours === 0)
                                        <span class="rh-badge new">Aujourd'hui</span>
                                    @elseif($jours === 1)
                                        <span class="rh-badge wait">Demain</span>
                                    @else
                                        <span class="rh-badge info">Dans {{ $jours }} jours</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="an-section rh-card">
        <h2 style="margin:0 0 14px;font-family:var(--display);font-size:18px;font-weight:700;color:var(--ink)">Numéros du personnel</h2>

        @if($numeros->isEmpty())
            <p class="an-empty">Aucun employé actif.</p>
        @else
            <div class="an-table-wrap">
                <table class="an-table">
                    <thead><tr><th>Employé</th><th>Numéro</th><th>Statut</th><th></th></tr></thead>
                    <tbody>
                        @foreach($numeros as $item)
                            @php
                                $p = $item['personnel'];
                                $initiales = mb_strtoupper(mb_substr($p->prenoms ?? '', 0, 1) . mb_substr($p->nom ?? '', 0, 1)) ?: '?';
                            @endphp
                            <tr>
                                <td>
                                    <div class="an-person">
                                        <span class="an-av" aria-hidden="true">{{ $initiales }}</span>
                                        <span class="an-pname">{{ trim(($p->prenoms ?? '').' '.($p->nom ?? '')) }}</span>
                                    </div>
                                </td>
                                <td>{{ $p->telephone ? '+'.$p->telephone_code_pays.' '.$p->telephone : '—' }}</td>
                                <td>
                                    @if(!$p->telephone)
                                        <span class="rh-badge off">Aucun numéro</span>
                                    @elseif($item['numero_valide'])
                                        <span class="rh-badge ok">Valide</span>
                                    @else
                                        <span class="rh-badge no">Invalide</span>
                                    @endif
                                </td>
                                <td>
                                    <details class="an-edit">
                                        <summary>Modifier</summary>
                                        <form class="an-edit-form" method="POST" action="{{ route('admin.anniversaires.update-telephone', $p) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" class="rh-input" name="telephone_code_pays" value="{{ $p->telephone_code_pays }}" placeholder="226">
                                            <input type="text" class="rh-input" name="telephone" value="{{ $p->telephone }}" placeholder="Numéro">
                                            <button type="submit" class="rh-btn sm">Enregistrer</button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="an-section rh-card">
        <h2 style="margin:0 0 14px;font-family:var(--display);font-size:18px;font-weight:700;color:var(--ink)">Historique des envois</h2>

        @if($historique->isEmpty())
            <p class="an-empty">Aucun envoi pour le moment.</p>
        @else
            <div class="an-table-wrap">
                <table class="an-table">
                    <thead><tr><th>Date</th><th>Employé</th><th>Notification</th><th>SMS</th></tr></thead>
                    <tbody>
                        @foreach($historique as $envoi)
                            @php $p = $envoi->personnel; @endphp
                            <tr>
                                <td>{{ $envoi->date->locale('fr')->isoFormat('D MMM YYYY') }}</td>
                                <td>
                                    @if($p)
                                        <span class="an-pname">{{ trim(($p->prenoms ?? '').' '.($p->nom ?? '')) }}</span>
                                    @else
                                        <span class="an-sub">Employé supprimé</span>
                                    @endif
                                </td>
                                <td><span class="rh-badge ok">Envoyée</span></td>
                                <td>
                                    @if(!$envoi->sms_tente)
                                        <span class="rh-badge off">Non tentée</span>
                                    @elseif($envoi->sms_ok === true)
                                        <span class="rh-badge ok">Envoyé</span>
                                    @elseif($envoi->sms_ok === false)
                                        <span class="rh-badge no" title="{{ $envoi->sms_erreur }}">Échec</span>
                                    @else
                                        <span class="rh-badge wait">En attente</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($historique->hasPages())
                <div style="display:flex; justify-content:center; margin-top:16px">
                    {{ $historique->appends(request()->query())->links() }}
                </div>
            @endif
        @endif
    </section>

</div>
@endsection
