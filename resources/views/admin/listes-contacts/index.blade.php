@extends('layouts.app')

@section('title', 'Listes de contacts')
@section('page-title', 'Listes de contacts')

@section('styles')
<style>
    .lc-grid { display: grid; gap: 14px; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); }
    .lc-card { border: 1px solid var(--line-soft); border-radius: var(--radius); padding: 16px; }
    .lc-nom { font-weight: 700; color: var(--ink); font-size: 15px; margin: 0 0 4px; }
    .lc-desc { font-size: 13px; color: var(--muted); margin: 0 0 10px; }
    .lc-count { font-size: 12.5px; color: var(--muted); margin-bottom: 12px; }
    .lc-actions { display: flex; gap: 8px; }
    .an-empty { padding: 24px 16px; text-align: center; color: var(--muted); font-size: 14px; }
    .lc-members { max-height: 260px; overflow-y: auto; border: 1px solid var(--line-soft); border-radius: var(--radius); padding: 10px 14px; margin-top: 10px; display: grid; gap: 8px; }
    .lc-members label { display: flex; align-items: center; gap: 10px; font-size: 14px; color: var(--ink); cursor: pointer; }
    .lc-form-field { margin-bottom: 14px; }
    .lc-form-field label { display: block; font-size: 13px; font-weight: 600; color: var(--ink); margin-bottom: 6px; }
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
            <h1 class="rh-h1">Listes de contacts</h1>
            <p class="rh-lead">Regroupez des employés (ex. « Direction », « Service commercial ») pour les réutiliser comme destinataires lors de l'envoi de SMS ou d'un événement.</p>
        </div>
        <div class="rh-actions">
            <button type="button" class="rh-btn" data-open="lcCreateModal">Nouvelle liste</button>
        </div>
    </section>

    <section class="rh-card">
        @if($listes->isEmpty())
            <p class="an-empty">Aucune liste de contacts pour le moment.</p>
        @else
            <div class="lc-grid">
                @foreach($listes as $liste)
                    <div class="lc-card">
                        <p class="lc-nom">{{ $liste->nom }}</p>
                        @if($liste->description)<p class="lc-desc">{{ $liste->description }}</p>@endif
                        <p class="lc-count">{{ $liste->membres->count() }} membre{{ $liste->membres->count() > 1 ? 's' : '' }}</p>
                        <div class="lc-actions">
                            <button type="button" class="rh-btn soft sm" data-open="lcEdit{{ $liste->id }}">Modifier</button>
                            <form method="POST" action="{{ route('admin.listes-contacts.destroy', $liste) }}" data-confirm="Supprimer la liste « {{ $liste->nom }} » ?">
                                @csrf @method('DELETE')
                                <button type="submit" class="rh-btn danger sm">Supprimer</button>
                            </form>
                        </div>
                    </div>

                    <div class="rh-sheet" id="lcEdit{{ $liste->id }}">
                        <div class="rh-sheet-box">
                            <div class="rh-sheet-grip"></div>
                            <h3 style="margin:0 0 16px;font-family:var(--display);font-size:17px;font-weight:700;color:var(--ink)">Modifier « {{ $liste->nom }} »</h3>
                            <form method="POST" action="{{ route('admin.listes-contacts.update', $liste) }}">
                                @csrf @method('PUT')
                                @php $membresIds = $liste->membres->pluck('id')->all(); @endphp
                                <div class="lc-form-field">
                                    <label>Nom</label>
                                    <input type="text" class="rh-input" name="nom" value="{{ $liste->nom }}" required>
                                </div>
                                <div class="lc-form-field">
                                    <label>Description</label>
                                    <input type="text" class="rh-input" name="description" value="{{ $liste->description }}">
                                </div>
                                <div class="lc-form-field">
                                    <label>Membres</label>
                                    <div class="lc-members">
                                        @forelse($personnels as $p)
                                            <label>
                                                <input type="checkbox" name="personnel_ids[]" value="{{ $p->id }}" @checked(in_array($p->id, $membresIds))>
                                                {{ trim(($p->prenoms ?? '').' '.($p->nom ?? '')) }}
                                            </label>
                                        @empty
                                            <p class="an-empty">Aucun employé.</p>
                                        @endforelse
                                    </div>
                                </div>
                                <div class="rh-sheet-foot">
                                    <button type="button" class="rh-btn soft" data-close>Annuler</button>
                                    <button type="submit" class="rh-btn">Enregistrer</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

</div>

<div class="rh-sheet" id="lcCreateModal">
    <div class="rh-sheet-box">
        <div class="rh-sheet-grip"></div>
        <h3 style="margin:0 0 16px;font-family:var(--display);font-size:17px;font-weight:700;color:var(--ink)">Nouvelle liste de contacts</h3>
        <form method="POST" action="{{ route('admin.listes-contacts.store') }}">
            @csrf
            <div class="lc-form-field">
                <label>Nom</label>
                <input type="text" class="rh-input" name="nom" required autofocus placeholder="Ex. Direction">
            </div>
            <div class="lc-form-field">
                <label>Description</label>
                <input type="text" class="rh-input" name="description" placeholder="Optionnel">
            </div>
            <div class="lc-form-field">
                <label>Membres</label>
                <div class="lc-members">
                    @forelse($personnels as $p)
                        <label>
                            <input type="checkbox" name="personnel_ids[]" value="{{ $p->id }}">
                            {{ trim(($p->prenoms ?? '').' '.($p->nom ?? '')) }}
                        </label>
                    @empty
                        <p class="an-empty">Aucun employé.</p>
                    @endforelse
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
