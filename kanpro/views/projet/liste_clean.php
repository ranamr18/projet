<?php
$activePage = 'liste';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/ProjetController.php';
require_once __DIR__ . '/../../models/UtilisateurModel.php';
require_once __DIR__ . '/../../models/ProjetModel.php';
require_once __DIR__ . '/../../controllers/TacheController.php';

$userModel = new UtilisateurModel();
$user = $userModel->getUtilisateurParId($_SESSION['idUtilisateur']);
$projetController = new ProjetController();
$projetModel = new ProjetModel();
$tacheController = new TacheController();


if (!isset($_SESSION['idUtilisateur'])) {
    die("Utilisateur non connecté");
}

$idUser = $_SESSION['idUtilisateur'];
$view = $_GET['view'] ?? 'grid';
$selectedProjet = null;
$selectedProjetMembers = [];



// ═══════════════════════════════════════
// TRAITEMENT DES FORMULAIRES
// ═══════════════════════════════════════

if ($_SERVER['REQUEST_METHOD'] === 'POST') {



    $action = $_POST['action'] ?? null;

    if ($action === 'create_project') {
    $titre = trim($_POST['titreP'] ?? '');
    $desc  = trim($_POST['descriptionP'] ?? '');
    $date  = $_POST['dateLimiteP'] ?? '';

    if (empty($titre) || empty($desc) || empty($date)) {
        $_SESSION['error'] = '❌ Tous les champs sont obligatoires !';
        $_SESSION['open_modal'] = 'createProjectOverlay';
        header('Location: /kanpro/views/projet/liste_clean.php');
        exit;
    }

    $result = $projetController->creerProjet($titre, $desc, $date, $idUser);

    if ($result === true || (is_array($result) && $result['success'])) {
         $_SESSION['message_projet'] = '✅ Projet créé avec succès!';
    } else {
        $msg = is_array($result) ? $result['message'] : 'Erreur lors de la création';
        $_SESSION['error_projet'] = '❌ ' . $msg;
        $_SESSION['open_modal'] = 'createProjectOverlay';
    }
    header('Location: /kanpro/views/projet/liste_clean.php');
    exit;
}

    if ($action === 'edit_project') {
        $result = $projetController->modifierProjet(
            $_POST['idProjet'],
            $_POST['titreP'],
            $_POST['descriptionP'],
            $_POST['dateLimiteP'],
            $idUser
        );
        if ($result['success']) {
    if (!empty($result['no_change'])) {
         $_SESSION['message_info_projet'] = '💡 ' . $result['message'];
    } else {
        $_SESSION['message_projet'] = '✅ ' . $result['message'];
    }
} else {
             $_SESSION['error_edit'] = '❌ ' . $result['message'];
            $_SESSION['open_modal'] = 'editProjectOverlay'; // ← AJOUTER cette ligne

            // ← Sauvegarder les valeurs pour repeupler les champs
        $_SESSION['edit_projet_data'] = [
            'idProjet'     => $_POST['idProjet'],
            'titreP'       => $_POST['titreP'],
            'descriptionP' => $_POST['descriptionP'],
            'dateLimiteP'  => $_POST['dateLimiteP'],
        ];

        }
        header('Location: /kanpro/views/projet/liste_clean.php');
        exit;
    }

    if ($action === 'delete_project') {
        $result = $projetController->supprimerProjet($_POST['idProjet'], $idUser);
        if ($result['success']) {
             $_SESSION['message_projet'] = '🗑 Projet supprimé';
        } else {
            $_SESSION['error_projet'] = '❌ ' . $result['message'];
        }
        header('Location: /kanpro/views/projet/liste_clean.php');
        exit;
    }

    if ($action === 'add_member') {
    $result = $projetController->ajouterMembreParEmail(
        $_POST['idProjet'],
        $_POST['email'],
        $idUser
    );
    if ($result['success']) {
        $_SESSION['message'] = '✅ ' . $result['message'];
        header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $_POST['idProjet']);
    } else {
        $_SESSION['member_error'] = '❌ ' . $result['message'];  // ← member_error
        header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $_POST['idProjet'] . '&openAddMember=1');
    }
    exit;
}

    if ($action === 'create_task') {
    $data = [
        'titreT'           => trim($_POST['titreT']),
        'descriptionT'     => trim($_POST['descriptionT'] ?? ''),
        'priorite'         => $_POST['priorite'] ?? 'moyenne',
        'dateLimite'       => $_POST['dateLimite'],
        'idUtilisateur'    => !empty($_POST['idUtilisateur']) ? $_POST['idUtilisateur'] : null,
        'idTachePrerequis' => !empty($_POST['idTachePrerequis']) ? $_POST['idTachePrerequis'] : null,
    ];

    $result = $tacheController->creerTache($_POST['idProjet'], $data, $idUser);

    if ($result['success']) {
        $_SESSION['message'] = '✅ Tâche créée';
    } else {
         $_SESSION['error_tache'] = $result['message'];
    $_SESSION['open_modal'] = 'createTaskOverlay'; // 🔥 AJOUT IMPORTANT
    }

    header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $_POST['idProjet']);
    exit;
}

    if ($action === 'modifier_statut') {
    $result = $tacheController->modifierStatut(
        $_POST['idTache'],
        $_POST['statut'],
        $idUser
    );
    if ($result['success']) {
        $_SESSION['message'] = '✅ Statut modifié';
    } else {
        $_SESSION['error'] = '❌ ' . $result['message'];
    }
    header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $_POST['idProjet']);
    exit;
}

if ($action === 'supprimer_tache') {
    $result = $tacheController->supprimerTache($_POST['idTache'], $idUser);
    if ($result['success']) {
        $_SESSION['message'] = '🗑 Tâche supprimée';
    } else {
        $_SESSION['error'] = '❌ ' . $result['message'];
    }
    header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $_POST['idProjet']);
    exit;
}

if ($action === 'modifier_tache') {
    $data = [
        'titreT'       => trim($_POST['titreT']),
        'descriptionT' => trim($_POST['descriptionT'] ?? ''),
        'priorite'     => $_POST['priorite'] ?? 'moyenne',
        'dateLimite'   => $_POST['dateLimite'],
        'idUtilisateur'=> !empty($_POST['idUtilisateur']) ? $_POST['idUtilisateur'] : null,
        'idTachePrerequis' => !empty($_POST['idTachePrerequis']) ? $_POST['idTachePrerequis'] : null,
    ];
    $result = $tacheController->modifierTache($_POST['idTache'], $data, $idUser);
    if ($result['success']) {
        if (!empty($result['no_change'])) {
            $_SESSION['message_info'] = '💡 ' . $result['message'];
        } else {
            $_SESSION['message'] = '✅ ' . $result['message'];
        }
    } else {
        $_SESSION['error_edit_tache'] = '❌ ' . $result['message'];
        $_SESSION['open_modal'] = 'modifierTacheOverlay';
        $_SESSION['edit_tache_data'] = [
            'idTache'          => $_POST['idTache'],
            'titreT'           => $_POST['titreT'],
            'descriptionT'     => $_POST['descriptionT'] ?? '',
            'priorite'         => $_POST['priorite'] ?? 'moyenne',
            'dateLimite'       => $_POST['dateLimite'],
            'idUtilisateur'    => $_POST['idUtilisateur'] ?? '',
            'idTachePrerequis' => $_POST['idTachePrerequis'] ?? '',
        ];
    }
    header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $_POST['idProjet']);
    exit;
}

if ($action === 'abandonner_tache') {

    $result = $tacheController->abandonnerTache(
        $_POST['idTache'],
        $idUser
    );

    if ($result['success']) {
        $_SESSION['message'] = '📤 Tâche abandonnée';
          // ← Stocker dans un fichier temporaire côté serveur
        $cacheFile = __DIR__ . '/../../cache/reattribuer_' . $_POST['idTache'] . '.json';
        if (!is_dir(dirname($cacheFile))) mkdir(dirname($cacheFile), 0755, true);
        file_put_contents($cacheFile, json_encode([
            'excludeUser' => $idUser,
            'idTache'     => $_POST['idTache'],
            'idProjet'    => $_POST['idProjet'],
            'time'        => time()
        ]));
    } else {
        $_SESSION['error'] = '❌ ' . $result['message'];
    }

    header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $_POST['idProjet']);
    exit;
}

if ($action === 'reattribuer_tache') {
    $result = $tacheController->reattribuerTache(
        $_POST['idTache'],
        !empty($_POST['idUtilisateur']) ? $_POST['idUtilisateur'] : null,
        $idUser
    );
    if ($result['success']) {
        $_SESSION['message'] = '✅ Tâche réattribuée';

        // ← Supprimer le fichier cache
        $cacheFile = __DIR__ . '/../../cache/reattribuer_' . $_POST['idTache'] . '.json';
        if (file_exists($cacheFile)) unlink($cacheFile);

    } else {
        $_SESSION['error'] = '❌ ' . $result['message'];
    }
    header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $_POST['idProjet']);
    exit;
}

    if ($action === 'delete_member') {
        // Nettoyer les caches des tâches du membre → pas de badge abandon
    $stmtCache = $projetModel->conn->prepare(
        "SELECT idTache FROM Tache 
         WHERE idProjet = :projet AND idUtilisateur = :user"
    );
    $stmtCache->execute([
        ':projet' => $_POST['idProjet'],
        ':user'   => $_POST['idUtilisateur']
    ]);
    foreach ($stmtCache->fetchAll(PDO::FETCH_COLUMN) as $idTacheCache) {
        $f = __DIR__ . '/../../cache/reattribuer_' . $idTacheCache . '.json';
        if (file_exists($f)) unlink($f);
    }

    $result = $projetController->supprimerMembre(
        $_POST['idProjet'],
        $_POST['idUtilisateur'],
        $idUser
    );
        if ($result['success']) {
            $_SESSION['message'] = '✅ Membre supprimé';
        } else {
            $_SESSION['error'] = '❌ ' . $result['message'];
        }
        header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $_POST['idProjet']);
        exit;
    }

    if ($action === 'valider_tache') {
    $result = $tacheController->validerTache($_POST['idTache'], $idUser);
    if ($result['success']) {
        $_SESSION['message'] = '✅ Tâche validée';
    } else {
        $_SESSION['error'] = '❌ ' . $result['message'];
    }
    header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $_POST['idProjet']);
    exit;
}

if ($action === 'rejeter_tache') {
    $result = $tacheController->rejeterTache($_POST['idTache'], $idUser);
    if ($result['success']) {
        $_SESSION['message'] = '🔄 Tâche rejetée, gardée en cours';
    } else {
        $_SESSION['error'] = '❌ ' . $result['message'];
    }
    header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $_POST['idProjet']);
    exit;
}

}

// Récupérer les projets
$projets = $projetController->getProjetsUtilisateur($idUser);

// Si vue détail

 $taches = [];
 $estAdmin = false; // ← valeur par défaut TOUJOURS définie

if ($view === 'detail' && isset($_GET['idProjet'])) {

    $selectedProjet = $projetModel->getProjetParId($_GET['idProjet']);

    if ($selectedProjet) {

        $stmt = $projetModel->conn->prepare(
            "SELECT u.idUtilisateur, u.prenom, u.email, m.role 
             FROM MembreProjet m
             JOIN Utilisateur u ON m.idUtilisateur = u.idUtilisateur
             WHERE m.idProjet = :id"
        );

        $stmt->execute([':id' => $_GET['idProjet']]);
        $selectedProjetMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // ← ICI, à l'intérieur du if ($selectedProjet)
        foreach ($selectedProjetMembers as $m) {
            if ($m['idUtilisateur'] == $idUser && $m['role'] === 'Administrateur') {
                $estAdmin = true;
                break;
            }
        }
        

        // ✅ ICI les tâches
        $taches = $tacheController->getTachesParProjet($_GET['idProjet']);
    }
    


}


