<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\EspaceEmployeController;
use App\Http\Controllers\DashbordController;
use App\Http\Controllers\PersonnelController;
use App\Http\Controllers\DepartementController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\EntrepriseController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\DossierAgentController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BulletinPaieController;
use App\Http\Controllers\CongeAdminController;
use App\Http\Controllers\AbsenceAdminController;
use App\Http\Controllers\AnniversaireAdminController;
use App\Http\Controllers\SmsAdminController;
use App\Http\Controllers\EvenementAdminController;
use App\Http\Controllers\ListeContactAdminController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DeviceTokenController;
use App\Http\Controllers\WebPushSubscriptionController;
use App\Http\Controllers\ChefEntrepriseController;
use App\Http\Controllers\RequeteController;
use App\Http\Controllers\BulletinImportController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Routes publiques


// Routes d'authentification (accessible uniquement si non connecté)
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [UserController::class, 'loginform'])->name('login');
    Route::get('/login', [UserController::class, 'loginform'])->name('login.form');
    Route::get('/inscription', [UserController::class, 'signupform'])->name('signup');

    // Routes mot de passe oublié avec OTP
    Route::get('/password/reset', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/password/send-code', [PasswordResetController::class, 'sendResetCode'])->name('password.send.code');
    Route::get('/password/verify', [PasswordResetController::class, 'verifyCodeForm'])->name('password.verify.form');
    Route::post('/password/verify', [PasswordResetController::class, 'verifyCode'])->name('password.verify.code');
    Route::post('/password/resend', [PasswordResetController::class, 'resendCode'])->name('password.resend');
    Route::get('/password/reset/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/password/reset', [PasswordResetController::class, 'reset'])->name('password.update');
});

// Route de traitement du login (accessible même si non connecté)
Route::post('/login', [UserController::class, 'login'])->name('login.submit');

// Routes pour le changement de mot de passe obligatoire (première connexion)
Route::middleware(['auth'])->group(function () {
    Route::get('/password/change-first', [UserController::class, 'showFirstPasswordChange'])->name('password.change-first');
    Route::post('/password/change-first', [UserController::class, 'changeFirstPassword'])->name('password.update-first');

    // Vérification 2FA lors de la connexion (avant d'accéder à l'espace employé)
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'showVerify'])->name('two-factor.show');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'verifyLogin'])->name('two-factor.verify.login');

    // Déconnexion globale
    Route::post('/logout', [UserController::class, 'logout'])->name('logout');
    Route::get('/logout', [UserController::class, 'logout'])->name('logout.get');
});

