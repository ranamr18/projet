<?php
$activePage = 'liste';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/TacheController.php';
require_once __DIR__ . '/../../controllers/ProjetController.php';
require_once __DIR__ . '/../../models/ProjetModel.php';
require_once __DIR__ . '/../../models/UtilisateurModel.php';

if (!isset($_SESSION['idUtilisateur'])) {
    header('Location: /kanpro/views/auth/Connexion.php');
    exit;
}

$idUser          = $_SESSION['idUtilisateur'];
$tacheController = new TacheController();
$projetController= new ProjetController();
$projetModel     = new ProjetModel();
$userModel       = new UtilisateurModel();

$user = $userModel->getUtilisateurParId($idUser);
$projets = $projetController->getProjetsUtilisateur($idUser);
$defaultProject = !empty($projets) ? $projets[0]['idProjet'] : null;

// Projet sélectionné
$idProjet = $_GET['idProjet'] ?? $defaultProject;
$projet   = $idProjet ? $projetModel->getProjetParId($idProjet) : null;

// ── POST actions ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;

    if ($action === 'modifier_statut') {
        $tacheController->modifierStatut($_POST['idTache'], $_POST['statut'], $idUser);
        header('Location: /kanpro/views/tache/kanban.php?idProjet=' . $idProjet);
        exit;
    }

    if ($action === 'supprimer_tache') {
        $result = $tacheController->supprimerTache($_POST['idTache'], $idUser);
        if ($result['success']) {
            $_SESSION['message'] = '🗑 Tâche supprimée';
        } else {
            $_SESSION['error'] = '❌ ' . $result['message'];
        }
        header('Location: /kanpro/views/tache/kanban.php?idProjet=' . $idProjet);
        exit;
    }

    if ($action === 'modifier_tache') {
        $data = [
            'titreT'           => trim($_POST['titreT']),
            'descriptionT'     => trim($_POST['descriptionT'] ?? ''),
            'priorite'         => $_POST['priorite'] ?? 'moyenne',
            'dateLimite'       => $_POST['dateLimite'],
            'idUtilisateur'    => !empty($_POST['idUtilisateur']) ? $_POST['idUtilisateur'] : null,
            'idTachePrerequis' => !empty($_POST['idTachePrerequis']) ? $_POST['idTachePrerequis'] : null,
        ];
        $result = $tacheController->modifierTache($_POST['idTache'], $data, $idUser);
        if ($result['success']) {
            $_SESSION['message'] = '✅ Tâche modifiée';
        } else {
            $_SESSION['error'] = '❌ ' . $result['message'];
        }
        header('Location: /kanpro/views/tache/kanban.php?idProjet=' . $idProjet);
        exit;
    }
}

// ── Données ───────────────────────────────────────────────
$taches = $idProjet ? $tacheController->getTachesParProjet($idProjet) : [];

// Membres du projet pour le select "assigner à"
$membres = [];
$estAdmin = false;
if ($idProjet) {
    $stmt = $projetModel->conn->prepare(
        "SELECT u.idUtilisateur, u.prenom, u.email, m.role
         FROM MembreProjet m
         JOIN Utilisateur u ON m.idUtilisateur = u.idUtilisateur
         WHERE m.idProjet = :id"
    );
    $stmt->execute([':id' => $idProjet]);
    $membres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Vérifier si l'utilisateur est admin de ce projet

foreach ($membres as $m) {
    if ($m['idUtilisateur'] == $idUser && $m['role'] === 'Administrateur') {
        $estAdmin = true;
        break;
    }
}
}

// Grouper par statut
$colonnes = [
    'À faire'    => [],
    'En cours'   => [],
    'Terminé'    => [],
];
foreach ($taches as $t) {
    $s = $t['statut'] ?? 'À faire';
    if ($s === 'En attente de validation') $s = 'En cours';
    if (!isset($colonnes[$s])) $s = 'À faire';
    $colonnes[$s][] = $t;
}

$prioriteLabel = [
    'Faible'  => '🟢',
    'Moyenne' => '🟡',
    'Haute'   => '🔴'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>KanPro — Kanban</title>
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
}