$projetTermine  = false;
$projetEnRetard = false;
if ($selectedProjet) {
    $totalT   = $projetController->getTotalTaches($selectedProjet['idProjet']);
    $termT    = $projetController->getTachesTerminees($selectedProjet['idProjet']);
    $today    = date('Y-m-d');
    $deadline = $selectedProjet['dateLimiteP'];
    $projetTermine  = ($totalT > 0 && $totalT == $termT && $deadline < $today);
    $projetEnRetard = ($deadline < $today && !$projetTermine);
}
$showReattribuer   = $_SESSION['show_reattribuer']   ?? false;
$reattribuerTache  = $_SESSION['reattribuer_tache']  ?? null;
$reattribuerExclude = $_SESSION['reattribuer_exclude'] ?? null;

// Chercher si une tâche abandonnée attend réattribution dans ce projet
if ($view === 'detail' && isset($_GET['idProjet']) && $estAdmin) {
    $cacheDir = __DIR__ . '/../../cache/';
    if (is_dir($cacheDir)) {
        foreach (glob($cacheDir . 'reattribuer_*.json') as $file) {
            $data = json_decode(file_get_contents($file), true);
            if ($data && $data['idProjet'] == $_GET['idProjet']) {
                $showReattribuer    = true;
                $reattribuerTache   = $data['idTache'];
                $reattribuerExclude = $data['excludeUser'];
                break;
            }
        }
    }
}

unset($_SESSION['show_reattribuer']);
unset($_SESSION['reattribuer_tache']);
unset($_SESSION['reattribuer_exclude']); // ← AJOUT

