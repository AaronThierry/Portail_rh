@extends('layouts.app')

@section('title', 'SMS')
@section('page-title', 'SMS')

@section('styles')
<style>
    .ss-balance { display: flex; align-items: center; gap: 10px; padding: 14px 18px; border-radius: var(--radius); background: var(--brand-bg, var(--page)); margin-bottom: 20px; }
    .ss-balance strong { font-family: var(--display); font-size: 18px; }
    .ss-mode { display: flex; gap: 18px; margin-bottom: 14px; }
    .ss-mode label { display: flex; align-items: center; gap: 6px; font-size: 14px; font-weight: 600; color: var(--ink); cursor: pointer; }
    .ss-recipients { max-height: 260px; overflow-y: auto; border: 1px solid var(--line-soft); border-radius: var(--radius); padding: 10px 14px; margin-top: 10px; display: grid; gap: 8px; }
    .ss-recipients label { display: flex; align-items: center; gap: 10px; font-size: 14px; color: var(--ink); cursor: pointer; }
    .ss-recipients[hidden] { display: none; }
    .ss-counter { font-size: 12.5px; color: var(--muted); text-align: right; margin-top: 6px; }
    .an-table-wrap { overflow-x: auto; }
    .an-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .an-table thead th { text-align: left; padding: 10px 16px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); border-bottom: 1px solid var(--line-soft); white-space: nowrap; }
    .an-table tbody tr { border-top: 1px solid var(--line-soft); }
    .an-table tbody tr:first-child { border-top: 0; }
    .an-table tbody tr:hover { background: var(--page); }
    .an-table tbody td { padding: 11px 16px; color: var(--ink); vertical-align: middle; }
    .ss-msg-cell { max-width: 320px; white-space: pre-wrap; }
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
            <h1 class="rh-h1">SMS</h1>
        </div>
    </section>

    @if(!$smsActif)
        <div class="rh-alert err" role="alert">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
            <span>Aucun fournisseur SMS actif. Configurez <code>SMS_ENABLED</code> et <code>SMS_PROVIDER</code> dans le fichier <code>.env</code> du serveur.</span>
        </div>
    @endif

    @if($solde)
        <div class="ss-balance">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" width="22" height="22"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
            <span>Solde {{ ucfirst($provider) }} : <strong>{{ number_format((float) $solde['solde'], 0, ',', ' ') }} {{ $solde['devise'] }}</strong></span>
        </div>
    @endif

    <section class="an-section rh-card">
        <h2 style="margin:0 0 14px;font-family:var(--display);font-size:18px;font-weight:700;color:var(--ink)">Envoyer un SMS</h2>

        <form method="POST" action="{{ route('admin.sms.send') }}" data-confirm="Envoyer ce SMS aux destinataires sélectionnés ?" data-lock>
            @csrf

            <label style="display:block;font-size:13px;font-weight:600;color:var(--ink);margin-bottom:6px">Message</label>
            <textarea class="rh-textarea" name="message" rows="4" maxlength="459" required placeholder="Votre message...">{{ old('message') }}</textarea>
            <p class="ss-counter">459 caractères maximum (environ 3 SMS)</p>

            <div class="ss-mode" style="margin-top:16px">
                <label><input type="radio" name="mode" value="tous" checked onclick="document.getElementById('ssRecipients').hidden = true; document.getElementById('ssListe').hidden = true"> Tous les employés actifs ({{ $destinataires->count() }} avec numéro)</label>
                <label><input type="radio" name="mode" value="selection" onclick="document.getElementById('ssRecipients').hidden = false; document.getElementById('ssListe').hidden = true"> Sélection</label>
                <label><input type="radio" name="mode" value="liste" onclick="document.getElementById('ssRecipients').hidden = true; document.getElementById('ssListe').hidden = false"> Liste de contacts</label>
            </div>

            <div class="ss-recipients" id="ssRecipients" hidden>
                @forelse($destinataires as $p)
                    <label>
                        <input type="checkbox" name="personnel_ids[]" value="{{ $p->id }}">
                        {{ trim(($p->prenoms ?? '').' '.($p->nom ?? '')) }}
                        <span style="color:var(--muted);font-size:12.5px">+{{ $p->telephone_code_pays }} {{ $p->telephone }}</span>
                    </label>
                @empty
                    <p class="an-empty">Aucun employé avec un numéro renseigné.</p>
                @endforelse
            </div>

            <div id="ssListe" hidden style="margin-top:10px">
                @if($listesContacts->isEmpty())
                    <p class="an-empty">Aucune liste de contacts. <a href="{{ route('admin.listes-contacts.index') }}" class="rh-link">En créer une</a>.</p>
                @else
                    <select class="rh-select" name="liste_contact_id">
                        @foreach($listesContacts as $liste)
                            <option value="{{ $liste->id }}">{{ $liste->nom }} ({{ $liste->membres_count }} membre{{ $liste->membres_count > 1 ? 's' : '' }})</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div style="margin-top:18px">
                <button type="submit" class="rh-btn" @if(!$smsActif) disabled @endif>Envoyer</button>
            </div>
        </form>
    </section>

    <section class="an-section rh-card">
        <h2 style="margin:0 0 14px;font-family:var(--display);font-size:18px;font-weight:700;color:var(--ink)">Historique des envois</h2>

        @if($historique->isEmpty())
            <p class="an-empty">Aucun SMS envoyé pour le moment.</p>
        @else
            <div class="an-table-wrap">
                <table class="an-table">
                    <thead><tr><th>Date</th><th>Destinataire</th><th>Message</th><th>Statut</th><th>Par</th></tr></thead>
                    <tbody>
                        @foreach($historique as $envoi)
                            <tr>
                                <td>{{ $envoi->created_at->locale('fr')->isoFormat('D MMM YYYY HH:mm') }}</td>
                                <td>
                                    @if($envoi->personnel)
                                        {{ trim(($envoi->personnel->prenoms ?? '').' '.($envoi->personnel->nom ?? '')) }}
                                    @else
                                        <span style="color:var(--muted)">{{ $envoi->telephone }}</span>
                                    @endif
                                </td>
                                <td class="ss-msg-cell">{{ $envoi->message }}</td>
                                <td>
                                    @if($envoi->statut === 'ok')
                                        <span class="rh-badge ok">Envoyé</span>
                                    @else
                                        <span class="rh-badge no" title="{{ $envoi->erreur }}">Échec</span>
                                    @endif
                                </td>
                                <td style="color:var(--muted)">{{ $envoi->envoyePar->name ?? '—' }}</td>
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