/* ── Sidebar (identique liste_clean) ── */
.sidebar { width:88px; height:100vh; background:var(--sidebar); display:flex; flex-direction:column; align-items:center; padding:20px 0; }
.profile-link { display:flex; flex-direction:column; align-items:center; text-decoration:none; color:inherit; }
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



/* ── Layout ── */
.window { width:100vw; height:100vh; display:flex; overflow:hidden; }
.main   { flex:1; display:flex; flex-direction:column; overflow:hidden; }

/* ── Topbar ── */
.topbar { display:flex; align-items:center; gap:14px; padding:18px 24px 14px; }
.topbar-title { font-size:16px; font-weight:700; color:var(--text); flex:1; }
.project-select { height:38px; padding:0 12px; border:1.5px solid var(--border); border-radius:10px; font-family:'Sora',sans-serif; font-size:13px; color:var(--text); background:#fff; outline:none; cursor:pointer; }

.back-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  font-weight: 600;
  color: var(--primary);
  text-decoration: none;
  padding: 6px 12px;
  border-radius: 10px;
  background: var(--primary-light);
  transition: all 0.2s;
}

.back-btn:hover {
  background: var(--primary);
  color: #fff;
}

/* ── Alertes ── */
.content-wrap { flex:1; overflow-y:auto; padding:0 24px 24px; }
.alert { padding:12px 16px; border-radius:10px; margin-bottom:14px; font-size:13px; }
.alert-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
.alert-error   { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }

/* ── Kanban board ── */
.kanban-board { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; height:calc(100vh - 120px); }
.kanban-col { border-radius:20px; display:flex; flex-direction:column; overflow:hidden; }
.col-afaire  { background:#f5f0ff; border:1.5px solid #d8ccf7; }
.col-encours { background:#fff8e6; border:1.5px solid #f5dfa0; }
.col-termine { background:#e8faf0; border:1.5px solid #a8dfbc; }

.col-head { display:flex; align-items:center; gap:10px; padding:14px 16px 12px; border-bottom:1.5px solid; }
.col-afaire  .col-head { border-color:#d8ccf7; }
.col-encours .col-head { border-color:#f5dfa0; }
.col-termine .col-head { border-color:#a8dfbc; }

.col-dot { width:10px; height:10px; border-radius:50%; flex-shrink:0; }
.dot-afaire  { background:#7c3aed; }
.dot-encours { background:#d97706; }
.dot-termine { background:#059669; }

.col-head-title { font-size:13px; font-weight:700; color:var(--text); flex:1; }
.col-head-count { background:#fff; border-radius:20px; padding:2px 9px; font-size:12px; font-weight:700; color:var(--text-muted); border:1px solid var(--border); }

.col-body { flex:1; padding:10px; overflow-y:auto; display:flex; flex-direction:column; gap:8px; }
.col-body::-webkit-scrollbar { width:4px; }
.col-body::-webkit-scrollbar-thumb { background:#c4bfdf; border-radius:4px; }

/* ── Carte tâche ── */
.task-card { background:#fff; border-radius:14px; padding:14px; border:1px solid var(--border); display:flex; flex-direction:column; gap:6px; }
.task-card-head { display:flex; align-items:start; justify-content:space-between; gap:8px; }
.task-card-title { font-size:13px; font-weight:700; color:var(--text); flex:1; }
.task-card-desc { font-size:11px; color:var(--text-muted); line-height:1.5; }
.task-card-meta { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.task-badge { font-size:10px; font-weight:600; padding:2px 8px; border-radius:20px; }
.badge-faible   { background:#e8f5e9; color:#2e7d32; }
.badge-moyenne { background:#fff8e1; color:#f57f17; }
.badge-haute   { background:#fce4ec; color:#c62828; }
.task-date { font-size:10px; color:#8b7fc0; font-family:'JetBrains Mono',monospace; }
.task-assignee { font-size:10px; color:var(--text-muted); }

.task-abandonnee {
    background: #fee2e2;
  color: #b91c1c;
  padding: 6px 10px;
  border-radius: 8px;
  font-weight: 600;
  font-size: 12px;
  margin-bottom: 8px;
  display: inline-block;
}

.btn-bloque {
    background: #f1f0f8;
    color: #9ca3c4;
    font-size: 10px;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 20px;
    cursor: not-allowed;
    display: inline-block;
}

/* Boutons statut */
.task-actions { display:flex; gap:6px; flex-wrap:wrap; margin-top:4px; }
.btn-statut {
    font-size:10px; font-weight:600; padding:4px 10px; border-radius:20px; border:none;
    cursor:pointer; font-family:'Sora',sans-serif; transition:opacity 0.15s;
}
.btn-statut:hover { opacity:0.8; }
.btn-afaire  { background:#ede9fe; color:#7c3aed; }
.btn-encours { background:#fef3c7; color:#d97706; }
.btn-termine { background:#d1fae5; color:#059669; }
.btn-edit    { background:var(--primary-light); color:var(--primary); }
.btn-del     { background:#fce4ec; color:#c62828; }

/* ── Modale ── */
.modal {
    background:#fff; border-radius:22px; padding:36px 36px 30px;
    width:500px; max-width:95vw;
    box-shadow:0 24px 80px rgba(60,20,120,0.22);
      margin: auto; /* IMPORTANT */
        position: relative;
}
.modal-overlay {
    position:fixed; inset:0; background:rgba(20,10,50,0.45); backdrop-filter:blur(4px);
    display:none; align-items:center; justify-content:center; z-index:100;
}
.modal-overlay.open { display:flex; }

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
.modal-actions { display:flex; gap:12px; justify-content:center; margin-top:20px; }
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
.confirm-modal { text-align:center; max-width:360px; }
.confirm-icon { width:52px; height:52px; background:#fff0f0; border-radius:14px; display:flex; align-items:center; justify-content:center; margin:0 auto 16px; }
.confirm-icon svg { width:24px; height:24px; stroke:#e03e3e; fill:none; stroke-width:2; }

.btn-soumettre {
    background: #dcfce7;   /* vert très clair */
    color: #16a34a;        /* vert foncé */
    border: 1px solid #86efac;
}

.btn-soumettre:hover {
    background: #16a34a;
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(22,163,74,0.25);
}
</style>
</style>
</head>
<body>

<div class="window">
  <?php require_once __DIR__ . '/../../views/projet/sidebar.php'; ?>

  <div class="main">

    
    <!-- Topbar -->
    <div class="topbar">
      <a href="/kanpro/views/projet/liste_clean.php?view=detail&idProjet=<?= $_GET['idProjet'] ?>" class="back-btn">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <polyline points="15 18 9 12 15 6"/>
          </svg>
          Retour
        </a>
      <div class="topbar-title">Tableau Kanban</div>
      <!-- Sélecteur de projet via GET -->
      
    </div>

    <div class="content-wrap">
      <!-- Alertes -->
      <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); ?>
      <?php endif; ?>
      <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['error']) ?></div>
        <?php unset($_SESSION['error']); ?>
      <?php endif; ?>

      <?php if (!$projet): ?>
        <div style="text-align:center;padding:60px;color:var(--text-muted);">Aucun projet disponible.</div>
      <?php else: ?>

      <!-- Board -->
      <div class="kanban-board">
        <?php
        $colConfig = [
            'À faire'  => ['class'=>'col-afaire',  'dot'=>'dot-afaire',  'label'=>'À faire'],
            'En cours' => ['class'=>'col-encours', 'dot'=>'dot-encours', 'label'=>'En cours'],
            'Terminé'  => ['class'=>'col-termine', 'dot'=>'dot-termine', 'label'=>'Terminé'],
        ];
        foreach ($colonnes as $statut => $tachesDuStatut):
            $cfg = $colConfig[$statut];
        ?>
        <div class="kanban-col <?= $cfg['class'] ?>">
          <div class="col-head">
            <div class="col-dot <?= $cfg['dot'] ?>"></div>
            <div class="col-head-title"><?= $cfg['label'] ?></div>
            <div class="col-head-count"><?= count($tachesDuStatut) ?></div>
          </div>
          <div class="col-body">
            <?php if (empty($tachesDuStatut)): ?>
              <div style="color:var(--text-muted);font-size:12px;text-align:center;padding:20px;">
                Aucune tâche
              </div>
            <?php endif; ?>

            <?php foreach ($tachesDuStatut as $t): ?>
              
            <div class="task-card">
              <?php 
$cacheFile = __DIR__ . '/../../cache/reattribuer_' . $t['idTache'] . '.json';
if (empty($t['idUtilisateur']) && file_exists($cacheFile)): 
?>
  <div class="task-abandonnee">🚫 Tâche abandonnée</div>
<?php endif; ?>

<?php if (($t['statut'] ?? '') === 'En attente de validation'): ?>
    <div class="task-abandonnee" style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;">
        ⏳ En attente de validation
    </div>
<?php endif; ?>

              <div class="task-card-head">
                <div class="task-card-title"><?= htmlspecialchars($t['titreT']) ?></div>
                <?= $prioriteLabel[$t['priorite']] ?? '🟡' ?>
              </div>
              <?php if (!empty($t['descriptionT'])): ?>
                <div class="task-card-desc"><?= htmlspecialchars(substr($t['descriptionT'],0,80)) ?></div>
              <?php endif; ?>
              <div class="task-card-meta">
                <span class="task-badge badge-<?= $t['priorite'] ?? 'Moyenne' ?>">
                  <?= ucfirst($t['priorite'] ?? 'Moyenne') ?>
                </span>
                <span class="task-date">📅 <?= date('d/m/Y', strtotime($t['dateLimite'])) ?></span>
<?php if ($t['dateLimite'] > $projet['dateLimiteP'] && ($t['statut'] ?? '') !== 'Terminé'): ?>
  <span style="background:#fee2e2;color:#b91c1c;font-size:10px;font-weight:700;padding:2px 7px;border-radius:10px;">⚠ Hors délai</span>
<?php endif; ?>
                <?php if (!empty($t['prenom'])): ?>
  <span class="task-assignee">👤 <?= htmlspecialchars($t['prenom']) ?></span>
<?php elseif (empty($t['idUtilisateur'])): ?>
  <span class="task-assignee" style="color:var(--text-muted);">👤 Non assignée</span>
<?php endif; ?>
              </div>

              <!-- Boutons changer statut -->
               <?php
                $peutChanger = $estAdmin || (!empty($t['idUtilisateur']) && $t['idUtilisateur'] == $idUser);
              ?>
              <?php
$peutChanger = $estAdmin || (!empty($t['idUtilisateur']) && $t['idUtilisateur'] == $idUser);

$statutReel = $t['statut'] ?? 'À faire';
$cible = $estAdmin ? 'Terminé' : 'En attente de validation';
$label = $estAdmin ? 'Terminé ✓' : 'Soumettre ✓';

$prereqBloque = false;
if (!empty($t['idTachePrerequis'])) {
    foreach ($taches as $tCheck) {
        if ($tCheck['idTache'] == $t['idTachePrerequis']) {
            if ($tCheck['statut'] !== 'Terminé') {
                $prereqBloque = true;
            }
            break;
        }
    }
}
?>

<?php if ($peutChanger && $statutReel !== 'Terminé'): ?>
<div class="task-actions">

    <!-- 🔵 CAS 1 : À FAIRE -->
    <?php if ($statutReel === 'À faire'): ?>
        <?php if ($prereqBloque): ?>
            <span class="btn-bloque">🔒 Bloquée</span>
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="action" value="modifier_statut">
                <input type="hidden" name="idTache" value="<?= $t['idTache'] ?>">
                <input type="hidden" name="statut" value="En cours">
                <input type="hidden" name="idProjet" value="<?= $idProjet ?>">

                <button type="submit" class="btn-statut btn-encours">
                    En cours
                </button>
            </form>
        <?php endif; ?>
    <?php endif; ?>


    <!-- 🟡 CAS 2 : EN COURS / EN ATTENTE -->
    <?php if ($statutReel === 'En cours' || $statutReel === 'En attente de validation'): ?>

        <!-- 👑 ADMIN → direct Terminé -->
        <?php if ($estAdmin): ?>
            <form method="POST">
                <input type="hidden" name="action" value="modifier_statut">
                <input type="hidden" name="idTache" value="<?= $t['idTache'] ?>">
                <input type="hidden" name="statut" value="Terminé">
                <input type="hidden" name="idProjet" value="<?= $idProjet ?>">

                <button type="submit" class="btn-statut btn-termine">
                    Terminé ✓
                </button>
            </form>

        <!-- 👤 MEMBRE → soumettre -->
        <?php else: ?>
            <button type="button"
                    class="btn-statut btn-soumettre"
                    onclick="ouvrirSoumettreTache(<?= $t['idTache'] ?>)">
                Soumettre ✓
            </button>
        <?php endif; ?>

    <?php endif; ?>

</div>
<?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ── Modale modifier tâche ── -->
<div class="modal-overlay" id="modifierTacheOverlay">
  <div class="modal">
    <div class="modal-title">Modifier la tâche</div>
    <div class="modal-sub">Modifiez les informations de la tâche.</div>
    <form method="POST" action="/kanpro/views/tache/kanban.php?idProjet=<?= $idProjet ?>">
      <input type="hidden" name="action"   value="modifier_tache">
      <input type="hidden" name="idTache"  id="editTacheId">
      <input type="hidden" name="idProjet" value="<?= $idProjet ?>">

      <div class="form-row">
        <div class="form-group" style="flex:2">
          <label class="form-label">Titre *</label>
          <input type="text" name="titreT" id="editTitreT" class="form-input" required>
        </div>
        <div class="form-group">
          <label class="form-label">Priorité</label>
          <select name="priorite" id="editPriorite" class="form-input">
            <option value="Faible">🟢 Faible</option>
            <option value="Moyenne">🟡 Moyenne</option>
            <option value="Haute">🔴 Haute</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="descriptionT" id="editDescriptionT" class="form-textarea"></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Date limite *</label>
          <input type="date" name="dateLimite" id="editDateLimite" class="form-input" required>
        </div>
        <div class="form-group">
          <label class="form-label">Assigner à</label>
          <select name="idUtilisateur" id="editIdUtilisateur" class="form-input">
            <option value="">— Aucun —</option>
            <?php foreach ($membres as $m): ?>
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
        <a href="/kanpro/views/tache/kanban.php?idProjet=<?= $idProjet ?>"
           class="btn-cancel">Annuler</a>
        <button type="submit" class="btn-submit">Enregistrer</button>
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

<div class="modal-overlay" id="soumettreTacheOverlay">
  <div class="modal confirm-modal">

    <div class="confirm-icon" style="background:#e8f5e9;">
      <svg viewBox="0 0 24 24" style="stroke:#16a34a;">
        <polyline points="20 6 9 17 4 12"/>
      </svg>
    </div>

    <div class="modal-title">Soumettre la tâche</div>
    <div class="modal-sub">
      Êtes-vous sûr de vouloir soumettre cette tâche pour validation ?
    </div>

    <form method="POST">
      <input type="hidden" name="action" value="modifier_statut">
      <input type="hidden" name="idTache" id="soumettreTacheId">
      <input type="hidden" name="statut" value="En attente de validation">
      <input type="hidden" name="idProjet" value="<?= $idProjet ?>">

      <div class="modal-actions">
        <button type="button"
                class="btn-cancel"
                onclick="closeModal('soumettreTacheOverlay')">
          Annuler
        </button>

        <button type="submit"
                class="btn-submit"
                style="background:#16a34a; box-shadow:0 4px 14px rgba(22,163,74,0.28);">
          Confirmer ✓
        </button>
      </div>
    </form>

  </div>
</div>

<script>

function openModal(id) {
  document.getElementById(id).classList.add('open');
}
function closeModal(id) {
  document.getElementById(id).classList.remove('open');
}

// Fermer en cliquant sur l'overlay
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('open');
  });
});

function ouvrirModifierTache(id, titre, desc, priorite, date, idUser) {
    document.getElementById('editTacheId').value       = id;
    document.getElementById('editTitreT').value        = titre;
    document.getElementById('editDescriptionT').value  = desc;
    document.getElementById('editPriorite').value      = priorite;
    document.getElementById('editDateLimite').value    = date;
    document.getElementById('editIdUtilisateur').value = idUser;
    document.getElementById('modifierTacheOverlay').classList.add('open');
}

function ouvrirSoumettreTache(idTache) {
  document.getElementById('soumettreTacheId').value = idTache;
  document.getElementById('soumettreTacheOverlay').classList.add('open');
}
</script>

</body>
</html>