$defaultProject = !empty($projets) ? $projets[array_rand($projets)]['idProjet'] : null;
$editProjetData = $_SESSION['edit_projet_data'] ?? null;
unset($_SESSION['edit_projet_data']);
$editTacheData = $_SESSION['edit_tache_data'] ?? null;
unset($_SESSION['edit_tache_data']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>KanPro — Projets</title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet"/>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html, body { height: 100%; width: 100%; }
body { font-family:'Sora',sans-serif; background:var(--bg); overflow:hidden; }

:root {
  --bg:            #eeedf8;
  --sidebar:       #1a0050;
  --primary:       #6c3fdb;
  --primary-hover: #7c4fea;
  --primary-light: #ede8ff;
  --card:          #ffffff;
  --text:          #1a1a2e;
  --text-muted:    #7b7a9a;
  --border:        #dddcef;
  --radius:        18px;
  --col-members-bg:     #f5f0ff;
  --col-members-border: #d8ccf7;
  --col-tasks-bg:       #f0f4ff;
  --col-tasks-border:   #c7d4f7;
}

/* ═══ Sidebar ═══ */
.sidebar {
  width: 88px; height: 100vh; background: var(--sidebar);
  display: flex; flex-direction: column; align-items: center; padding: 20px 0;
}
.profile-link { display:flex; flex-direction:column; align-items:center; text-decoration:none; color:inherit; }

.profile-link.active {
  background:var(--primary); 
}
.profile-link.active .avatar {
  background: var(--primary-hover);
}
.profile-link.active svg { stroke:#fff; }
.logo-block { display:flex; flex-direction:column; align-items:center; gap:6px; margin-bottom:24px; }
.logo { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; }
.logo svg { width:44px; height:44px; }
.logo-name { font-size:10px; font-weight:700; color:#c4b8f0; letter-spacing:0.08em; text-transform:uppercase; }
.avatar { width:36px; height:36px; border-radius:50%; background:linear-gradient(135deg,#8b5cf6,#a78bfa); display:flex; align-items:center; justify-content:center; font-size:13px; font-weight:600; color:#fff; margin-bottom:4px; }
.avatar-name { font-size:9px; color:#9ca3c4; margin-bottom:24px; font-weight:500; letter-spacing:0.04em; }
.nav-icons { display:flex; flex-direction:column; align-items:center; gap:8px; flex:1; justify-content:flex-start; padding-top:10px; }
.nav-btn { width:42px; height:42px; border-radius:12px; border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:background 0.18s; background:transparent; text-decoration:none; }
.nav-btn svg { width:20px; height:20px; stroke:#9ca3c4; fill:none; stroke-width:1.8; }
.nav-btn.active { background:var(--primary); }
.nav-btn.active svg { stroke:#fff; }
.nav-btn:hover:not(.active) { background:rgba(255,255,255,0.07); }
.logout-btn { width:42px; height:42px; border-radius:12px; border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; background:transparent; margin-top:auto; text-decoration:none; }
.logout-btn svg { width:20px; height:20px; stroke:#9ca3c4; fill:none; stroke-width:1.8; }
.logout-btn:hover { background:rgba(255,255,255,0.07); }

/* ═══ Layout ═══ */
.window { width:100vw; height:100vh; display:flex; overflow:hidden; }
.main { flex:1; display:flex; flex-direction:column; overflow:hidden; }
.topbar { display:flex; align-items:center; gap:14px; padding:20px 24px 14px; }
.search-bar { flex:1; max-width:460px; position:relative; }
.search-bar input { width:100%; height:40px; background:#e0dff0; border:none; border-radius:12px; padding:0 16px 0 40px; font-family:'Sora',sans-serif; font-size:13px; color:var(--text); outline:none; }
.search-bar input::placeholder { color:var(--text-muted); }
.search-bar input:focus { background:#d8d6ee; }
.search-icon { position:absolute; left:12px; top:50%; transform:translateY(-50%); width:16px; height:16px; stroke:var(--text-muted); fill:none; stroke-width:2; }
.project-detail .topbar {
  padding-top:0px;
}

.content { flex:1; padding:0 24px 6px; overflow-y:auto; }
.content::-webkit-scrollbar { width:5px; }
.content::-webkit-scrollbar-thumb { background:#d0ceec; border-radius:4px; }

.section-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; }
.section-title { font-size: 1.3rem; font-weight:700; color:var(--text); }

.btn-create { background:var(--primary); color:#fff; border:none; border-radius:50px; padding:10px 22px; font-family:'Sora',sans-serif; font-size:13px; font-weight:600; cursor:pointer; transition:background 0.18s; box-shadow:0 4px 16px rgba(108,63,219,0.28); }
.btn-create:hover { background:var(--primary-hover); }

/* ═══ Alerts ═══ */
.alert { padding:14px 16px; border-radius:10px; margin-bottom:16px; font-size:13px; animation:slideIn 0.3s;  margin-top:1px; }
.alert-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
.alert-error   { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }

/* ═══ Grid projets ═══ */
.projects-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:16px; }
.project-card { background:#fff; border-radius:22px; padding:28px 26px 22px; box-shadow:0 2px 12px rgba(108,63,219,0.07); cursor:pointer; transition:transform 0.18s; }
.project-card:hover { transform:translateY(-4px); box-shadow:0 14px 36px rgba(108,63,219,0.13); }
.card-header { display:flex; justify-content:space-between; align-items:start; margin-bottom:12px; }
.card-title { font-size:16px; font-weight:700; color:var(--text); }
.card-menu { width:24px; height:24px; border-radius:6px; display:flex; align-items:center; justify-content:center; cursor:pointer; background:transparent; border:none; color:var(--text-muted); font-size:18px; }
.card-menu:hover { background:var(--primary-light); color:var(--primary); }
.card-desc { font-size:13px; color:var(--text-muted); line-height:1.55; margin-bottom:16px; }
.card-meta { font-size:11px; color:#a8a8c0; font-family:'JetBrains Mono',monospace; }

/* ═══ Detail view ═══ */
.detail-wrapper { flex:1; display:flex; flex-direction:column; padding:24px 24px 24px 0px; overflow-y:auto; }
.detail-header { display:flex; align-items:center; gap:12px; margin-bottom:20px; }
.back-btn {display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  font-weight: 600;
  color: var(--primary);
  text-decoration: none;
  padding: 6px 12px;
  border-radius: 10px;
  background: var(--primary-light);
  transition: all 0.2s; }
.back-btn:hover { background: var(--primary);
  color: #fff; }
.detail-title { font-size:22px; font-weight:700; color:var(--text); }
.detail-date { font-size:12px; color:var(--text-muted); }
.detail-columns { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
.detail-col { border-radius:20px; display:flex; flex-direction:column; overflow:hidden; border:1.5px solid; min-height:300px; }
.col-members { background:var(--col-members-bg); border-color:var(--col-members-border); }
.col-tasks   { background:var(--col-tasks-bg);   border-color:var(--col-tasks-border); }
.col-header { display:flex; align-items:center; gap:10px; padding:16px 18px 14px; border-bottom:1.5px solid; }
.col-members .col-header { border-color:var(--col-members-border); }
.col-tasks   .col-header { border-color:var(--col-tasks-border); }
.col-header-icon { width:32px; height:32px; border-radius:9px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.members-icon { background:#ede9fe; }
.members-icon svg { width:16px; height:16px; stroke:#7c3aed; fill:none; stroke-width:2; }
.tasks-icon { background:#dbeafe; }
.tasks-icon svg { width:16px; height:16px; stroke:#2563eb; fill:none; stroke-width:2; }
.col-title { font-size:14px; font-weight:700; color:var(--text); flex:1; }
.col-count { background:#fff; border-radius:20px; padding:2px 9px; font-size:12px; font-weight:700; color:var(--text-muted); border:1px solid var(--border); }
.col-body { flex:1; padding:12px; overflow-y:auto; display:flex; flex-direction:column; gap:8px; }
.col-body::-webkit-scrollbar { width:4px; }
.col-body::-webkit-scrollbar-thumb { background:#c4bfdf; border-radius:4px; }
.col-empty { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:10px; color:var(--text-muted); font-size:13px; padding:20px; text-align:center; }
.col-empty svg { width:32px; height:32px; stroke:#b8b4d8; fill:none; stroke-width:1.5; }

/* ── Membres ── */
.member-item { display:flex; align-items:center; gap:10px; background:#fff; border-radius:12px; padding:10px 12px; border:1px solid var(--col-members-border); animation:slideIn 0.25s cubic-bezier(.22,.68,0,1.1) both; }
.member-avatar { width:34px; height:34px; border-radius:50%; background:linear-gradient(135deg,#8b5cf6,#a78bfa); display:flex; align-items:center; justify-content:center; font-size:13px; font-weight:700; color:#fff; flex-shrink:0; }
.member-info { flex:1; min-width:0; }
.member-name { font-size:13px; font-weight:600; color:var(--text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.member-email { font-size:10px; color:#8b7fc0; font-family:'JetBrains Mono',monospace; margin-top:1px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.member-role { font-size:11px; color:var(--text-muted); margin-top:2px; }
.badge-admin { background:#ede9fe; color:#7c3aed; font-size:9px; font-weight:700; padding:1px 6px; border-radius:10px; text-transform:uppercase; }
.item-del-btn { width:24px; height:24px; border-radius:6px; border:none; background:transparent; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:background 0.15s; }
.item-del-btn svg { width:14px; height:14px; stroke:#b0aed0; fill:none; stroke-width:2; }
.item-del-btn:hover { background:#fff0f0; }
.item-del-btn:hover svg { stroke:#e03e3e; }

/* ── Tâches ── */
.task-item { background:#fff; border-radius:12px; padding:12px 14px; border:1px solid var(--col-tasks-border); animation:slideIn 0.25s cubic-bezier(.22,.68,0,1.1) both; }
.task-title { font-size:13px; font-weight:600; color:var(--text); margin-bottom:4px; }
.task-desc  { font-size:11px; color:var(--text-muted); margin-bottom:5px; }
.task-deadline { font-size:11px; color:#7c3aed; }

.btn-statut-mini {
  font-size:10px; font-weight:600; padding:4px 10px; border-radius:20px;
  border:none; cursor:pointer; font-family:'Sora',sans-serif; transition:opacity 0.15s;
}
.btn-statut-mini:hover { opacity:0.8; }
.btn-afaire  { background:#ede9fe; color:#7c3aed; }
.btn-encours { background:#fef3c7; color:#d97706; }
.btn-termine { background:#d1fae5; color:#059669; }
.btn-edit    { background:var(--primary-light); color:var(--primary); }
.btn-del     { background:#fce4ec; color:#c62828; }

/* ── Bouton créer tâche dans colonne ── */
.btn-create-task {
  background:var(--primary); color:#fff; border:none; border-radius:50px;
  padding:9px 20px; font-family:'Sora',sans-serif; font-size:12px; font-weight:600;
  cursor:pointer; transition:background 0.18s; box-shadow:0 4px 14px rgba(108,63,219,0.25);
}
.btn-create-task:hover { background:var(--primary-hover); }

/* Sidebar droite */
.right-sidebar-wrap {
  display:flex;
  align-items:flex-start;
  justify-content:flex-start;
  position:fixed;
  right:2px;
  top:24px;
  height:auto;
  pointer-events:none;
  z-index:50;
}
.right-sidebar {
  pointer-events:all;
  margin-top:0;
  background:var(--sidebar);
  border:2px solid #6d28d9;
  border-radius:20px;
  display:flex;
  flex-direction:column;
  align-items:center;
  padding:16px 8px;
  gap:0;
  width:68px;
}


.rs-group { display:flex; flex-direction:column; align-items:center; gap:6px; width:100%; }
.rs-label { font-size:8px; font-weight:700; color:#6b5f9e; letter-spacing:0.08em; text-transform:uppercase; margin-bottom:2px; }
.rs-divider { width:32px; height:1px; background:rgba(255,255,255,0.12); margin:12px 0; }
.rs-btn {
  width:50px; height:54px; border-radius:14px; border:none; cursor:pointer;
  display:flex; flex-direction:column; align-items:center; justify-content:center;
  gap:3px; background:rgba(255,255,255,0.06);
  transition:background 0.18s; position:relative; text-decoration:none;
}
.rs-btn svg { width:18px; height:18px; stroke:#9ca3c4; fill:none; stroke-width:1.8; }
.rs-text { font-size:8px; font-weight:600; color:#9ca3c4; letter-spacing:0.03em; }
.rs-plus { position:absolute; top:5px; right:6px; font-size:12px; font-weight:700; color:#a78bfa; line-height:1; }
.rs-btn:hover { background:rgba(255,255,255,0.12); }
.rs-btn:hover svg { stroke:#c4b5fd; }
.rs-btn:hover .rs-text { color:#c4b5fd; }
.rs-btn-member:hover { background:rgba(167,139,250,0.18); }
.rs-btn-task:hover   { background:rgba(96,165,250,0.18); }

/* Tâches */
.task-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:6px; }
.task-actions { display:flex; align-items:center; gap:4px; }
.task-priority-badge { font-size:10px; font-weight:700; padding:3px 8px; border-radius:20px; }
.task-assigned { font-size:11px; color:#2563eb; margin-bottom:6px; }
.task-status-row { display:flex; align-items:center; gap:6px; font-size:11px; color:var(--text-muted); flex-wrap:wrap; margin-top:6px; }
.status-dot { width:7px; height:7px; border-radius:50%; display:inline-block; flex-shrink:0; }
.status-dot.todo { background:#a5b4fc; }
.status-dot.doing { background:#fbbf24; }
.status-dot.done { background:#34d399; }
.status-label { font-size:11px; color:var(--text-muted); }
.task-advance-btn {
  margin-left:auto; background:var(--primary-light); color:var(--primary);
  border:none; border-radius:8px; padding:3px 8px; font-size:10px; font-weight:600;
  cursor:pointer; font-family:'Sora',sans-serif;
}
.task-advance-btn:hover { background:var(--primary); color:#fff; }
.task-valid-banner { margin-top:8px; padding:5px 10px; background:#d1fae5; border-radius:8px; font-size:11px; color:#065f46; font-weight:600; }
.task-edit-btn {
  width:24px; height:24px; border-radius:6px; border:none;
  background:transparent; cursor:pointer; display:flex; align-items:center; justify-content:center;
}
.task-edit-btn svg { width:13px; height:13px; stroke:#9ca3c4; fill:none; stroke-width:2; }
.task-edit-btn:hover { background:var(--primary-light); }
.task-edit-btn:hover svg { stroke:var(--primary); }
.task-reassign-btn {
  width:24px; height:24px; border-radius:6px; border:none;
  background:#e0f2fe; cursor:pointer; display:flex; align-items:center; justify-content:center;
}
.task-reassign-btn svg { width:13px; height:13px; stroke:#0ea5e9; fill:none; stroke-width:2; }
.task-reassign-btn:hover { background:#0ea5e9; }
.task-reassign-btn:hover svg { stroke:#fff; }
.task-prereq-badge {
  display:flex; align-items:center; gap:5px; flex-wrap:wrap;
  background:#f5f0ff; border:1px solid #d8ccf7; border-radius:8px;
  padding:5px 9px; font-size:10px; color:#6d28d9; font-weight:500; margin-bottom:5px;
}
.task-prereq-badge span { font-weight:700; }
.prereq-warn { background:#fef3c7; color:#d97706; border-radius:5px; padding:1px 6px; font-size:10px; font-weight:700; }
.prereq-ok   { background:#d1fae5; color:#065f46; border-radius:5px; padding:1px 6px; font-size:10px; font-weight:700; }
.btn-create-task {
  background:var(--primary); color:#fff; border:none; border-radius:50px;
  padding:9px 20px; font-family:'Sora',sans-serif; font-size:12px; font-weight:600;
  cursor:pointer; box-shadow:0 4px 14px rgba(108,63,219,0.25);
}
.btn-create-task:hover { background:var(--primary-hover); }
.alert { padding:14px 16px; border-radius:10px; margin-bottom:16px; font-size:13px; }
.alert-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
.alert-error   { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }

.btn-valider-tache {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #10b981;
    color: #fff;
    border: none;
    border-radius: 20px;
    padding: 5px 12px;
    font-family: 'Sora', sans-serif;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.18s;
    box-shadow: 0 2px 8px rgba(16,185,129,0.3);
}
.btn-valider-tache:hover { background: #059669; }

.btn-rejeter-tache {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #ef4444;
    color: #fff;
    border: none;
    border-radius: 20px;
    padding: 5px 12px;
    font-family: 'Sora', sans-serif;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.18s;
    box-shadow: 0 2px 8px rgba(239,68,68,0.3);
}
.btn-rejeter-tache:hover { background: #dc2626; }

/* ═══ MODALES ═══ */
.modal-overlay {
  position:fixed; inset:0; background:rgba(20,10,50,0.45); backdrop-filter:blur(4px);
  display:flex; align-items:center; justify-content:center;
  z-index:100; opacity:0; pointer-events:none; transition:opacity 0.22s;
}
.modal-overlay.open { opacity:1; pointer-events:all;  display: flex;}
.modal {
  background:#fff; border-radius:22px; padding:36px 36px 30px;
  width:440px; max-width:95vw;
  box-shadow:0 24px 80px rgba(60,20,120,0.22);
  transform:scale(0.93) translateY(14px);
  transition:transform 0.28s cubic-bezier(.22,.68,0,1.1);
}
.modal-wide { width:540px; }
.modal-overlay.open .modal { transform:scale(1) translateY(0); }
.modal-title { font-size:18px; font-weight:700; color:var(--text); margin-bottom:6px; }
.modal-sub   { font-size:13px; color:var(--text-muted); margin-bottom:22px; }
.form-group  { margin-bottom:16px; }
.form-row    { display:flex; gap:14px; }
.form-row .form-group { flex:1; }
.flex1 { flex:1; }
.form-label { font-size:11px; font-weight:600; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.06em; display:block; margin-bottom:6px; }
.form-input, .form-textarea, select.form-input {
  width:100%; background:#f4f3fc; border:1.5px solid var(--border); border-radius:10px;
  padding:10px 12px; font-family:'Sora',sans-serif; font-size:13px; color:var(--text);
  outline:none; transition:border-color 0.18s,background 0.18s; resize:none;
}
.form-input:focus, .form-textarea:focus { border-color:var(--primary); background:#f9f8ff; }
.form-textarea { min-height:70px; }
.modal-actions { display:flex; gap:12px; justify-content:flex-end; margin-top:20px; }
.btn-cancel {
  background:none; border:1.5px solid var(--border); border-radius:50px;
  padding:10px 22px; font-family:'Sora',sans-serif; font-size:13px; font-weight:600;
  color:var(--text-muted); cursor:pointer; transition:border-color 0.15s,color 0.15s;
}
.btn-cancel:hover { border-color:var(--primary); color:var(--primary); }
.btn-submit {
  background:var(--primary); color:#fff; border:none; border-radius:50px;
  padding:10px 26px; font-family:'Sora',sans-serif; font-size:13px; font-weight:600;
  cursor:pointer; transition:background 0.18s,transform 0.13s;
  box-shadow:0 4px 14px rgba(108,63,219,0.28);
}
.btn-submit:hover { background:var(--primary-hover); transform:translateY(-1px); }
.btn-danger { background:#e03e3e !important; box-shadow:0 4px 14px rgba(224,62,62,0.28) !important; }
.btn-danger:hover { background:#c72c2c !important; }

.task-abandoned {
  background: #fee2e2;
  color: #b91c1c;
  padding: 6px 10px;
  border-radius: 8px;
  font-weight: 600;
  font-size: 12px;
  margin-bottom: 8px;
  display: inline-block;
}
/* ── Dropdown ── */
.dropdown-menu {
  position:fixed; z-index:300; background:#fff; border-radius:14px;
  box-shadow:0 8px 32px rgba(60,20,120,0.16); padding:6px; min-width:160px;
  opacity:0; pointer-events:none;
  transform:scale(0.94) translateY(-6px); transform-origin:top right;
  transition:opacity 0.18s,transform 0.18s cubic-bezier(.22,.68,0,1.2);
}
.dropdown-menu.open { opacity:1; pointer-events:all; transform:scale(1) translateY(0); }
.dropdown-item {
  display:flex; align-items:center; gap:10px; width:100%;
  padding:9px 12px; border:none; background:none; border-radius:9px;
  font-family:'Sora',sans-serif; font-size:13px; font-weight:500;
  color:var(--text); cursor:pointer; transition:background 0.13s;
}
.dropdown-item svg { width:15px; height:15px; stroke:var(--text-muted); fill:none; stroke-width:2; flex-shrink:0; }
.dropdown-item:hover { background:var(--primary-light); color:var(--primary); }
.dropdown-item:hover svg { stroke:var(--primary); }
.dropdown-item.danger { color:#e03e3e; }
.dropdown-item.danger svg { stroke:#e03e3e; }
.dropdown-item.danger:hover { background:#fff0f0; }
.dropdown-separator { height:1px; background:var(--border); margin:4px 8px; }

/* ── Confirm modal ── */
.confirm-modal { text-align:center; max-width:360px; }
.confirm-icon { width:52px; height:52px; background:#fff0f0; border-radius:14px; display:flex; align-items:center; justify-content:center; margin:0 auto 16px; }
.confirm-icon svg { width:24px; height:24px; stroke:#e03e3e; fill:none; stroke-width:2; }
.confirm-modal .modal-actions {
  justify-content: center;
}
.btn-rejeter {
    background: #fee2e2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

.btn-rejeter:hover {
    background: #dc2626;
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(220,38,38,0.25);
}

@keyframes slideIn { from{opacity:0;transform:translateY(8px)} to{opacity:1;transform:none} }
</style>
</head>
<body>

<div class="window">
  <!-- SIDEBAR -->
  <?php require_once __DIR__ . '/../../views/projet/sidebar.php'; ?>
  
  <!-- MAIN -->
  <div class="main">
    <?php if ($view === 'grid'): ?>
    <div class="topbar">
      <div class="search-bar">
        <svg class="search-icon" viewBox="0 0 24 24">
          <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input type="text" id="searchInput" placeholder="Rechercher un projet...">
      </div>
      <button class="btn-create" onclick="openModal('createProjectOverlay')">+ Nouveau projet</button>
    </div>
    <?php endif; ?>

    <div class="content">
      <!-- Messages -->
      
      

      
        <!-- ═══ GRID VIEW ═══ -->
        <?php if ($view === 'grid'): ?>
  <?php if (isset($_SESSION['message_projet'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_SESSION['message_projet']) ?></div>
    <?php unset($_SESSION['message_projet']); ?>
  <?php endif; ?>
  <?php if (isset($_SESSION['error_projet'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars($_SESSION['error_projet']) ?></div>
    <?php unset($_SESSION['error_projet']); ?>
  <?php endif; ?>
  <?php if (isset($_SESSION['message_info_projet'])): ?>
    <div class="alert" style="background:#ede8ff;color:#5b21b6;border:1px solid #c4b5fd;">
      <?= htmlspecialchars($_SESSION['message_info_projet']) ?>
    </div>
    <?php unset($_SESSION['message_info_projet']); ?>
  <?php endif; ?>

        <div class="section-header">
          <h2 class="section-title">Mes projets</h2>
          <span style="color:var(--text-muted); font-weight:400; font-size:14px;">
            <?= count($projets) ?> projet<?= count($projets) !== 1 ? 's' : '' ?>
          </span>
        </div>

        <?php if (empty($projets)): ?>
          <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:220px;gap:12px;background:#e8e7f5;border-radius:14px;padding:20px;">
            <div style="width:48px;height:48px;background:var(--primary-light);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#6c3fdb" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 12h8M12 8v8"/></svg>
            </div>
            <div style="font-size:14px;font-weight:600;color:var(--text);text-align:center;">Aucun projet pour l'instant</div>
            <div style="font-size:12px;color:var(--text-muted);text-align:center;">Cliquez sur « Nouveau projet » pour commencer.</div>
          </div>
        <?php else: ?>
          <div class="projects-grid" id="projectsGrid">
  <?php foreach ($projets as $projet): ?>
    <?php
      // Vérifier si l'utilisateur est admin de CE projet spécifique
      $roleProjet = $projetModel->getRoleUtilisateur($projet['idProjet'], $idUser);
      $estAdminProjet = ($roleProjet === 'Administrateur');
    ?>
    <div class="project-card"
         data-title="<?= htmlspecialchars(strtolower($projet['titreP'])) ?>"
         onclick="window.location.href='/kanpro/views/projet/liste_clean.php?view=detail&idProjet=<?= $projet['idProjet'] ?>'">
      <div class="card-header">
        <h3 class="card-title"><?= htmlspecialchars($projet['titreP']) ?></h3>
        <?php if ($estAdminProjet): ?>
          <button class="card-menu" onclick="event.stopPropagation(); openEditDropdown(event, <?= $projet['idProjet'] ?>, '<?= htmlspecialchars(addslashes($projet['titreP'])) ?>', '<?= htmlspecialchars(addslashes($projet['descriptionP'])) ?>', '<?= $projet['dateLimiteP'] ?>')">⋮</button>
        <?php endif; ?>
      </div>
      <p class="card-desc"><?= htmlspecialchars(substr($projet['descriptionP'], 0, 80)) ?>...</p>
      <p class="card-meta">📅 <?= date('d/m/Y', strtotime($projet['dateLimiteP'])) ?></p>
    </div>
  <?php endforeach; ?>
</div>
      <?php endif; ?>

      <?php else:
  if ($selectedProjet): ?>
  <div class="detail-wrapper">

    <!-- Zone centrale -->
    <div class="main project-detail">
      <div class="topbar">
        <a href="/kanpro/views/projet/liste_clean.php" class="back-btn">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <polyline points="15 18 9 12 15 6"/>
          </svg>
          Retour
        </a>
        <div class="search-bar" style="max-width:380px;">
          <svg class="search-icon" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
          </svg>
          <input type="text" id="searchTaches" placeholder="Rechercher une tâche...">
        </div>
      </div>

      <div class="content">
        <!-- Alertes -->
         <?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_SESSION['message']) ?></div>
    <?php unset($_SESSION['message']); ?>
  <?php endif; ?>
  <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-error"><?= htmlspecialchars($_SESSION['error']) ?></div>
    <?php unset($_SESSION['error']); ?>
  <?php endif; ?>
  <?php if (isset($_SESSION['message_info'])): ?>
    <div class="alert" style="background:#ede8ff;color:#5b21b6;border:1px solid #c4b5fd;">
      <?= htmlspecialchars($_SESSION['message_info']) ?>
    </div>
    <?php unset($_SESSION['message_info']); ?>
  <?php endif; ?>

        <div class="detail-header">
          <div>
            <h1 class="detail-title"><?= htmlspecialchars($selectedProjet['titreP']) ?></h1>
            <p class="detail-date">📅 <?= date('d/m/Y', strtotime($selectedProjet['dateLimiteP'])) ?></p>
          </div>
        </div>

        <div class="detail-columns">

          <!-- MEMBRES -->
          <div class="detail-col col-members">
            <div class="col-header">
              <div class="col-header-icon members-icon">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.3 3.6-6 8-6s8 2.7 8 6"/></svg>
              </div>
              <div class="col-title">Membres</div>
              <div class="col-count"><?= count($selectedProjetMembers) ?></div>
            </div>
            <div class="col-body">
              <?php if (empty($selectedProjetMembers)): ?>
                <div class="col-empty">
                  <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.3 3.6-6 8-6s8 2.7 8 6"/></svg>
                  <span>Aucun membre</span>
                </div>
              <?php else: ?>
                <?php foreach ($selectedProjetMembers as $membre): ?>
                  <div class="member-item">
                    <div class="member-avatar"><?= strtoupper(substr($membre['prenom'], 0, 1)) ?></div>
                    <div class="member-info">
                      <div class="member-name"><?= htmlspecialchars($membre['prenom']) ?></div>
                      <div class="member-email"><?= htmlspecialchars($membre['email']) ?></div>
                      <div class="member-role">
                        <?php if ($membre['role'] === 'Administrateur'): ?>
                          <span class="badge-admin">Admin</span>
                        <?php else: ?>
                          Membre
                        <?php endif; ?>
                      </div>
                    </div>
                    <?php if ($estAdmin && $membre['idUtilisateur'] != $idUser): ?>
  <button type="button" class="item-del-btn" title="Supprimer"
    onclick="ouvrirSupprimerMembre('<?= $selectedProjet['idProjet'] ?>', '<?= $membre['idUtilisateur'] ?>')">
    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
  </button>
<?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
            
            
          </div>

          <!-- TÂCHES -->
          <div class="detail-col col-tasks">
            <div class="col-header">
              <div class="col-header-icon tasks-icon">
                <svg viewBox="0 0 24 24"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg>
              </div>
              <div class="col-title">Tâches</div>
              <div class="col-count"><?= count($taches) ?></div>
            </div>
            <div class="col-body" id="tachesListe">
              <?php if (empty($taches)): ?>
                <div class="col-empty">
                  <span>Aucune tâche pour l'instant</span>
                </div>
              <?php else: ?>
                <?php foreach ($taches as $tache): ?>
                  

                  <div class="task-item" data-titre="<?= htmlspecialchars(strtolower($tache['titreT'])) ?>">
                    <?php 
$cacheFile = __DIR__ . '/../../cache/reattribuer_' . $tache['idTache'] . '.json';
if (empty($tache['idUtilisateur']) && file_exists($cacheFile)): 
?>
  <div class="task-abandoned">🚫 Tâche abandonnée</div>
<?php endif; ?>

<?php if (($tache['statut'] ?? '') === 'En attente de validation'): ?>
    <div class="task-abandoned" style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;">
        ⏳ En attente de validation
    </div>
<?php endif; ?>

                    <div class="task-top">
                      <?php
                        $p = $tache['priorite'] ?? 'Moyenne';
                        $pMeta = [
                          'Haute'   => ['label'=>'Haute',   'color'=>'#ef4444', 'bg'=>'#fff0f0'],
                          'Moyenne' => ['label'=>'Moyenne', 'color'=>'#f59e0b', 'bg'=>'#fffbeb'],
                          'Faible'   => ['label'=>'Faible',   'color'=>'#10b981', 'bg'=>'#f0fdf4'],
                        ];
                        $pm = $pMeta[$p] ?? $pMeta['Moyenne'];
                      ?>
                      <span class="task-priority-badge"
                            style="color:<?= $pm['color'] ?>;background:<?= $pm['bg'] ?>">
                        <?= $pm['label'] ?>
                      </span>
                      <div class="task-actions">
                        <?php if ($estAdmin && !$projetTermine): ?>
                        <!-- Modifier -->
                        <button type="button" class="task-edit-btn"
                          onclick="ouvrirModifierTache(
    '<?= $tache['idTache'] ?>',
    '<?= htmlspecialchars(addslashes($tache['titreT'])) ?>',
    '<?= htmlspecialchars(addslashes($tache['descriptionT'] ?? '')) ?>',
    '<?= strtolower($tache['priorite']) ?>',
    '<?= $tache['dateLimite'] ?>',
    '<?= $tache['idUtilisateur'] ?? '' ?>',
    '<?= $tache['idTachePrerequis'] ?? '' ?>'
)" title="Modifier">
                          <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </button>
                        <!-- Réattribuer — uniquement si la tâche est abandonnée (idUtilisateur vide) -->
<?php 
$cacheReatt = __DIR__ . '/../../cache/reattribuer_' . $tache['idTache'] . '.json';
if (empty($tache['idUtilisateur']) && file_exists($cacheReatt)): 
?>
<button type="button" class="task-reassign-btn"
  onclick="ouvrirReattribuer('<?= $tache['idTache'] ?>')"
  title="Réattribuer">
  <svg viewBox="0 0 24 24"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 014-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 01-4 4H3"/></svg>
</button>
<?php endif; ?>
                        <?php endif; ?>

                        
                        <!-- Abandonner — seulement si c'est SA tâche, qu'il est membre, et que la tâche n'est pas terminée -->
<?php if (!empty($tache['idUtilisateur']) && $tache['idUtilisateur'] == $idUser && !in_array($tache['statut'] ?? 'À faire', ['Terminé', 'En attente de validation'])): ?>
                       <button type="button"
        class="task-reassign-btn"
        title="Abandonner"
        onclick="ouvrirAbandonTache(<?= $tache['idTache'] ?>)">

  <svg viewBox="0 0 24 24">
    <circle cx="12" cy="12" r="9"
            fill="none"
            stroke="currentColor"
            stroke-width="2"/>

    <line x1="7" y1="7"
          x2="17" y2="17"
          stroke="currentColor"
          stroke-width="2"/>
  </svg>

</button>
                        <?php endif; ?>
                        <?php if ($estAdmin): ?>
                        <!-- Supprimer -->
                        <button type="button"
        class="item-del-btn"
        title="Supprimer"
        onclick="ouvrirSupprimerTache(<?= $tache['idTache'] ?>)">

  <svg viewBox="0 0 24 24">
    <line x1="18" y1="6" x2="6" y2="18"/>
    <line x1="6" y1="6" x2="18" y2="18"/>
  </svg>

</button>
                        <?php endif; ?>
                      </div>
                    </div>

                    <!-- Prérequis -->
                    <?php
                      $prereqId = $tache['idTachePrerequis'] ?? null;
                      if ($prereqId) {
                        $prereqTache = null;
                        foreach ($taches as $t2) {
                          if ($t2['idTache'] == $prereqId) { $prereqTache = $t2; break; }
                        }
                        if ($prereqTache): ?>
                          <div class="task-prereq-badge">
                            🔗 Dépend de : <span><?= htmlspecialchars($prereqTache['titreT']) ?></span>
                            <?php if (in_array($prereqTache['statut'] ?? 'À faire', ['À faire', 'En cours'])): ?>
                              <span class="prereq-warn">⚠ Non terminée</span>
                            <?php else: ?>
                              <span class="prereq-ok">✓ Terminée</span>
                            <?php endif; ?>
                          </div>
                    <?php endif; } ?>

                    <div class="task-title"><?= htmlspecialchars($tache['titreT']) ?></div>
                    <?php if (!empty($tache['descriptionT'])): ?>
                      <div class="task-desc"><?= htmlspecialchars($tache['descriptionT']) ?></div>
                    <?php endif; ?>
                    <div class="task-deadline">
  📅 <?= date('d/m/Y', strtotime($tache['dateLimite'])) ?>
  <?php if ($tache['dateLimite'] > $selectedProjet['dateLimiteP'] && ($tache['statut'] ?? '') !== 'Terminé'): ?>
    <span style="margin-left:6px;background:#fee2e2;color:#b91c1c;font-size:10px;font-weight:700;padding:2px 7px;border-radius:10px;">⚠ Hors délai</span>
  <?php endif; ?>
</div>
                    <?php if (!empty($tache['prenom'])): ?>
  <div class="task-assigned">👤 <?= htmlspecialchars($tache['prenom']) ?></div>
<?php elseif (empty($tache['idUtilisateur'])): ?>
  <div class="task-assigned" style="color:var(--text-muted);">👤 Non assignée</div>
<?php endif; ?>

                    <!-- Statut + boutons avancer -->
                    <?php $statut = $tache['statut'] ?? 'À faire'; ?>
                    <div class="task-status-row">
    <span class="status-dot <?=
        $statut === 'À faire' ? 'todo' :
        ($statut === 'En cours' || $statut === 'En attente de validation' ? 'doing' : 'done') ?>">
    </span>
    <span class="status-label">
        <?= $statut === 'En attente de validation' ? 'En cours' : htmlspecialchars($statut) ?>
    </span>

    <?php if ($estAdmin && ($tache['statut'] ?? '') === 'En attente de validation'): ?>
<div style="margin-left:auto; display:flex; gap:6px;">
    <form method="POST">
        <input type="hidden" name="action"   value="valider_tache">
        <input type="hidden" name="idTache"  value="<?= $tache['idTache'] ?>">
        <input type="hidden" name="idProjet" value="<?= $selectedProjet['idProjet'] ?>">
        <button type="submit" class="btn-valider-tache">
            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
            Valider
        </button>
    </form>
    <button type="button" class="btn-rejeter-tache"
    onclick="ouvrirRejeterTache(<?= $tache['idTache'] ?>)">
    
    <svg viewBox="0 0 24 24" width="13" height="13"
         fill="none" stroke="currentColor" stroke-width="2.5">
        <line x1="18" y1="6" x2="6" y2="18"/>
        <line x1="6" y1="6" x2="18" y2="18"/>
    </svg>

    Rejeter
</button>
</div>
<?php endif; ?>
</div>

                    <?php if ($statut === 'Terminé'): ?>
                      <div class="task-valid-banner">✅ Tâche terminée</div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
            <!-- Créer tâche -->
            
          </div>

        </div>
      </div>
    </div>

    <!-- SIDEBAR DROITE -->
    <div class="right-sidebar-wrap">
      <div class="right-sidebar">
        <div class="rs-group">
          <?php if ($estAdmin): ?>
          <div class="rs-label">Ajouter</div>
          
          <?php if (!$projetTermine): ?>
<button class="rs-btn rs-btn-member" onclick="openModal('addMemberOverlay')" title="Ajouter un membre">
  <span class="rs-plus">+</span>
  <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="16" y1="11" x2="22" y2="11"/></svg>
  <span class="rs-text">Membre</span>
</button>
<?php else: ?>
<button class="rs-btn" title="Projet clôturé" style="opacity:0.4; cursor:not-allowed;">
  <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
  <span class="rs-text">Membre</span>
</button>
<?php endif; ?>
         
          <?php if ($projetTermine): ?>
<button class="rs-btn" title="Projet clôturé" style="opacity:0.4; cursor:not-allowed;">
  <svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
  <span class="rs-text">Tâche</span>
</button>
<?php else: ?>
<button class="rs-btn rs-btn-task" onclick="openModal('createTaskOverlay')" title="Créer une tâche">
  <span class="rs-plus">+</span>
  <svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
  <span class="rs-text">Tâche</span>
</button>
<?php endif; ?>
          <?php endif; ?>
        </div>
        <div class="rs-divider"></div>
        <div class="rs-group">
          <div class="rs-label">Vue</div>
          <a href="/kanpro/views/tache/kanban.php?idProjet=<?= $selectedProjet['idProjet'] ?>"
             class="rs-btn rs-btn-view" title="Kanban">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="5" height="18" rx="1"/><rect x="10" y="3" width="5" height="12" rx="1"/><rect x="17" y="3" width="5" height="15" rx="1"/></svg>
            <span class="rs-text">Kanban</span>
          </a>
        </div>
      </div>
    </div>
              
  </div>
  <?php endif; ?>
<?php endif; ?>
      
  </div>
  

<!-- ══════════════════════════════════════════
     MODALE — CRÉER PROJET
══════════════════════════════════════════ -->
<div class="modal-overlay" id="createProjectOverlay">
  <div class="modal">
    <div class="modal-title">Nouveau projet</div>

   <?php if (isset($_SESSION['error'])): ?>
  <div id="serverError" class="alert alert-error" style="margin-bottom:12px;">
    <?= htmlspecialchars($_SESSION['error']) ?>
  </div>
  <?php unset($_SESSION['error']); ?>  <!-- 🔥 IMPORTANT -->
<?php endif; ?>

    <div class="modal-sub">Renseignez les informations du projet.</div>
    <div id="formError" class="alert alert-error" style="display:none; margin-bottom:12px;">
  ❌ Tous les champs sont obligatoires
</div>
    <form method="POST" action="/kanpro/views/projet/liste_clean.php" novalidate>
      <input type="hidden" name="action" value="create_project">
      <div class="form-group">
        <label class="form-label">Titre *</label>
        <input type="text" name="titreP" class="form-input" placeholder="ex: Refonte site web" required>
      </div>
      <div class="form-group">
        <label class="form-label">Description *</label>
        <textarea name="descriptionP" class="form-textarea" placeholder="Décrivez le projet..." required></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Date limite *</label>
        <input type="date" name="dateLimiteP" id="dateInput" class="form-input" required>
        <div id="dateError" style="display:none; color:#e03e3e; font-size:12px; margin-top:5px;">
          ❌ Date invalide
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn-cancel" onclick="closeModal('createProjectOverlay')">Annuler</button>
        <button type="submit" class="btn-submit">Créer le projet</button>
      </div>
    </form>
  </div>
</div>

<!-- ══════════════════════════════════════════
     MODALE — MODIFIER PROJET
══════════════════════════════════════════ -->
<div class="modal-overlay" id="editProjectOverlay">
  <div class="modal">
    <div class="modal-title">Modifier le projet</div>

    <?php if (isset($_SESSION['error_edit'])): ?>
      <div class="alert alert-error" style="margin-bottom:12px;">
        <?= htmlspecialchars($_SESSION['error_edit']) ?>
      </div>
      <?php unset($_SESSION['error_edit']); ?>
    <?php endif; ?>

    <div class="modal-sub">Modifiez les informations du projet.</div>
    <div id="editFormError" class="alert alert-error" style="display:none; margin-bottom:12px;">
      ❌ Tous les champs sont obligatoires
    </div>
    <form method="POST" action="/kanpro/views/projet/liste_clean.php" novalidate>
      <input type="hidden" name="action" value="edit_project">
      <input type="hidden" name="idProjet" id="editProjectId"
        value="<?= htmlspecialchars($editProjetData['idProjet'] ?? '') ?>">
      <div class="form-group">
        <label class="form-label">Titre *</label>
        <input type="text" name="titreP" id="editTitreP" class="form-input"
          value="<?= htmlspecialchars($editProjetData['titreP'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Description *</label>
        <textarea name="descriptionP" id="editDescriptionP" class="form-textarea"
          ><?= htmlspecialchars($editProjetData['descriptionP'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Date limite *</label>
        <input type="date" name="dateLimiteP" id="editDateLimiteP" class="form-input"
          value="<?= htmlspecialchars($editProjetData['dateLimiteP'] ?? '') ?>">
        <div id="editDateError" style="display:none; color:#e03e3e; font-size:12px; margin-top:5px;"></div>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn-cancel" onclick="closeModal('editProjectOverlay')">Annuler</button>
        <button type="submit" class="btn-submit">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<!-- ══════════════════════════════════════════
     MODALE — CONFIRMER SUPPRESSION PROJET
══════════════════════════════════════════ -->
<div class="modal-overlay" id="confirmDeleteOverlay">
  <div class="modal confirm-modal">
    <div class="confirm-icon">
      <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
    </div>
    <div class="modal-title">Supprimer le projet ?</div>
    <div class="modal-sub">Cette action est irréversible. Toutes les tâches associées seront supprimées.</div>
    <form method="POST" action="/kanpro/views/projet/liste_clean.php">
      <input type="hidden" name="action" value="delete_project">
      <input type="hidden" name="idProjet" id="deleteProjectId">
      <div class="modal-actions">
        <button type="button" class="btn-cancel" onclick="closeModal('confirmDeleteOverlay')">Annuler</button>
        <button type="submit" class="btn-submit btn-danger">Supprimer</button>
      </div>
    </form>
  </div>
</div>

<!-- ═════════ MODALE — DÉCONNEXION ═════════ -->
<div class="modal-overlay" id="confirmLogoutOverlay">
  <div class="modal confirm-modal">

    <div class="confirm-icon">
      <svg viewBox="0 0 24 24">
        <path d="M16 17l5-5-5-5"/>
        <path d="M21 12H9"/>
        <path d="M12 19H5a2 2 0 01-2-2V7a2 2 0 012-2h7"/>
      </svg>
    </div>

    <div class="modal-title">Déconnexion</div>
    <div class="modal-sub">Voulez-vous vraiment vous déconnecter ?</div>

    <div class="modal-actions">
      <button type="button" class="btn-cancel" onclick="closeModal('confirmLogoutOverlay')">
        Annuler
      </button>

      <a href="/kanpro/views/auth/Deconnexion.php" class="btn-submit btn-danger">
        Se déconnecter
      </a>
    </div>

  </div>
</div>

<!-- MODALE — CONFIRMER SUPPRESSION MEMBRE -->
<div class="modal-overlay" id="confirmDeleteMemberOverlay">
  <div class="modal confirm-modal">
    <div class="confirm-icon">
      <svg viewBox="0 0 24 24">
        <circle cx="12" cy="8" r="4"/>
        <path d="M4 20c0-3.3 3.6-6 8-6s8 2.7 8 6"/>
        <line x1="17" y1="3" x2="23" y2="9"/>
        <line x1="23" y1="3" x2="17" y2="9"/>
      </svg>
    </div>
    <div class="modal-title">Supprimer le membre ?</div>
    <div class="modal-sub">Cette action retirera le membre du projet.</div>
    <form method="POST">
      <input type="hidden" name="action" value="delete_member">
      <input type="hidden" name="idProjet" id="deleteMemberProjetId">
      <input type="hidden" name="idUtilisateur" id="deleteMemberUserId">
      <div class="modal-actions">
        <button type="button" class="btn-cancel" onclick="closeModal('confirmDeleteMemberOverlay')">Annuler</button>
        <button type="submit" class="btn-submit btn-danger">Supprimer</button>
      </div>
    </form>
  </div>
</div>

<!-- ══════════════════════════════════════════
     MODALE — CRÉER TÂCHE
══════════════════════════════════════════ -->
<div class="modal-overlay" id="createTaskOverlay">
  <div class="modal modal-wide">
    <div class="modal-title">Créer une tâche</div>
    <div class="modal-sub">La tâche sera associée au projet en cours.</div>

   <?php if (isset($_SESSION['error_tache'])): ?>
  <div id="serverErrorTask" class="alert alert-error" style="margin-bottom:12px;">
    <?= htmlspecialchars($_SESSION['error_tache']) ?>
  </div>
  <?php unset($_SESSION['error_tache']); ?>
<?php endif; ?>

      <div id="formError" class="alert alert-error" style="display:none; margin-bottom:12px;">
  ❌ Tous les champs sont obligatoires
</div>
    <form method="POST" action="/kanpro/views/tache/creertache.php" novalidate>
  <input type="hidden" name="action" value="create_task">
      <!-- ID du projet courant passé en hidden -->
      <input type="hidden" name="idProjet" value="<?= htmlspecialchars($_GET['idProjet'] ?? '') ?>">

      <div class="form-row">
        <div class="form-group flex1">
          <label class="form-label">Titre *</label>
          <input type="text" name="titreT" class="form-input" placeholder="ex: Créer la page login..." maxlength="60" required>
        </div>
        <div class="form-group">
          <label class="form-label">Priorité</label>
          <select name="priorite" class="form-input">
            <option value="faible">🟢 Faible</option>
            <option value="moyenne" selected>🟡 Moyenne</option>
            <option value="haute">🔴 Haute</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="descriptionT" class="form-textarea" placeholder="Décrivez la tâche..." maxlength="200"></textarea>
      </div>

      <div class="form-row">
        <div class="form-group flex1">
          <label class="form-label">Date limite *</label>
          <input type="date" name="dateLimite" class="form-input" required>
        </div>
        <div class="form-group flex1">
          <label class="form-label">Assigner à</label>
          <select name="idUtilisateur" class="form-input">
            
           <?php foreach ($selectedProjetMembers as $m): ?>
  <option value="<?= $m['idUtilisateur'] ?>">
    <?= htmlspecialchars($m['prenom']) ?> (<?= htmlspecialchars($m['email']) ?>)
  </option>
<?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
      <label class="form-label" for="taskPrereq">Tâche prérequise (dépend de)</label>
      <select class="form-input" id="taskPrereq" name="idTachePrerequis">
  <option value="">— Aucune —</option>

  <?php foreach ($taches as $t): ?>
    <option value="<?= $t['idTache'] ?>">
      <?= htmlspecialchars($t['titreT']) ?>
    </option>
  <?php endforeach; ?>
</select>
      <div class="prereq-hint" id="taskPrereqHint" style="display:none;">
        ⚠️ Cette tâche ne pourra démarrer qu'une fois la tâche prérequise terminée.
      </div>
    </div>
      <div class="modal-actions">
        <button type="button" class="btn-cancel" onclick="closeModal('createTaskOverlay')">Annuler</button>
        <button type="submit" class="btn-submit">Créer la tâche</button>
      </div>
    </form>
  </div>
</div>

<!-- MODALE MODIFIER TÂCHE -->
<!-- MODALE MODIFIER TÂCHE -->
<div class="modal-overlay" id="modifierTacheOverlay">
  <div class="modal modal-wide">
    <div class="modal-title">Modifier la tâche</div>
    <div class="modal-sub">Modifiez les informations de la tâche.</div>
    <?php if (isset($_SESSION['error_edit_tache'])): ?>
  <div class="alert alert-error" id="serverErrorEditTask" style="margin-bottom:12px;">
    <?= htmlspecialchars($_SESSION['error_edit_tache']); ?>
  </div>
  <?php unset($_SESSION['error_edit_tache']); ?>
<?php endif; ?>
      <div id="formError" class="alert alert-error" style="display:none; margin-bottom:12px;">
  ❌ Tous les champs sont obligatoires
</div>

    <form method="POST" action="/kanpro/views/projet/liste_clean.php?view=detail&idProjet=<?= $selectedProjet['idProjet'] ?? '' ?>" novalidate>
      <input type="hidden" name="action"   value="modifier_tache">
      <input type="hidden" name="idTache"  id="editTacheId">
      <input type="hidden" name="idProjet" value="<?= $selectedProjet['idProjet'] ?? '' ?>">

      <div class="form-row">
        <div class="form-group flex1">
          <label class="form-label">Titre *</label>
          <input type="text" name="titreT" id="editTitreT" class="form-input" required>
        </div>
        <div class="form-group">
          <label class="form-label">Priorité</label>
          <select name="priorite" id="editPriorite" class="form-input">
            <option value="faible">🟢 Faible</option>
            <option value="moyenne">🟡 Moyenne</option>
            <option value="haute">🔴 Haute</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="descriptionT" id="editDescriptionT" class="form-textarea"></textarea>
      </div>

      <div class="form-row">
        <div class="form-group flex1">
          <label class="form-label">Date limite *</label>
          <input type="date" name="dateLimite" id="editDateLimite" class="form-input" required>
        </div>
        <div class="form-group flex1">
          <label class="form-label">Assigner à</label>
          <select name="idUtilisateur" id="editIdUtilisateur" class="form-input">
              <!-- ⭐ option affichée si tâche non assignée -->
  <option value="">
    — Non assignée —
  </option>
            <?php foreach ($selectedProjetMembers as $m): ?>
  <option value="<?= $m['idUtilisateur'] ?>">
    <?= htmlspecialchars($m['prenom']) ?> (<?= htmlspecialchars($m['email']) ?>)
  </option>
<?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Tâche prérequise</label>
        <select name="idTachePrerequis" class="form-input">
          <option value="">— Aucune —</option>
          <?php foreach ($taches as $t): ?>
            <option value="<?= $t['idTache'] ?>"><?= htmlspecialchars($t['titreT']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-cancel" onclick="closeModal('modifierTacheOverlay')">Annuler</button>
        <button type="submit" class="btn-submit">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<!-- MODALE — CONFIRMER SUPPRESSION TÂCHE -->
<div class="modal-overlay" id="confirmDeleteTaskOverlay">

  <div class="modal confirm-modal">

    <div class="confirm-icon">
      <svg viewBox="0 0 24 24">
        <path d="M3 6h18"/>
        <path d="M8 6V4h8v2"/>
        <path d="M19 6l-1 14H6L5 6"/>
        <line x1="10" y1="11" x2="10" y2="17"/>
        <line x1="14" y1="11" x2="14" y2="17"/>
      </svg>
    </div>

    <div class="modal-title">Supprimer la tâche ?</div>

    <div class="modal-sub">
      Cette action supprimera définitivement la tâche.
    </div>

    <form method="POST">

      <input type="hidden" name="action" value="supprimer_tache">

      <input type="hidden" name="idTache" id="deleteTaskId">

      <input type="hidden"
             name="idProjet"
             value="<?= $selectedProjet['idProjet'] ?? '' ?>">

      <div class="modal-actions">

        <button type="button"
                class="btn-cancel"
                onclick="closeModal('confirmDeleteTaskOverlay')">
          Annuler
        </button>

        <button type="submit"
                class="btn-submit btn-danger">
          Supprimer
        </button>

      </div>

    </form>

  </div>

</div>

<!-- MODALE — CONFIRMER ABANDON -->
<div class="modal-overlay" id="confirmAbandonOverlay">
  <div class="modal confirm-modal">

    <div class="confirm-icon">
      <svg viewBox="0 0 24 24">
        <path d="M9 14l-4-4 4-4"/>
        <path d="M5 10h9a5 5 0 0 1 5 5v1"/>
      </svg>
    </div>

    <div class="modal-title">Abandonner la tâche ?</div>

    <div class="modal-sub">
      Cette action retirera la tâche de vos responsabilités.
    </div>

    <form method="POST">

      <input type="hidden" name="action" value="abandonner_tache">

      <input type="hidden" name="idTache" id="abandonTacheId">

      <input type="hidden" name="idProjet"
             value="<?= $selectedProjet['idProjet'] ?? '' ?>">

      <div class="modal-actions">

        <button type="button"
                class="btn-cancel"
                onclick="closeModal('confirmAbandonOverlay')">
          Annuler
        </button>

        <button type="submit"
                class="btn-submit btn-danger">
          Abandonner
        </button>

      </div>
    </form>

  </div>
</div>

<!-- MODALE RÉATTRIBUER -->
<div class="modal-overlay" id="reattribuerOverlay">
  <div class="modal">
    <div class="modal-title">Réattribuer la tâche</div>
    <div class="modal-sub">Choisissez un nouveau membre.</div>
    <form method="POST" action="/kanpro/views/projet/liste_clean.php?view=detail&idProjet=<?= $selectedProjet['idProjet'] ?? '' ?>">
      <input type="hidden" name="action"   value="reattribuer_tache">
      <input type="hidden" name="idTache"  id="reattTacheId" value="<?= $reattribuerTache ?? '' ?>">
      <input type="hidden" name="idProjet" value="<?= $selectedProjet['idProjet'] ?? '' ?>">
      <div class="form-group">
        <label class="form-label">Membre</label>
        <?php
        $membresDisponibles = array_filter($selectedProjetMembers, function($m) use ($reattribuerExclude) {
            return !($reattribuerExclude && $m['idUtilisateur'] == $reattribuerExclude);
        });
        ?>

        <?php if (empty($membresDisponibles)): ?>
          <p style="background:#fef3c7; color:#92400e; border-radius:10px; padding:12px 14px; font-size:13px; font-weight:500; border:1px solid #fde68a; line-height:1.6;">
            ⚠️ Aucun autre membre disponible.<br>
            <span style="font-weight:400; font-size:12px;">Fermez cette fenêtre puis cliquez sur ✏️ pour modifier la tâche et l'assigner manuellement.</span>
          </p>
        <?php else: ?>
          <select name="idUtilisateur" class="form-input">
            <?php foreach ($membresDisponibles as $m): ?>
              <option value="<?= $m['idUtilisateur'] ?>">
                <?= htmlspecialchars($m['prenom']) ?> (<?= htmlspecialchars($m['email']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>

      <div class="modal-actions">
        <?php if (empty($membresDisponibles)): ?>
          <button type="button" class="btn-submit" onclick="closeModal('reattribuerOverlay')">
            Fermer
          </button>
        <?php else: ?>
          <button type="button" class="btn-cancel" onclick="closeModal('reattribuerOverlay')">Annuler</button>
          <button type="submit" class="btn-submit">Réattribuer</button>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<!-- MODALE AJOUT MEMBRE -->
<div class="modal-overlay" id="addMemberOverlay">
  <div class="modal">
    <div class="modal-title">Ajouter un membre</div>

    <div class="modal-sub">Invitez un utilisateur via son email.</div>

    <?php if (isset($_SESSION['member_error'])): ?>
      <div class="alert alert-error" style="margin-bottom:12px;">
        <?= htmlspecialchars($_SESSION['member_error']) ?>
      </div>
      <?php unset($_SESSION['member_error']); ?>
    <?php endif; ?>
    <div id="memberEmailError" class="alert alert-error" style="display:none; margin-bottom:12px;">
  ❌ Vous devez insérer l'email d'un utilisateur
</div>
    <form method="POST" action="/kanpro/views/projet/liste_clean.php" novalidate>
  <input type="hidden" name="action" value="add_member">
      <input type="hidden" name="idProjet" value="<?= $selectedProjet['idProjet'] ?? '' ?>">
      <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-input" placeholder="ex: user@gmail.com" required>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn-cancel" onclick="closeModal('addMemberOverlay')">Annuler</button>
        <button type="submit" class="btn-submit">Ajouter</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay" id="rejeterTacheOverlay">
  <div class="modal confirm-modal">

    <div class="confirm-icon" style="background:#fff0f0;">
      <svg viewBox="0 0 24 24" style="stroke:#dc2626;">
        <line x1="18" y1="6" x2="6" y2="18"/>
        <line x1="6" y1="6" x2="18" y2="18"/>
      </svg>
    </div>

    <div class="modal-title">Rejeter la tâche</div>
    <div class="modal-sub">
      Êtes-vous sûr de vouloir rejeter cette tâche ?
    </div>

    <form method="POST" action="/kanpro/views/projet/liste_clean.php?view=detail&idProjet=<?= htmlspecialchars($_GET['idProjet'] ?? $selectedProjet['idProjet'] ?? '') ?>">
  <input type="hidden" name="action" value="rejeter_tache">
  <input type="hidden" name="idTache" id="rejeterTacheId">
  <input type="hidden" name="idProjet" value="<?= htmlspecialchars($_GET['idProjet'] ?? $selectedProjet['idProjet'] ?? '') ?>">

      <div class="modal-actions">
        <button type="button"
                class="btn-cancel"
                onclick="closeModal('rejeterTacheOverlay')">
          Annuler
        </button>

        <button type="submit"
                class="btn-submit btn-danger">
          Confirmer rejet ✕
        </button>
      </div>
    </form>

  </div>
</div>

<!-- ══════════════════════════════════════════
     DROPDOWN (⋮ sur carte projet)
══════════════════════════════════════════ -->
<div class="dropdown-menu" id="dropdownMenu">
  <button class="dropdown-item" id="ddOpen">
    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
    Ouvrir
  </button>
  <button class="dropdown-item" id="ddEdit">
    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
    Modifier
  </button>
  <div class="dropdown-separator"></div>
  <button class="dropdown-item danger" id="ddDelete">
    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
    Supprimer
  </button>
</div>

<script>
const projectDeadline = <?= isset($selectedProjet['dateLimiteP']) 
  ? '"' . $selectedProjet['dateLimiteP'] . '"' 
  : 'null' ?>;

/* ── Helpers modales ── */
function openModal(id) {
  const modal = document.getElementById(id);
  modal.classList.add('open');

  if (id === 'createProjectOverlay') {
    resetCreateProjectForm();
  }

  if (id === 'createTaskOverlay') {
   // 🔥 IMPORTANT : ne reset que s'il n'y a PAS d'erreur serveur
    const serverError = document.getElementById('serverErrorTask');

    if (!serverError) {
      resetCreateTaskForm();
    }
  }

}

<?php if (isset($_SESSION['open_modal'])): ?>
document.addEventListener("DOMContentLoaded", function() {

  const modalId = "<?= $_SESSION['open_modal'] ?>";
  const modal = document.getElementById(modalId);

  if (modal) {
    modal.classList.add('open');
  }

});
<?php unset($_SESSION['open_modal']); ?>
<?php endif; ?>

function closeModal(id) {
  document.getElementById(id).classList.remove('open');

  if (id === 'editProjectOverlay') {
    // 1. Effacer toutes les alertes (statiques ET dynamiques)
    document.querySelectorAll('#editProjectOverlay .alert-error').forEach(el => {
      el.style.display = 'none';   // pour les divs PHP statiques
      
    });

    // 2. Reset erreurs JS
    const editFormError = document.getElementById('editFormError');
    if (editFormError) editFormError.style.display = 'none';

    const editDateError = document.getElementById('editDateError');
    if (editDateError) {
      editDateError.style.display = 'none';
      editDateError.textContent = '';
    }

    // 3. Reset bordures rouges EN PREMIER
    const titre = document.getElementById('editTitreP');
    const desc  = document.getElementById('editDescriptionP');
    const date  = document.getElementById('editDateLimiteP');

    if (titre) titre.style.borderColor = '';
    if (desc)  desc.style.borderColor  = '';
    if (date)  date.style.borderColor  = '';

    // 4. Vider les champs
    document.getElementById('editProjectId').value    = '';
    if (titre) titre.value = '';
    if (desc)  desc.value  = '';
    if (date)  date.value  = '';
  }
  if (id === 'createTaskOverlay') {
    resetCreateTaskForm();
    const err = document.getElementById('serverError');
    if (err) err.remove();
  }

   if (id === 'modifierTacheOverlay') {
    resetEditTaskForm();
  }

  if (id === 'addMemberOverlay') {
    const errDiv = document.getElementById('memberEmailError');
    if (errDiv) errDiv.style.display = 'none';
    // Supprimer aussi l'erreur serveur PHP (membre déjà existant, etc.)
    const serverErrMember = document.querySelector('#addMemberOverlay .alert-error:not(#memberEmailError)');
    if (serverErrMember) serverErrMember.remove();
    const emailInput = document.querySelector('#addMemberOverlay [name="email"]');
    if (emailInput) emailInput.value = '';
}
}

/* Fermer en cliquant sur l'overlay */
/* Fermer en cliquant sur l'overlay */
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', function(e) {
    if (e.target === this) closeModal(this.id);
  });
});

const form = document.querySelector('#createProjectOverlay form');

if (form) {
  form.addEventListener('submit', function(e) {

    const titre = document.querySelector('[name="titreP"]');
    const desc = document.querySelector('[name="descriptionP"]');
    const dateInput = document.querySelector('[name="dateLimiteP"]');

    const formError = document.getElementById('formError');
    const dateError = document.getElementById('dateError');

    // reset affichage
    formError.style.display = 'none';
    dateError.style.display = 'none';
    dateInput.style.borderColor = '';

    let hasError = false;

    const titreVal = titre.value.trim();
    const descVal = desc.value.trim();
    const dateVal = dateInput.value;

    // 🔴 1. Champs obligatoires
    if (!titreVal || !descVal || !dateVal) {
      formError.style.display = 'block';
      hasError = true;
    } 
    else {
      // 🟡 2. Validation date
      const todayStr = new Date().toISOString().split('T')[0];

if (!dateVal) {
  dateError.textContent = "❌ Date invalide";
  dateError.style.display = 'block';
  dateInput.style.borderColor = '#e03e3e';
  hasError = true;
}
else if (dateVal < todayStr) {
  dateError.textContent = "❌ La date ne peut pas être dans le passé";
  dateError.style.display = 'block';
  dateInput.style.borderColor = '#e03e3e';
  hasError = true;
}
    }

    if (hasError) {
      e.preventDefault();
    }
  });
}

function resetCreateProjectForm() {
  const form = document.querySelector('#createProjectOverlay form');
  if (form) form.reset();

  // reset erreurs aussi
  const formError = document.getElementById('formError');
  const dateError = document.getElementById('dateError');
  const dateInput = document.getElementById('dateInput');

  if (formError) formError.style.display = 'none';
  if (dateError) dateError.style.display = 'none';
  if (dateInput) dateInput.style.borderColor = '';

// ← AJOUTE JUSTE CETTE LIGNE
  const serverError = document.getElementById('serverError');
  if (serverError) serverError.remove();
  
}

/* ── Dropdown ⋮ ── */
let currentProjectId = null;
const dropdown = document.getElementById('dropdownMenu');

function openEditDropdown(event, id, titre, desc, date) {
  event.stopPropagation();
  currentProjectId = id;

  const rect = event.target.getBoundingClientRect();
  dropdown.style.top  = (rect.bottom + 6) + 'px';
  dropdown.style.left = (rect.left - 120) + 'px';
  dropdown.classList.add('open');

  document.getElementById('ddOpen').onclick = () => {
    dropdown.classList.remove('open');
    window.location.href = '/kanpro/views/projet/liste_clean.php?view=detail&idProjet=' + id;
  };
  // APRÈS (corrigé)
document.getElementById('ddEdit').onclick = () => {
  dropdown.classList.remove('open');
  document.getElementById('editProjectId').value    = id;
  document.getElementById('editTitreP').value       = titre;
  document.getElementById('editDescriptionP').value = desc;
  document.getElementById('editDateLimiteP').value  = date;
  openModal('editProjectOverlay');
};
  document.getElementById('ddDelete').onclick = () => {
    dropdown.classList.remove('open');
    document.getElementById('deleteProjectId').value = id;
    openModal('confirmDeleteOverlay');
  };
}

/* ── Validation modale Modifier Projet ── */
const editForm = document.querySelector('#editProjectOverlay form');
if (editForm) {
  editForm.addEventListener('submit', function(e) {
    const titre   = document.getElementById('editTitreP');
    const desc    = document.getElementById('editDescriptionP');
    const dateInp = document.getElementById('editDateLimiteP');
    const editErrorDiv  = document.getElementById('editFormError');
    const editDateError = document.getElementById('editDateError');

    editErrorDiv.style.display  = 'none';
    editDateError.style.display = 'none';
    dateInp.style.borderColor   = '';
    titre.style.borderColor     = '';
    desc.style.borderColor      = '';

    let hasError = false;

    // Vérification champs vides
    if (!titre.value.trim() || !desc.value.trim() || !dateInp.value) {
      editErrorDiv.style.display = 'block';
      if (!titre.value.trim())  titre.style.borderColor  = '#e03e3e';
      if (!desc.value.trim())   desc.style.borderColor   = '#e03e3e';
      if (!dateInp.value)       dateInp.style.borderColor = '#e03e3e';
      hasError = true;
    } else {
  const now = new Date();
const todayStr = now.getFullYear() + '-' +
  String(now.getMonth() + 1).padStart(2, '0') + '-' +
  String(now.getDate()).padStart(2, '0');
  if (!dateInp.value) {
    editDateError.textContent   = '❌ Date invalide';
    editDateError.style.display = 'block';
    dateInp.style.borderColor   = '#e03e3e';
    hasError = true;
  } else if (dateInp.value < todayStr) {
    editDateError.textContent   = "❌ La date ne peut pas être dans le passé";
    editDateError.style.display = 'block';
    dateInp.style.borderColor   = '#e03e3e';
    hasError = true;
  }
}

    if (hasError) e.preventDefault();
  });
}

function openConfirmDelete() {
  document.getElementById('deleteProjectId').value = document.getElementById('editProjectId').value;
  closeModal('editProjectOverlay');
  openModal('confirmDeleteOverlay');
}

/* Fermer dropdown au clic ailleurs */
document.addEventListener('click', () => dropdown.classList.remove('open'));

/* ── Recherche live ── */
const searchInput = document.getElementById('searchInput');
if (searchInput) {
  searchInput.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#projectsGrid .project-card').forEach(card => {
      card.style.display = card.dataset.title.includes(q) ? '' : 'none';
    });
  });
}
function ouvrirModifierTache(id, titre, desc, priorite, date, idUser, idPrereq) {
    document.getElementById('editTacheId').value       = id;
    document.getElementById('editTitreT').value        = titre;
    document.getElementById('editDescriptionT').value  = desc;
    document.getElementById('editPriorite').value      = priorite.toLowerCase();
    document.getElementById('editDateLimite').value    = date;
    document.getElementById('editIdUtilisateur').value = idUser ?? "";

    // Sélectionner la tâche prérequise
    const prereqSelect = document.querySelector('#modifierTacheOverlay [name="idTachePrerequis"]');
    if (prereqSelect) prereqSelect.value = idPrereq || '';

    openModal('modifierTacheOverlay');
}

function ouvrirReattribuer(idTache) {
    document.getElementById('reattTacheId').value = idTache;
    openModal('reattribuerOverlay');
}

/* Recherche tâches en live */
const searchTaches = document.getElementById('searchTaches');
if (searchTaches) {
  searchTaches.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tachesListe .task-item').forEach(item => {
      item.style.display = item.dataset.titre.includes(q) ? '' : 'none';
    });
  });
}

/* ── Validation tâche (créer + modifier) ── */
function validateTaskForm(form, overlayId) {
  const dateInp = form.querySelector('[name="dateLimite"]');
  const titreInp = form.querySelector('[name="titreT"]');

  // Nettoyer erreurs précédentes
  let errDiv = form.querySelector('.task-date-error');
  if (!errDiv) {
    errDiv = document.createElement('div');
    errDiv.className = 'task-date-error';
    errDiv.style.cssText = 'color:#e03e3e;font-size:12px;margin-top:5px;display:none;';
    dateInp.parentNode.appendChild(errDiv);
  }
  let errTop = form.querySelector('.task-top-error');
  if (!errTop) {
    errTop = document.createElement('div');
    errTop.className = 'task-top-error alert alert-error';
    errTop.style.cssText = 'display:none;margin-bottom:12px;';
    form.insertBefore(errTop, form.firstChild);
  }
  errDiv.style.display = 'none';
  errTop.style.display = 'none';
  dateInp.style.borderColor = '';

  const inputs = form.querySelectorAll('input, select, textarea');
let empty = false;

inputs.forEach(input => {
  // ❌ on ignore les hidden
  if (input.type === 'hidden') return;

  // ❌ on ignore le prérequis
  if (input.name === 'idTachePrerequis') return;

  // ❌ validation classique
  if (!input.value.trim()) {
    empty = true;
  }
});

if (empty) {
  errTop.textContent = '❌ Tous les champs doivent être remplis';
  errTop.style.display = 'block';
  return false;
}

  const todayStr = new Date().toISOString().split('T')[0];
const dateVal  = dateInp.value;

if (!dateVal) {
  errDiv.textContent = '❌ Date invalide';
  errDiv.style.display = 'block';
  dateInp.style.borderColor = '#e03e3e';
  return false;
}
if (dateVal < todayStr) {
  errDiv.textContent = "❌ La date ne peut pas être dans le passé";
  errDiv.style.display = 'block';
  dateInp.style.borderColor = '#e03e3e';
  return false;
}
const today = new Date().toISOString().split('T')[0];
if (projectDeadline && projectDeadline >= today) {
  // Projet encore dans les délais → on bloque
  if (dateVal > projectDeadline) {
    const projFormatted = new Date(projectDeadline + 'T00:00:00').toLocaleDateString('fr-FR');
    errDiv.textContent = '❌ La date limite ne peut pas dépasser celle du projet (' + projFormatted + ')';
    errDiv.style.cssText = 'color:#e03e3e;font-size:12px;margin-top:5px;display:block;';
    dateInp.style.borderColor = '#e03e3e';
    return false;
  }
}
// Si projet en retard (deadline dépassée) → on laisse passer sans message
  return true;
}

const createTaskForm = document.querySelector('#createTaskOverlay form');
if (createTaskForm) {
  createTaskForm.addEventListener('submit', function(e) {
    if (!validateTaskForm(this, 'createTaskOverlay')) e.preventDefault();
  });
}

const editTaskForm = document.querySelector('#modifierTacheOverlay form');
if (editTaskForm) {
  editTaskForm.addEventListener('submit', function(e) {
    if (!validateTaskForm(this, 'modifierTacheOverlay')) e.preventDefault();
  });
}



// Ouvrir modale ajout membre si erreur
<?php if (isset($_GET['openAddMember']) && $_GET['openAddMember'] == '1'): ?>
  document.addEventListener('DOMContentLoaded', () => openModal('addMemberOverlay'));
<?php endif; ?>

function resetCreateTaskForm() {
  const form = document.querySelector('#createTaskOverlay form');
  if (!form) return;

  form.reset();

  // reset erreurs si tu en as
  const errTop = form.querySelector('.task-top-error');
  const errDate = form.querySelector('.task-date-error');

  if (errTop) errTop.style.display = 'none';
  if (errDate) errDate.style.display = 'none';

  const dateInput = form.querySelector('[name="dateLimite"]');
  if (dateInput) dateInput.style.borderColor = '';

  // ← AJOUTE ÇA
  const serverErrorTask = document.getElementById('serverErrorTask');
  if (serverErrorTask) serverErrorTask.remove();
}

function resetEditTaskForm() {
  const form = document.querySelector('#modifierTacheOverlay form');
  if (!form) return;

  // Reset erreurs JS dynamiques
  const errTop = form.querySelector('.task-top-error');
  const errDate = form.querySelector('.task-date-error');
  if (errTop) errTop.style.display = 'none';
  if (errDate) errDate.style.display = 'none';

  const dateInput = form.querySelector('[name="dateLimite"]');
  if (dateInput) dateInput.style.borderColor = '';

  // Supprimer l'erreur serveur statique PHP
  const serverError = document.getElementById('serverErrorEditTask');
  if (serverError) serverError.remove();
}
<?php if (isset($_SESSION['error_tache'])): ?>

document.addEventListener("DOMContentLoaded", function () {
  const modal = document.getElementById('createTaskOverlay');

  if (modal) {
    modal.classList.add('open');

    // 🔥 cache visuellement les messages hors modale
    const err = document.getElementById('serverErrorTask');
    if (err) {
      modal.querySelector('.modal').prepend(err);
    }
  }
});
<?php unset($_SESSION['error_tache']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error_edit_tache'])): ?>
document.addEventListener("DOMContentLoaded", function () {
  const modal = document.getElementById('modifierTacheOverlay');
  if (modal) {
    modal.classList.add('open');
    const err = document.getElementById('serverErrorEditTask');
    if (err) {
      modal.querySelector('.modal').prepend(err);
    }
  }
});
<?php unset($_SESSION['error_edit_tache']); ?>
<?php endif; ?>

document.addEventListener("DOMContentLoaded", function() {

  const titreInput = document.querySelector('[name="titreT"]');

  if (titreInput) {
    titreInput.addEventListener('input', () => {
      const serverError = document.getElementById('serverErrorTask');
      if (serverError) serverError.remove();
    });
  }

});

document.addEventListener("DOMContentLoaded", function() {

  const titreInput = document.querySelector('[name="titreT"]');

  if (titreInput) {
    titreInput.addEventListener('input', () => {
      const err = document.getElementById('serverErrorTask');
      if (err) err.remove();
    });
  }

   // ← AJOUTER CE BLOC
  const editTitreInput = document.getElementById('editTitreT');
  if (editTitreInput) {
    editTitreInput.addEventListener('input', () => {
      const err = document.getElementById('serverErrorEditTask');
      if (err) err.remove();
    });
  }

});

function ouvrirSupprimerMembre(idProjet, idUtilisateur) {
  document.getElementById('deleteMemberProjetId').value = idProjet;
  document.getElementById('deleteMemberUserId').value = idUtilisateur;
  openModal('confirmDeleteMemberOverlay');
}

const addMemberForm = document.querySelector('#addMemberOverlay form');
if (addMemberForm) {
  addMemberForm.addEventListener('submit', function(e) {
    const email = this.querySelector('[name="email"]');
    const errDiv = document.getElementById('memberEmailError');
    if (!email.value.trim()) {
      errDiv.style.display = 'block';
      e.preventDefault();
    } else {
      errDiv.style.display = 'none';
    }
  });
}

<?php if ($editProjetData): ?>

document.addEventListener('DOMContentLoaded', function() {
  document.getElementById('editProjectId').value    = '<?= $editProjetData['idProjet'] ?>';
  document.getElementById('editTitreP').value       = '<?= htmlspecialchars(addslashes($editProjetData['titreP'])) ?>';
  document.getElementById('editDescriptionP').value = '<?= htmlspecialchars(addslashes($editProjetData['descriptionP'])) ?>';
  document.getElementById('editDateLimiteP').value  = '<?= $editProjetData['dateLimiteP'] ?>';
});

<?php endif; ?>

<?php if ($editTacheData): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('editTacheId').value       = '<?= $editTacheData['idTache'] ?>';
    document.getElementById('editTitreT').value        = '<?= htmlspecialchars(addslashes($editTacheData['titreT'])) ?>';
    document.getElementById('editDescriptionT').value  = '<?= htmlspecialchars(addslashes($editTacheData['descriptionT'])) ?>';
    document.getElementById('editPriorite').value      = '<?= $editTacheData['priorite'] ?>';
    document.getElementById('editDateLimite').value    = '<?= $editTacheData['dateLimite'] ?>';
    document.getElementById('editIdUtilisateur').value = '<?= $editTacheData['idUtilisateur'] ?>';
    const prereqSelect = document.querySelector('#modifierTacheOverlay [name="idTachePrerequis"]');
    if (prereqSelect) prereqSelect.value = '<?= $editTacheData['idTachePrerequis'] ?>';
});
<?php endif; ?>

function ouvrirAbandonTache(idTache) {
  document.getElementById('abandonTacheId').value = idTache;
  openModal('confirmAbandonOverlay');
}

function ouvrirSupprimerTache(idTache) {
  document.getElementById('deleteTaskId').value = idTache;
  openModal('confirmDeleteTaskOverlay');
}

function ouvrirRejeterTache(idTache) {
  document.getElementById('rejeterTacheId').value = idTache;
  document.getElementById('rejeterTacheOverlay').classList.add('open');
}

</script>

</body>
</html>
