@extends('layouts.app')

@section('title', 'Événements')
@section('page-title', 'Événements')

@section('styles')
<style>
    .ev-list { display: grid; gap: 12px; }
    .ev-item { display: flex; align-items: flex-start; gap: 14px; padding: 14px 16px; border: 1px solid var(--line-soft); border-radius: var(--radius); }
    .ev-date { flex-shrink: 0; width: 56px; text-align: center; background: var(--page); border-radius: var(--radius); padding: 8px 4px; }
    .ev-date .d { font-family: var(--display); font-size: 20px; font-weight: 700; color: var(--ink); line-height: 1; }
    .ev-date .m { font-size: 11px; text-transform: uppercase; color: var(--muted); letter-spacing: .04em; }
    .ev-body { flex: 1; min-width: 0; }
    .ev-title { font-weight: 700; color: var(--ink); font-size: 15px; margin: 0 0 2px; }
    .ev-meta { font-size: 12.5px; color: var(--muted); display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 6px; }
    .ev-desc { font-size: 13.5px; color: var(--ink-2, var(--muted)); margin: 0; }
    .ev-actions { display: flex; gap: 8px; flex-shrink: 0; flex-wrap: wrap; }
    .an-section + .an-section { margin-top: 24px; }
    .an-empty { padding: 24px 16px; text-align: center; color: var(--muted); font-size: 14px; }
    .ev-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 4px; }
    .ev-form-grid .full { grid-column: 1 / -1; }
    .ev-form-grid label { display: block; font-size: 13px; font-weight: 600; color: var(--ink); margin-bottom: 6px; }
    .ss-mode { display: flex; gap: 18px; margin-bottom: 14px; flex-wrap: wrap; }
    .ss-mode label { display: flex; align-items: center; gap: 6px; font-size: 14px; font-weight: 600; color: var(--ink); cursor: pointer; }
    .ss-recipients { max-height: 220px; overflow-y: auto; border: 1px solid var(--line-soft); border-radius: var(--radius); padding: 10px 14px; margin-top: 10px; display: grid; gap: 8px; }
    .ss-recipients label { display: flex; align-items: center; gap: 10px; font-size: 14px; color: var(--ink); cursor: pointer; }
    .ss-recipients[hidden], .ss-liste[hidden] { display: none; }
    .ss-counter { font-size: 12.5px; color: var(--muted); text-align: right; margin-top: 6px; }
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
            <h1 class="rh-h1">Événements</h1>
            <p class="rh-lead">Fêtes, réunions, formations… Créez un événement et envoyez un SMS aux employés concernés, individuellement ou via une liste de contacts.</p>
        </div>
        <div class="rh-actions">
            <button type="button" class="rh-btn" data-open="evCreateModal">Nouvel événement</button>
        </div>
    </section>

    <section class="an-section rh-card">
        <h2 style="margin:0 0 14px;font-family:var(--display);font-size:18px;font-weight:700;color:var(--ink)">À venir</h2>

        @if($aVenir->isEmpty())
            <p class="an-empty">Aucun événement à venir.</p>
        @else
            <div class="ev-list">
                @foreach($aVenir as $ev)
                    <div class="ev-item">
                        <div class="ev-date">
                            <div class="d">{{ $ev->date_debut->format('d') }}</div>
                            <div class="m">{{ $ev->date_debut->locale('fr')->isoFormat('MMM') }}</div>
                        </div>
                        <div class="ev-body">
                            <p class="ev-title">{{ $ev->titre }}</p>
                            <div class="ev-meta">
                                <span>{{ $ev->date_debut->locale('fr')->isoFormat('D MMMM YYYY, HH:mm') }}</span>
                                @if($ev->lieu)<span>📍 {{ $ev->lieu }}</span>@endif
                                <span class="rh-badge info">{{ ucfirst($ev->type) }}</span>
                                @if($ev->sms_envois_count > 0)
                                    <span class="rh-badge ok">{{ $ev->sms_envois_count }} SMS envoyé{{ $ev->sms_envois_count > 1 ? 's' : '' }}</span>
                                @endif
                            </div>
                            @if($ev->description)<p class="ev-desc">{{ $ev->description }}</p>@endif
                        </div>
                        <div class="ev-actions">
                            <button type="button" class="rh-btn soft sm" data-open="evSms{{ $ev->id }}">Envoyer SMS</button>
                            <button type="button" class="rh-btn soft sm" data-open="evEdit{{ $ev->id }}">Modifier</button>
                            <form method="POST" action="{{ route('admin.evenements.destroy', $ev) }}" data-confirm="Supprimer cet événement ?">
                                @csrf @method('DELETE')
                                <button type="submit" class="rh-btn danger sm">Supprimer</button>
                            </form>
                        </div>
                    </div>

                    <div class="rh-sheet" id="evEdit{{ $ev->id }}">
                        <div class="rh-sheet-box">
                            <div class="rh-sheet-grip"></div>
                            <h3 style="margin:0 0 16px;font-family:var(--display);font-size:17px;font-weight:700;color:var(--ink)">Modifier l'événement</h3>
                            <form method="POST" action="{{ route('admin.evenements.update', $ev) }}">
                                @csrf @method('PUT')
                                <div class="ev-form-grid">
                                    <div class="full">
                                        <label>Titre</label>
                                        <input type="text" class="rh-input" name="titre" value="{{ $ev->titre }}" required>
                                    </div>
                                    <div class="full">
                                        <label>Description</label>
                                        <textarea class="rh-textarea" name="description" rows="3">{{ $ev->description }}</textarea>
                                    </div>
                                    <div>
                                        <label>Date et heure de début</label>
                                        <input type="datetime-local" class="rh-input" name="date_debut" value="{{ $ev->date_debut->format('Y-m-d\TH:i') }}" required>
                                    </div>
                                    <div>
                                        <label>Date et heure de fin</label>
                                        <input type="datetime-local" class="rh-input" name="date_fin" value="{{ $ev->date_fin?->format('Y-m-d\TH:i') }}">
                                    </div>
                                    <div>
                                        <label>Lieu</label>
                                        <input type="text" class="rh-input" name="lieu" value="{{ $ev->lieu }}">
                                    </div>
                                    <div>
                                        <label>Type</label>
                                        <select class="rh-select" name="type">
                                            @foreach(['fete' => 'Fête', 'reunion' => 'Réunion', 'formation' => 'Formation', 'seminaire' => 'Séminaire', 'autre' => 'Autre'] as $val => $label)
                                                <option value="{{ $val }}" @selected($ev->type === $val)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="rh-sheet-foot">
                                    <button type="button" class="rh-btn soft" data-close>Annuler</button>
                                    <button type="submit" class="rh-btn">Enregistrer</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="rh-sheet" id="evSms{{ $ev->id }}">
                        <div class="rh-sheet-box">
                            <div class="rh-sheet-grip"></div>
                            <h3 style="margin:0 0 16px;font-family:var(--display);font-size:17px;font-weight:700;color:var(--ink)">Envoyer un SMS — {{ $ev->titre }}</h3>
                            <form method="POST" action="{{ route('admin.evenements.send-sms', $ev) }}" data-confirm="Envoyer ce SMS aux destinataires sélectionnés ?" data-lock>
                                @csrf
                                <label style="display:block;font-size:13px;font-weight:600;color:var(--ink);margin-bottom:6px">Message</label>
                                <textarea class="rh-textarea" name="message" rows="4" maxlength="459" required>Joyeuse fete ! {{ $ev->titre }} aura lieu le {{ $ev->date_debut->locale('fr')->isoFormat('D MMMM') }}{{ $ev->lieu ? ' a '.$ev->lieu : '' }}.</textarea>
                                <p class="ss-counter">459 caractères maximum (environ 3 SMS)</p>

                                <div class="ss-mode" style="margin-top:14px">
                                    <label><input type="radio" name="mode" value="tous" checked onclick="document.getElementById('evRec{{ $ev->id }}').hidden = true; document.getElementById('evListe{{ $ev->id }}').hidden = true"> Tous les employés ({{ $destinataires->count() }})</label>
                                    <label><input type="radio" name="mode" value="selection" onclick="document.getElementById('evRec{{ $ev->id }}').hidden = false; document.getElementById('evListe{{ $ev->id }}').hidden = true"> Sélection</label>
                                    <label><input type="radio" name="mode" value="liste" onclick="document.getElementById('evRec{{ $ev->id }}').hidden = true; document.getElementById('evListe{{ $ev->id }}').hidden = false"> Liste de contacts</label>
                                </div>

                                <div class="ss-recipients" id="evRec{{ $ev->id }}" hidden>
                                    @forelse($destinataires as $p)
                                        <label>
                                            <input type="checkbox" name="personnel_ids[]" value="{{ $p->id }}">
                                            {{ trim(($p->prenoms ?? '').' '.($p->nom ?? '')) }}
                                        </label>
                                    @empty
                                        <p class="an-empty">Aucun employé avec un numéro renseigné.</p>
                                    @endforelse
                                </div>

                                <div class="ss-liste" id="evListe{{ $ev->id }}" hidden style="margin-top:10px">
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

                                <div class="rh-sheet-foot">
                                    <button type="button" class="rh-btn soft" data-close>Annuler</button>
                                    <button type="submit" class="rh-btn">Envoyer</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="an-section rh-card">
        <h2 style="margin:0 0 14px;font-family:var(--display);font-size:18px;font-weight:700;color:var(--ink)">Passés</h2>

        @if($passes->isEmpty())
            <p class="an-empty">Aucun événement passé.</p>
        @else
            <div class="ev-list">
                @foreach($passes as $ev)
                    <div class="ev-item" style="opacity:.7">
                        <div class="ev-date">
                            <div class="d">{{ $ev->date_debut->format('d') }}</div>
                            <div class="m">{{ $ev->date_debut->locale('fr')->isoFormat('MMM') }}</div>
                        </div>
                        <div class="ev-body">
                            <p class="ev-title">{{ $ev->titre }}</p>
                            <div class="ev-meta">
                                <span>{{ $ev->date_debut->locale('fr')->isoFormat('D MMMM YYYY, HH:mm') }}</span>
                                @if($ev->lieu)<span>📍 {{ $ev->lieu }}</span>@endif
                                <span class="rh-badge off">{{ ucfirst($ev->type) }}</span>
                            </div>
                        </div>
                        <div class="ev-actions">
                            <form method="POST" action="{{ route('admin.evenements.destroy', $ev) }}" data-confirm="Supprimer cet événement ?">
                                @csrf @method('DELETE')
                                <button type="submit" class="rh-btn danger sm">Supprimer</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($passes->hasPages())
                <div style="display:flex; justify-content:center; margin-top:16px">
                    {{ $passes->links() }}
                </div>
            @endif
        @endif
    </section>