// ============================================================================
// ESPACE EMPLOYE - Mini-site dédié aux employés
// ============================================================================
Route::middleware(['auth', 'account.active', 'force.password.change', '2fa'])->prefix('mon-espace')->name('espace-employe.')->group(function () {
    // Dashboard employé
    Route::get('/', [EspaceEmployeController::class, 'dashboard'])->name('dashboard');

    // Profil personnel
    Route::get('/profil', [EspaceEmployeController::class, 'profil'])->name('profil');
    Route::put('/profil', [EspaceEmployeController::class, 'updateProfil'])->name('profil.update');
    Route::put('/password', [EspaceEmployeController::class, 'updatePassword'])->name('password.update');

    // Mes documents
    Route::get('/documents', [EspaceEmployeController::class, 'documents'])->name('documents');
    Route::get('/documents/{id}/preview', [EspaceEmployeController::class, 'previewDocument'])->name('documents.preview');
    Route::get('/documents/{id}/download', [EspaceEmployeController::class, 'downloadDocument'])->name('documents.download');

    // Mes bulletins de paie
    Route::get('/bulletins', [EspaceEmployeController::class, 'bulletins'])->name('bulletins');
    Route::get('/bulletins/{bulletin}/preview', [EspaceEmployeController::class, 'previewBulletin'])->name('bulletins.preview');
    Route::get('/bulletins/{bulletin}/download', [EspaceEmployeController::class, 'downloadBulletin'])->name('bulletins.download');

    Route::get('/attestations', [EspaceEmployeController::class, 'attestations'])->name('attestations');

    // Congés et demandes
    Route::get('/conges', [EspaceEmployeController::class, 'conges'])->name('conges');
    Route::post('/conges', [EspaceEmployeController::class, 'storeConge'])->name('conges.store');
    Route::post('/conges/{conge}/annuler', [EspaceEmployeController::class, 'annulerConge'])->name('conges.annuler');
    Route::post('/conges/{conge}/prolonger', [EspaceEmployeController::class, 'prolongerConge'])->name('conges.prolonger');
    Route::get('/conges/{conge}/document', [EspaceEmployeController::class, 'downloadDocumentOfficiel'])->name('conges.document');
    Route::get('/demandes', [EspaceEmployeController::class, 'demandes'])->name('demandes');

    // Absences
    Route::get('/absences', [EspaceEmployeController::class, 'absences'])->name('absences');
    Route::post('/absences', [EspaceEmployeController::class, 'storeAbsence'])->name('absences.store');
    Route::post('/absences/{absence}/justifier', [EspaceEmployeController::class, 'justifierAbsence'])->name('absences.justifier');
    Route::post('/absences/{absence}/annuler', [EspaceEmployeController::class, 'annulerAbsence'])->name('absences.annuler');

    // Paramètres du compte
    Route::get('/parametres', [EspaceEmployeController::class, 'parametres'])->name('parametres');

    // Assistance / Support
    Route::get('/assistance', [EspaceEmployeController::class, 'assistance'])->name('assistance');
    Route::post('/assistance', [EspaceEmployeController::class, 'storeRequete'])->name('assistance.store');
    // Chat IA — doit être AVANT {requete} pour éviter le conflit de paramètre
    Route::post('/assistance/chat', [EspaceEmployeController::class, 'chatIA'])->name('assistance.chat');
    Route::post('/assistance/chat/ticket', [EspaceEmployeController::class, 'ticketFromChat'])->name('assistance.chat.ticket');
    Route::post('/assistance/{requete}/repondre', [EspaceEmployeController::class, 'repondreRequete'])->name('assistance.repondre');
    Route::post('/assistance/{requete}/fermer', [EspaceEmployeController::class, 'fermerRequete'])->name('assistance.fermer');

    // 2FA
    Route::post('/two-factor/enable', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('/two-factor/verify', [TwoFactorController::class, 'verify'])->name('two-factor.verify');
    Route::delete('/two-factor/disable', [TwoFactorController::class, 'disable'])->name('two-factor.disable');

    // Déconnexion
    Route::post('/logout', [UserController::class, 'logout'])->name('logout');
    Route::get('/logout', [UserController::class, 'logout'])->name('logout.get');
});

// ============================================================================
// PORTAIL ADMIN - Super Admin + RH + Chef d'Entreprise + Agent administratif
// ============================================================================
Route::middleware(['auth', 'account.active', 'force.password.change', '2fa', "role:Super Admin|RH|Chef d'Entreprise|Agent administratif"])->prefix('admin')->name('admin.')->group(function () {
    // Purger les bulletins soft-deleted (pour permettre ré-import)
    Route::get('bulletins-purge-deleted', function () {
        $count = \App\Models\BulletinPaie::onlyTrashed()->forceDelete();
        return response("$count bulletin(s) soft-deleted purgés définitivement — " . now(), 200)
            ->header('Content-Type', 'text/plain');
    })->name('bulletins-purge-deleted');

    // Vérifier les doublons bulletins
    Route::get('bulletins-check-doublons', function () {
        $doublons = \Illuminate\Support\Facades\DB::select("
            SELECT bp.personnel_id, p.nom, p.prenoms, p.matricule, bp.mois, bp.annee, COUNT(*) as nb,
                   GROUP_CONCAT(bp.id ORDER BY bp.id) as ids
            FROM bulletins_paie bp
            JOIN personnels p ON p.id = bp.personnel_id
            WHERE bp.deleted_at IS NULL
            GROUP BY bp.personnel_id, bp.mois, bp.annee
            HAVING COUNT(*) > 1
            ORDER BY bp.annee, bp.mois
        ");
        if (empty($doublons)) {
            return response('✓ Aucun doublon trouvé — ' . now(), 200)->header('Content-Type', 'text/plain');
        }
        $out = "DOUBLONS TROUVÉS (" . count($doublons) . ") — " . now() . "\n\n";
        foreach ($doublons as $d) {
            $out .= "  Employé: {$d->nom} {$d->prenoms} (matricule: {$d->matricule})\n";
            $out .= "  Période: {$d->mois}/{$d->annee} — {$d->nb} bulletins — IDs: {$d->ids}\n\n";
        }
        return response($out, 200)->header('Content-Type', 'text/plain');
    })->name('bulletins-check-doublons');

    // Cache / OPcache reset (admin only)
    Route::get('cache-clear', function () {
        Illuminate\Support\Facades\Artisan::call('optimize:clear');
        if (function_exists('opcache_reset')) { opcache_reset(); }
        return response('Caches vidés — OPcache FPM + Laravel — ' . now(), 200)
            ->header('Content-Type', 'text/plain');
    })->name('cache-clear');

    // Dashboard admin
    Route::get('/', [DashbordController::class, 'index'])->name('dashboard');

    // Assistant IA
    Route::get('assistant', [\App\Http\Controllers\AssistantController::class, 'index'])->name('assistant.index');
    Route::post('assistant/chat', [\App\Http\Controllers\AssistantController::class, 'chat'])->name('assistant.chat');
    Route::post('assistant/documents', [\App\Http\Controllers\AssistantController::class, 'uploadDocument'])->name('assistant.documents.upload');
    Route::delete('assistant/documents/{document}', [\App\Http\Controllers\AssistantController::class, 'deleteDocument'])->name('assistant.documents.destroy');

    // Gestion des personnels (Super Admin : CRUD complet / Chef d'Entreprise : lecture seule via contrôleur)
    Route::resource('personnels', PersonnelController::class);
    Route::post('personnels/{personnel}/upload-photo', [PersonnelController::class, 'uploadPhoto'])->name('personnels.upload-photo');

    // Gestion des départements (désactivé)
    // Route::resource('departements', DepartementController::class);

    // Gestion des services (désactivé)
    // Route::resource('services', ServiceController::class);

    // Gestion des entreprises — Super Admin uniquement
    Route::resource('entreprises', EntrepriseController::class)->middleware("role:Super Admin");

    // Compte Chef d'Entreprise — créer / renvoyer / supprimer (Super Admin uniquement)
    Route::get('entreprises/{entreprise}/chef-entreprise/creer', [ChefEntrepriseController::class, 'create'])
        ->name('chef-entreprise.create')->middleware("role:Super Admin");
    Route::post('entreprises/{entreprise}/chef-entreprise', [ChefEntrepriseController::class, 'store'])
        ->name('chef-entreprise.store')->middleware("role:Super Admin");
    Route::post('entreprises/{entreprise}/chef-entreprise/renvoyer', [ChefEntrepriseController::class, 'renvoyer'])
        ->name('chef-entreprise.renvoyer')->middleware("role:Super Admin");
    Route::delete('entreprises/{entreprise}/chef-entreprise', [ChefEntrepriseController::class, 'destroy'])
        ->name('chef-entreprise.destroy')->middleware("role:Super Admin");

    // Gestion des rôles et permissions — Super Admin uniquement
    Route::resource('roles', RoleController::class)->middleware("role:Super Admin");
    Route::get('roles/{role}/permissions', [RoleController::class, 'permissions'])->name('roles.permissions')->middleware("role:Super Admin");
    Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.update-permissions')->middleware("role:Super Admin");
    Route::resource('permissions', PermissionController::class)->middleware("role:Super Admin");

    // Gestion des utilisateurs (comptes) — Super Admin uniquement
    Route::middleware("role:Super Admin")->group(function () {
        Route::get('utilisateurs', [UserController::class, 'index'])->name('utilisateurs.index');
        Route::post('utilisateurs', [UserController::class, 'store'])->name('utilisateurs.store');
        Route::get('utilisateurs/{user}', [UserController::class, 'show'])->name('utilisateurs.show');
        Route::get('utilisateurs/{user}/edit', [UserController::class, 'edit'])->name('utilisateurs.edit');
        Route::put('utilisateurs/{user}', [UserController::class, 'update'])->name('utilisateurs.update');
        Route::post('utilisateurs/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('utilisateurs.toggle-status');
        Route::delete('utilisateurs/{user}', [UserController::class, 'destroy'])->name('utilisateurs.destroy');
    });

    // Gestion des accompagnements collaborateurs (désactivé — controller non implémenté)
    // Route::get('accompagnements', [AccompagnementController::class, 'index'])->name('accompagnements.index');
    // Route::get('accompagnements/create', [AccompagnementController::class, 'create'])->name('accompagnements.create');
    // Route::post('accompagnements', [AccompagnementController::class, 'store'])->name('accompagnements.store');
    // Route::get('accompagnements/{accompagnement}', [AccompagnementController::class, 'show'])->name('accompagnements.show');
    // Route::get('accompagnements/{accompagnement}/edit', [AccompagnementController::class, 'edit'])->name('accompagnements.edit');
    // Route::put('accompagnements/{accompagnement}', [AccompagnementController::class, 'update'])->name('accompagnements.update');
    // Route::delete('accompagnements/{accompagnement}', [AccompagnementController::class, 'destroy'])->name('accompagnements.destroy');
    // Route::post('accompagnements/{accompagnement}/sessions', [AccompagnementController::class, 'storeSession'])->name('accompagnements.sessions.store');
    // Route::get('accompagnements/personnel/{personnel}/info', [AccompagnementController::class, 'getPersonnelInfo'])->name('accompagnements.personnel.info');

    // Liste globale des dossiers agents
    Route::get('dossiers-agents', [DossierAgentController::class, 'index'])->name('dossiers-agents.index');

    // Catégories et alertes dossiers agents
    Route::get('dossier-agent/categories', [DossierAgentController::class, 'categories'])->name('dossier-agent.categories');
    Route::post('dossier-agent/categories', [DossierAgentController::class, 'storeCategorie'])->name('dossier-agent.categories.store');
    Route::post('dossier-agent/categories/init', [DossierAgentController::class, 'initCategories'])->name('dossier-agent.categories.init');
    Route::put('dossier-agent/categories/{categorie}', [DossierAgentController::class, 'updateCategorie'])->name('dossier-agent.categories.update');
    Route::delete('dossier-agent/categories/{categorie}', [DossierAgentController::class, 'destroyCategorie'])->name('dossier-agent.categories.destroy');
    Route::get('dossier-agent/alertes', [DossierAgentController::class, 'alertes'])->name('dossier-agent.alertes');

    // Dossier d'un agent spécifique
    Route::get('dossier-agent/{personnel}', [DossierAgentController::class, 'show'])->name('dossier-agent.show');
    Route::post('dossier-agent/{personnel}', [DossierAgentController::class, 'store'])->name('dossier-agent.store');
    Route::post('dossier-agent/{personnel}/upload-multiple', [DossierAgentController::class, 'uploadMultiple'])->name('dossier-agent.upload-multiple');
    Route::get('dossier-agent/document/{document}/preview', [DossierAgentController::class, 'preview'])->name('dossier-agent.preview');
    Route::get('dossier-agent/document/{document}/download', [DossierAgentController::class, 'download'])->name('dossier-agent.download');
    Route::delete('dossier-agent/document/{document}', [DossierAgentController::class, 'destroy'])->name('dossier-agent.destroy');
    Route::post('dossier-agent/document/{document}/toggle-visibility', [DossierAgentController::class, 'toggleVisibility'])->name('dossier-agent.toggle-visibility');

    // Paramètres
    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');

    // Profil utilisateur
    Route::get('profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::delete('profile/avatar', [ProfileController::class, 'deleteAvatar'])->name('profile.avatar.delete');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // 2FA pour admin
    Route::post('two-factor/enable', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('two-factor/verify', [TwoFactorController::class, 'verify'])->name('two-factor.verify');
    Route::delete('two-factor/disable', [TwoFactorController::class, 'disable'])->name('two-factor.disable');

    // Gestion des congés
    Route::get('conges', [CongeAdminController::class, 'index'])->name('conges.index');
    Route::get('conges/{conge}', [CongeAdminController::class, 'show'])->name('conges.show');
    Route::post('conges/{conge}/approuver', [CongeAdminController::class, 'approve'])->name('conges.approve');
    Route::post('conges/{conge}/refuser', [CongeAdminController::class, 'reject'])->name('conges.reject');

    // Gestion des anniversaires (numéros, prochains anniversaires, historique des envois)
    Route::get('anniversaires', [AnniversaireAdminController::class, 'index'])->name('anniversaires.index');
    Route::put('anniversaires/{personnel}/telephone', [AnniversaireAdminController::class, 'updateTelephone'])->name('anniversaires.update-telephone');

    // SMS global (envoi groupé, solde, historique)
    Route::get('sms', [SmsAdminController::class, 'index'])->name('sms.index');
    Route::post('sms', [SmsAdminController::class, 'send'])->name('sms.send');

    // Listes de contacts (groupes réutilisables de destinataires SMS)
    Route::get('listes-contacts', [ListeContactAdminController::class, 'index'])->name('listes-contacts.index');
    Route::post('listes-contacts', [ListeContactAdminController::class, 'store'])->name('listes-contacts.store');
    Route::put('listes-contacts/{liste}', [ListeContactAdminController::class, 'update'])->name('listes-contacts.update');
    Route::delete('listes-contacts/{liste}', [ListeContactAdminController::class, 'destroy'])->name('listes-contacts.destroy');

    // Événements / fêtes (date + infos + envoi de SMS aux contacts concernés)
    Route::get('evenements', [EvenementAdminController::class, 'index'])->name('evenements.index');
    Route::post('evenements', [EvenementAdminController::class, 'store'])->name('evenements.store');
    Route::put('evenements/{evenement}', [EvenementAdminController::class, 'update'])->name('evenements.update');
    Route::delete('evenements/{evenement}', [EvenementAdminController::class, 'destroy'])->name('evenements.destroy');
    Route::post('evenements/{evenement}/sms', [EvenementAdminController::class, 'sendSms'])->name('evenements.send-sms');

    // Gestion des absences
    Route::get('absences', [AbsenceAdminController::class, 'index'])->name('absences.index');
    Route::post('absences', [AbsenceAdminController::class, 'store'])->name('absences.store');
    Route::get('absences/{absence}', [AbsenceAdminController::class, 'show'])->name('absences.show');
    Route::post('absences/{absence}/approuver', [AbsenceAdminController::class, 'approve'])->name('absences.approve');
    Route::post('absences/{absence}/refuser', [AbsenceAdminController::class, 'reject'])->name('absences.reject');
    Route::post('absences/{absence}/toggle-justifiee', [AbsenceAdminController::class, 'toggleJustifiee'])->name('absences.toggle-justifiee');
    Route::delete('absences/{absence}', [AbsenceAdminController::class, 'destroy'])->name('absences.destroy');

    // ── Requêtes Chef d'Entreprise ──────────────────────────
    Route::middleware("role:Super Admin|Chef d'Entreprise")->group(function () {
        Route::get('requetes',                    [RequeteController::class, 'index'])->name('requetes.index');
        Route::get('requetes/nouvelle',           [RequeteController::class, 'create'])->name('requetes.create');
        Route::post('requetes',                   [RequeteController::class, 'store'])->name('requetes.store');
        Route::post('requetes/assistant',         [RequeteController::class, 'assistantChat'])->name('requetes.assistant');
        Route::get('requetes/{requete}',          [RequeteController::class, 'show'])->name('requetes.show');
        Route::post('requetes/{requete}/reply',   [RequeteController::class, 'chefReply'])->name('requetes.chef-reply');
    });

    // ── Inbox requêtes Super Admin ──────────────────────────
    Route::middleware("role:Super Admin")->group(function () {
        Route::get('admin-requetes',                  [RequeteController::class, 'adminIndex'])->name('admin-requetes.index');
        Route::get('admin-requetes/{requete}',        [RequeteController::class, 'adminShow'])->name('admin-requetes.show');
        Route::post('admin-requetes/{requete}/reply', [RequeteController::class, 'adminReply'])->name('admin-requetes.reply');
        Route::post('admin-requetes/{requete}/close', [RequeteController::class, 'adminClose'])->name('admin-requetes.close');
    });

    // Import automatique des bulletins de paie
    Route::get('bulletins-paie/import',          [BulletinImportController::class, 'index'])->name('bulletins-paie.import.index');
    Route::post('bulletins-paie/import', function (\Illuminate\Http\Request $request) {
        $request->validate([
            'fichier_zip'   => ['required', 'file', 'mimes:zip', 'max:102400'],
            'entreprise_id' => ['required', 'exists:entreprises,id'],
            'overrides'     => ['nullable', 'string', 'max:20000'],
        ]);
        $entrepriseId = (int) $request->entreprise_id;
        // Chaque employé est notifié (push + WhatsApp) dès que son bulletin est importé,
        // comme pour l'ajout d'un bulletin unique — plus d'option pour le désactiver.
        $notifier     = true;
        $zip          = $request->file('fichier_zip');
        $zipPath      = $zip->store('imports/bulletins/zips', 'local');

        // Affectations manuelles décidées à l'étape de prévisualisation (fichier => personnel_id|"skip"),
        // pour les bulletins que la police/le matricule n'ont pas permis d'associer automatiquement.
        $overrides = [];
        if ($request->filled('overrides')) {
            $decoded = json_decode($request->input('overrides'), true);
            if (is_array($decoded)) {
                foreach ($decoded as $fichier => $val) {
                    if ($val === 'skip' || (is_numeric($val) && (int) $val > 0)) {
                        $overrides[(string) $fichier] = $val === 'skip' ? 'skip' : (int) $val;
                    }
                }
            }
        }

        $import = \App\Models\BulletinImport::create([
            'entreprise_id' => $entrepriseId,
            'uploaded_by'   => \Illuminate\Support\Facades\Auth::id(),
            'fichier_zip'   => $zipPath,
            'statut'        => 'en_cours',
        ]);

        try {
            $svc    = new \App\Services\BulletinImportServiceFix();
            $result = $svc->processZip($zip, $entrepriseId, \Illuminate\Support\Facades\Auth::id(), $notifier, $overrides);

            $statut = 'termine';
            if (!empty($result['erreurs']) && $result['succes'] === 0) $statut = 'echec';
            elseif (!empty($result['erreurs'])) $statut = 'partiel';
            elseif ($result['succes'] === 0 && $result['doublons'] > 0) $statut = 'partiel';

            $import->update([
                'total'           => $result['total'],
                'succes'          => $result['succes'],
                'doublons'        => $result['doublons'],
                'erreurs_count'   => count($result['erreurs']),
                'erreurs'         => $result['erreurs'],
                'bulletins_crees' => $result['bulletins_ids'],
                'statut'          => $statut,
            ]);

            return redirect()->route('admin.bulletins-paie.import.index')
                ->with('import_result', $result)->with('import_statut', $statut);
        } catch (\Exception $e) {
            $import->update(['statut' => 'echec', 'erreurs' => [['fichier' => 'ZIP', 'raison' => $e->getMessage()]]]);
            return redirect()->route('admin.bulletins-paie.import.index')
                ->with('error', 'Erreur : ' . $e->getMessage());
        }
    })->name('bulletins-paie.import.store');
    Route::post('bulletins-paie/import-preview', function (\Illuminate\Http\Request $request) {
        $request->validate([
            'filenames'     => ['required', 'array', 'min:1', 'max:200'],
            'filenames.*'   => ['required', 'string', 'max:500'],
            'entreprise_id' => ['required', 'exists:entreprises,id'],
        ]);
        $filenames    = $request->input('filenames');
        $entrepriseId = (int) $request->input('entreprise_id');
        $rows = [];
        foreach ($filenames as $filename) {
            $base = pathinfo($filename, PATHINFO_FILENAME);
            if (!preg_match('/^Bulletin_(.+)_(\d{4}-\d{2}-\d{2})_au_(\d{4}-\d{2}-\d{2})$/i', $base, $m)) {
                $rows[] = ['fichier' => $filename, 'police' => null, 'nom' => null, 'periode' => null, 'personnel' => null, 'doublon' => false, 'statut' => 'parse_error', 'raison' => 'Format invalide.'];
                continue;
            }
            $parts  = explode('_', $m[1], 2);
            $police = $parts[0];
            $nom    = isset($parts[1]) ? str_replace('_', ' ', $parts[1]) : '';
            $annee  = (int) substr($m[2], 0, 4);
            $mois   = (int) substr($m[2], 5, 2);
            if ($annee < 2000 || $annee > 2100 || $mois < 1 || $mois > 12) {
                $rows[] = ['fichier' => $filename, 'police' => $police, 'nom' => $nom, 'periode' => null, 'personnel' => null, 'doublon' => false, 'statut' => 'parse_error', 'raison' => 'Date invalide.'];
                continue;
            }
            // Recherche exacte uniquement (police puis matricule) — un nom seul ne suffit pas
            // à identifier un employé ici, trop de risque d'erreur. Si rien ne correspond,
            // l'admin devra affecter le fichier manuellement en prévisualisation.
            $personnel = null;
            try {
                $personnel = \App\Models\Personnel::where('police', $police)->where('entreprise_id', $entrepriseId)->first();
            } catch (\Exception $e) {}
            if (!$personnel) {
                try {
                    $personnel = \App\Models\Personnel::where('matricule', $police)->where('entreprise_id', $entrepriseId)->first();
                } catch (\Exception $e) {}
            }
            $doublon = false;
            if ($personnel) {
                $doublon = \App\Models\BulletinPaie::where('personnel_id', $personnel->id)->where('mois', $mois)->where('annee', $annee)->exists();
            }
            $rows[] = [
                'fichier'   => $filename,
                'police'    => $police,
                'nom'       => $nom,
                'periode'   => sprintf('%02d/%d', $mois, $annee),
                'personnel' => $personnel ? [
                    'id'          => $personnel->id,
                    'nom_complet' => trim(($personnel->nom ?? '') . ' ' . ($personnel->prenoms ?? '')),
                    'matricule'   => $personnel->matricule ?? null,
                    'police'      => $personnel->police ?? null,
                ] : null,
                'doublon'   => $doublon,
                'statut'    => $doublon ? 'doublon' : ($personnel ? 'ok' : 'not_found'),
                'raison'    => $doublon ? 'Bulletin déjà existant pour cette période' : (!$personnel ? "Police «{$police}» introuvable" : null),
            ];
        }
        $stats = [
            'total'     => count($rows),
            'ok'        => count(array_filter($rows, fn($r) => $r['statut'] === 'ok')),
            'doublons'  => count(array_filter($rows, fn($r) => $r['statut'] === 'doublon')),
            'not_found' => count(array_filter($rows, fn($r) => $r['statut'] === 'not_found')),
            'errors'    => count(array_filter($rows, fn($r) => $r['statut'] === 'parse_error')),
        ];
        return response()->json(['rows' => $rows, 'stats' => $stats]);
    })->name('bulletins-paie.import.preview');

    // Gestion des bulletins de paie
    Route::get('bulletins-paie', [BulletinPaieController::class, 'index'])->name('bulletins-paie.index');
    Route::post('bulletins-paie', [BulletinPaieController::class, 'store'])->name('bulletins-paie.store');
    Route::post('bulletins-paie/bulk', [BulletinPaieController::class, 'storeBulk'])->name('bulletins-paie.store-bulk');
    Route::get('bulletins-paie/export', [BulletinPaieController::class, 'export'])->name('bulletins-paie.export');
    Route::get('bulletins-paie/{bulletin}', [BulletinPaieController::class, 'show'])->name('bulletins-paie.show');
    Route::put('bulletins-paie/{bulletin}', [BulletinPaieController::class, 'update'])->name('bulletins-paie.update');
    Route::delete('bulletins-paie/{bulletin}', function (\App\Models\BulletinPaie $bulletin) {
        if ($bulletin->fichier_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($bulletin->fichier_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($bulletin->fichier_path);
        }
        $bulletin->forceDelete();
        return back()->with('success', 'Bulletin supprimé définitivement.');
    })->name('bulletins-paie.destroy');
    Route::get('bulletins-paie/{bulletin}/download', [BulletinPaieController::class, 'download'])->name('bulletins-paie.download');
    Route::get('bulletins-paie/{bulletin}/preview', [BulletinPaieController::class, 'preview'])->name('bulletins-paie.preview');
    Route::post('bulletins-paie/{bulletin}/replace', [BulletinPaieController::class, 'replaceFichier'])->name('bulletins-paie.replace');
});

// ============================================================================
// API Notifications (partagé admin + employé)
// ============================================================================
Route::middleware(['auth'])->prefix('api')->group(function () {
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Notifications push (app mobile) — enregistrement du jeton d'appareil
    Route::post('device-tokens', [DeviceTokenController::class, 'store'])->name('device-tokens.store');
    Route::delete('device-tokens', [DeviceTokenController::class, 'destroy'])->name('device-tokens.destroy');

    // Notifications push (navigateurs / PWA installée, dont iPhone Safari)
    Route::post('web-push-subscriptions', [WebPushSubscriptionController::class, 'store'])->name('web-push-subscriptions.store');
    Route::delete('web-push-subscriptions', [WebPushSubscriptionController::class, 'destroy'])->name('web-push-subscriptions.destroy');
});

// Redirection racine selon le rôle
Route::get('/', function () {
    if (Auth::check()) {
        if (Auth::user()->hasAnyRole(['Super Admin', 'RH', "Chef d'Entreprise"])) {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('espace-employe.dashboard');
    }
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    if (Auth::check() && Auth::user()->hasAnyRole(['Super Admin', 'RH', "Chef d'Entreprise"])) {
        return redirect()->route('admin.dashboard');
    }
    return redirect()->route('espace-employe.dashboard');
})->name('dashboard')->middleware(['auth']);

Route::get('/home', function () {
    if (Auth::check() && Auth::user()->hasAnyRole(['Super Admin', 'RH', "Chef d'Entreprise"])) {
        return redirect()->route('admin.dashboard');
    }
    return redirect()->route('espace-employe.dashboard');
})->name('home')->middleware(['auth']);

// Route de fallback - Redirection selon le rôle
Route::fallback(function () {
    if (Auth::check()) {
        if (Auth::user()->hasAnyRole(['Super Admin', 'RH', "Chef d'Entreprise"])) {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('espace-employe.dashboard');
    }
    return redirect()->route('login');
});