</div>

<div class="rh-sheet" id="evCreateModal">
    <div class="rh-sheet-box">
        <div class="rh-sheet-grip"></div>
        <h3 style="margin:0 0 16px;font-family:var(--display);font-size:17px;font-weight:700;color:var(--ink)">Nouvel événement</h3>
        <form method="POST" action="{{ route('admin.evenements.store') }}">
            @csrf
            <div class="ev-form-grid">
                <div class="full">
                    <label>Titre</label>
                    <input type="text" class="rh-input" name="titre" required autofocus placeholder="Ex. Tabaski, anniversaire de l'entreprise...">
                </div>
                <div class="full">
                    <label>Description</label>
                    <textarea class="rh-textarea" name="description" rows="3"></textarea>
                </div>
                <div>
                    <label>Date et heure de début</label>
                    <input type="datetime-local" class="rh-input" name="date_debut" required>
                </div>
                <div>
                    <label>Date et heure de fin</label>
                    <input type="datetime-local" class="rh-input" name="date_fin">
                </div>
                <div>
                    <label>Lieu</label>
                    <input type="text" class="rh-input" name="lieu">
                </div>
                <div>
                    <label>Type</label>
                    <select class="rh-select" name="type">
                        <option value="fete" selected>Fête</option>
                        <option value="reunion">Réunion</option>
                        <option value="formation">Formation</option>
                        <option value="seminaire">Séminaire</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>
            </div>
            <div class="rh-sheet-foot">
                <button type="button" class="rh-btn soft" data-close>Annuler</button>
                <button type="submit" class="rh-btn">Créer</button>
            </div>
        </form>
    </div>
</div>
@endsection
