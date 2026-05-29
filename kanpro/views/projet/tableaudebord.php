<?php
$activePage = 'tableau';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/ProjetController.php';
require_once __DIR__ . '/../../controllers/TacheController.php';
require_once __DIR__ . '/../../models/UtilisateurModel.php';

if (!isset($_SESSION['idUtilisateur'])) {
    header("Location: /kanpro/index.php?page=login");
    exit();
}

$idUser = $_SESSION['idUtilisateur'];

$modelUser = new UtilisateurModel();
$user = $modelUser->getUtilisateurParId($idUser);

$projetController = new ProjetController();
$tacheController = new TacheController();

$projets = $projetController->getProjetsUtilisateur($idUser);

// Projet par défaut pour le lien sidebar
$defaultProject = null;
if (!empty($projets)) {
    $random = $projets[array_rand($projets)];
    $defaultProject = $random['idProjet'];
}

// Projet sélectionné
if (isset($_GET['idProjet'])) {
    $idProjet = $_GET['idProjet'];
} else {
    $idProjet = $defaultProject;
}

$projetActif = null;
$taches = [];

if ($idProjet) {
    foreach ($projets as $p) {
        if ($p['idProjet'] == $idProjet) {
            $projetActif = $p;
            break;
        }
    }
    $taches = $tacheController->getTachesParProjet($idProjet);
   
}

$total   = $projetController->getTotalTaches($idProjet);
$termine = $projetController->getTachesTerminees($idProjet);
$encours = $projetController->getTachesEnCours($idProjet);
$retard  = $projetController->getTachesEnRetard($idProjet);

$etatProjet = $projetController->verifierAccomplissement($idProjet);
$progress = round($projetController->calculerProgression($idProjet));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>KanPro — Tableau de bord</title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<style>
*, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }

:root {
  --bg:         #eeedf8;
  --sidebar:    #1a0050;
  --primary:    #6c3fdb;
  --primary-hover: #7c4fea;
  --primary-light: #ede8ff;
  --card:       #ffffff;
  --text:       #1a1a2e;
  --text-muted: #7b7a9a;
  --border:     #dddcef;
  --radius:     18px;
  --orange:     #e8820c;
  --green:      #16a34a;
  --red:        #dc2626;
}

html, body { width:100%; height:100%; }
body { font-family:'Sora',sans-serif; background:var(--bg); overflow:hidden; }
.window { width:100vw; height:100vh; display:flex; overflow:hidden; }

/* ═══ Sidebar — copie exacte de liste.php ═══ */
.sidebar {
  width: 88px;
  height: 100vh;
  background: var(--sidebar);
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 20px 0;
}
.profile-link {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-decoration: none;
  color: inherit;
}
.logo-block { display:flex; flex-direction:column; align-items:center; gap:6px; margin-bottom:24px; }
.logo { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; }
.logo svg { width:44px; height:44px; }
.logo-name { font-size:10px; font-weight:700; color:#c4b8f0; letter-spacing:0.08em; text-transform:uppercase; }
.avatar {
  width:36px; height:36px; border-radius:50%;
  background:linear-gradient(135deg,#8b5cf6,#a78bfa);
  display:flex; align-items:center; justify-content:center;
  font-size:13px; font-weight:600; color:#fff; margin-bottom:4px;
}
.avatar-name {
  font-size: 9px;
  color: #9ca3c4;
  margin-bottom: 24px;
  font-weight: 500;
  letter-spacing:0.04em;
}
.nav-icons {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  flex: 1;
  justify-content: flex-start;
  padding-top: 10px;
}
.nav-btn {
  width:42px; height:42px; border-radius:12px; border:none; cursor:pointer;
  display:flex; align-items:center; justify-content:center;
  transition:background 0.18s; background:transparent;
  text-decoration: none;
}
.nav-btn svg { width:20px; height:20px; stroke:#9ca3c4; fill:none; stroke-width:1.8; }
.nav-btn.active { background:var(--primary); }
.nav-btn.active svg { stroke:#fff; }
.nav-btn:hover:not(.active) { background:rgba(255,255,255,0.07); }
.logout-btn {
  width:42px; height:42px; border-radius:12px; border:none; cursor:pointer;
  display:flex; align-items:center; justify-content:center;
  background:transparent; margin-top:auto; text-decoration: none;
}
.logout-btn svg { width:20px; height:20px; stroke:#9ca3c4; fill:none; stroke-width:1.8; }
.logout-btn:hover { background:rgba(255,255,255,0.07); }

/* ═══ Main ═══ */
.main { flex:1; display:flex; flex-direction:column; overflow:hidden; }
.topbar {
  display:flex; align-items:center; justify-content:space-between; padding:18px 24px 14px;
}
.page-title { font-size: 1.3rem; font-weight:700; color:var(--text); }
.page-sub { font-size:12px; color:var(--text-muted); margin-top:2px; }
.btn-projects {
  display:flex; align-items:center; gap:8px;
  background:#fff; border:1.5px solid var(--border); border-radius:12px;
  padding:8px 16px; font-family:'Sora',sans-serif; font-size:13px; font-weight:600;
  color:var(--text); cursor:pointer; transition:all 0.15s;
}
.btn-projects:hover { border-color:var(--primary); color:var(--primary); }
.btn-projects svg { width:16px; height:16px; stroke:currentColor; fill:none; stroke-width:1.8; }
.proj-badge {
  background:var(--primary); color:#fff; font-size:11px; font-weight:700;
  padding:2px 8px; border-radius:20px;
}
.content { flex:1; padding:0 24px 24px; overflow-y:auto; display:flex; flex-direction:column; }
.content::-webkit-scrollbar { width:5px; }
.content::-webkit-scrollbar-thumb { background:#d0ceec; border-radius:4px; }

/* ═══ Layout dashboard ═══ */
.main-layout { display:grid; grid-template-columns:1fr 320px; gap:20px; flex:1; min-height:0; }

.big-table-panel {
  background:var(--card); border-radius:var(--radius);
  box-shadow:0 2px 12px rgba(108,63,219,0.07);
  display:flex; flex-direction:column; overflow:hidden; min-height:0;
}
.table-header {
  padding:18px 20px 14px; border-bottom:1px solid var(--border);
  display:flex; align-items:center; justify-content:space-between;
}
.table-title { font-size:14px; font-weight:700; color:var(--text); }
.table-scroll { overflow-y:auto; flex:1; }
.tasks-table { width:100%; border-collapse:collapse; }
.tasks-table th {
  text-align:left; padding:10px 16px; font-size:11px; font-weight:600;
  color:var(--text-muted); text-transform:uppercase; letter-spacing:0.06em;
  background:#f8f7fd; border-bottom:1px solid var(--border); position:sticky; top:0;
}
.tasks-table td { padding:13px 16px; border-bottom:1px solid var(--border); font-size:13px; color:var(--text); }
.tasks-table tr:last-child td { border-bottom:none; }
.tasks-table tbody tr:hover td { background:#fafafe; }
.badge { display:inline-block; font-size:11px; font-weight:600; padding:3px 10px; border-radius:20px; }
.badge-termine { background:#e8fff3; color:var(--green); }
.badge-encours { background:#fff3e8; color:var(--orange); }
.badge-retard  { background:#fff0f0; color:var(--red); }

.right-panel { display:flex; flex-direction:column; gap:14px; min-height:0; overflow-y:auto; }
.right-panel::-webkit-scrollbar { width:4px; }
.right-panel::-webkit-scrollbar-thumb { background:#d0ceec; border-radius:4px; }

.mini-stats { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.mini-stat {
  background:var(--card); border-radius:14px; padding:14px;
  box-shadow:0 2px 12px rgba(108,63,219,0.07); display:flex; align-items:center; gap:10px;
}
.mini-stat-icon { width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.mini-stat-icon svg { width:17px; height:17px; fill:none; stroke-width:1.8; stroke-linecap:round; }
.mini-stat-icon.violet { background:#ede8ff; } .mini-stat-icon.violet svg { stroke:#6c3fdb; }
.mini-stat-icon.orange { background:#fff3e8; } .mini-stat-icon.orange svg { stroke:var(--orange); }
.mini-stat-icon.green  { background:#e8fff3; } .mini-stat-icon.green svg  { stroke:var(--green); }
.mini-stat-icon.red    { background:#fff0f0; } .mini-stat-icon.red svg    { stroke:var(--red); }
.mini-stat-label { font-size:10px; font-weight:600; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.05em; }
.mini-stat-value { font-size:22px; font-weight:700; color:var(--text); line-height:1.1; }

.progress-panel {
  background:var(--card); border-radius:var(--radius);
  padding:18px 20px; box-shadow:0 2px 12px rgba(108,63,219,0.07);
  display:flex; flex-direction:column; align-items:center;
}
.panel-title { font-size:14px; font-weight:700; color:var(--text); margin-bottom:14px; align-self:flex-start; }
.circle-wrap { position:relative; width:180px; height:180px; margin:0 auto 14px; display:flex; align-items:center; justify-content:center; }
.circle-wrap svg { width:180px; height:180px; transform:rotate(-90deg); position:absolute; }
.circle-bg      { fill:none; stroke:#e8e7f5; stroke-width:18; }
.circle-fill    { fill:none; stroke:#6c3fdb; stroke-width:18; stroke-linecap:butt; transition: stroke-dashoffset 0.6s ease; }
.circle-text { display:flex; flex-direction:column; align-items:center; justify-content:center; position:relative; z-index:1; }
.circle-percent { font-size:36px; font-weight:700; color:var(--text); line-height:1; }
.circle-label   { font-size:11px; color:var(--text-muted); margin-top:4px; }

/* ═══ Modal ═══ */
.modal-overlay {
  position:fixed; inset:0; background:rgba(20,10,50,0.45); backdrop-filter:blur(4px);
  display:flex; align-items:center; justify-content:center;
  z-index:100; opacity:0; pointer-events:none; transition:opacity 0.22s;
}
.modal-overlay.open { opacity:1; pointer-events:all; }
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
.confirm-modal { text-align:center; max-width:360px; }
.confirm-icon { width:52px; height:52px; background:#fff0f0; border-radius:14px; display:flex; align-items:center; justify-content:center; margin:0 auto 16px; }
.confirm-icon svg { width:24px; height:24px; stroke:#e03e3e; fill:none; stroke-width:2; }
.modal-overlay {
  position:fixed; inset:0; background:rgba(0,0,0,0.25); z-index:200;
  display:flex; align-items:center; justify-content:center;
  opacity:0; pointer-events:none; transition:opacity 0.2s;
}
.modal-overlay.open { opacity:1; pointer-events:all; }
.modal-box {
  background:#fff; border-radius:20px; width:420px; max-width:90vw;
  box-shadow:0 8px 40px rgba(108,63,219,0.18); overflow:hidden;
  transform:translateY(16px); transition:transform 0.2s;
}
.modal-overlay.open .modal-box { transform:translateY(0); }
.modal-header {
  padding:20px 24px 14px; border-bottom:1px solid var(--border);
  display:flex; align-items:center; justify-content:space-between;
}
.modal-title { font-size:15px; font-weight:700; color:var(--text); }
.modal-close {
  width:28px; height:28px; border:none; background:#f0eeff; border-radius:8px;
  cursor:pointer; display:flex; align-items:center; justify-content:center;
}
.modal-body {
  max-height: 400px;   /* limite la hauteur */
  overflow-y: auto;    /* active le scroll vertical */
  padding-right: 8px;  /* évite que le texte touche la scrollbar */
}
.modal-close svg { width:14px; height:14px; stroke:#6c3fdb; fill:none; stroke-width:2.2; }
.modal-body { padding:16px 24px 20px; display:flex; flex-direction:column; gap:10px; }
.project-card {
  display:flex; align-items:center; gap:14px; padding:14px 16px;
  border-radius:14px; border:2px solid var(--border); cursor:pointer; transition:all 0.15s;
  text-decoration:none;
}
.project-card:hover { border-color:var(--primary); background:#f5f3ff; }
.project-color { width:14px; height:14px; border-radius:50%; flex-shrink:0; background:#6c3fdb; }
.project-info { flex:1; }
.project-card-name { font-size:13px; font-weight:600; color:var(--text); }
.project-card-meta { font-size:11px; color:var(--text-muted); margin-top:2px; }
</style>
</head>
<body>
<div class="window">

  <!-- Modal projets -->
  <div class="modal-overlay" id="modalProjects" onclick="handleModalClick(event)">
    <div class="modal-box">
      <div class="modal-header">
        <span class="modal-title">Choisir un projet</span>
        <button class="modal-close" onclick="closeModal()">
          <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
      <div class="modal-body">
        <?php if (empty($projets)): ?>
          <div style="text-align:center; padding:20px; color:#7b7a9a;">Aucun projet trouvé</div>
        <?php endif; ?>
        <?php foreach ($projets as $p): ?>
          <a href="/kanpro/views/projet/tableaudebord.php?idProjet=<?= $p['idProjet'] ?>" class="project-card">
            <div class="project-color"></div>
            <div class="project-info">
              <div class="project-card-name"><?= htmlspecialchars($p['titreP']) ?></div>
              <div class="project-card-meta">Projet</div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <?php include __DIR__ . '/../../views/projet/sidebar.php'; ?>

  <div class="main">
    <div class="topbar">
      <div>
        <div class="page-title">Tableau de bord</div>
        <div class="page-sub"><?= htmlspecialchars($projetActif['titreP'] ?? 'Aucun projet') ?></div>
      </div>
      <button class="btn-projects" onclick="openModal()">
        Liste des projets
        <span class="proj-badge"><?= count($projets) ?></span>
      </button>
    </div>

    <div class="content">
      <?php if (empty($projets)): ?>
        <div style="flex:1; display:flex; align-items:center; justify-content:center;">
          <div style="text-align:center;">
            <h2 style="color:#1a1a2e;">Aucun projet disponible</h2>
            <p style="color:#7b7a9a; margin-top:8px;">Créez ou rejoignez un projet pour voir son tableau de bord</p>
          </div>
        </div>
      <?php else: ?>
        <div class="main-layout">

          <!-- Tableau des tâches -->
          <div class="big-table-panel">
            <div class="table-header">
              <span class="table-title">Tâches du projet</span>
            </div>
            <div class="table-scroll">
              <table class="tasks-table">
                <thead>
                  <tr>
                    <th>Tâche</th>
                    <th>Responsable</th>
                    <th>Échéance</th>
                    <th>Statut</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($taches)): ?>
                    <tr><td colspan="4" style="text-align:center; color:#7b7a9a;">Aucune tâche pour ce projet</td></tr>
                  <?php else: ?>
                    <?php foreach ($taches as $t): ?>
                      <?php
                      $isLate = $tacheController->verifierRetard($t['idTache']);
                        $badgeClass = 'badge';
                        if ($t['statut'] == 'Terminé') $badgeClass .= ' badge-termine';
                        elseif ($t['statut'] == 'En cours') $badgeClass .= ' badge-encours';
                        else $badgeClass .= ' badge-retard';
                      ?>
                      <tr>
                        <td><?= htmlspecialchars($t['titreT']) ?></td>
                        <td><?= $t['prenom'] ?? 'Non assigné' ?></td>
                        <td><?= $t['dateLimite'] ?></td>
                       <td>
  <span class="<?= $badgeClass ?>">
    <?= $t['statut'] ?>
  </span>

  <?php if ($isLate): ?>
    <span style="margin-left:8px; font-size:11px; font-weight:600; color:#dc2626;">
      (En retard)
    </span>
  <?php endif; ?>
</td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Panneau droit -->
          <div class="right-panel">
            <div class="mini-stats">
              <div class="mini-stat">
                <div class="mini-stat-icon violet">
                  <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                </div>
                <div><div class="mini-stat-label">Total</div><div class="mini-stat-value"><?= $total ?></div></div>
              </div>
              <div class="mini-stat">
                <div class="mini-stat-icon green">
                  <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <div><div class="mini-stat-label">Terminées</div><div class="mini-stat-value"><?= $termine ?></div></div>
              </div>
              <div class="mini-stat">
                <div class="mini-stat-icon orange">
                  <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div><div class="mini-stat-label">En cours</div><div class="mini-stat-value"><?= $encours ?></div></div>
              </div>
              <div class="mini-stat">
                <div class="mini-stat-icon red">
                  <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </div>
                <div><div class="mini-stat-label">En retard</div><div class="mini-stat-value"><?= $retard ?></div></div>
              </div>
            </div>

            <div class="progress-panel">
              <div class="panel-title">Progression</div>
              <div class="circle-wrap">
                <?php
                  $r = 71; $circ = 2 * M_PI * $r;
                  $offset = $circ - ($progress / 100) * $circ;
                ?>
                <svg viewBox="0 0 180 180">
                  <circle class="circle-bg"   cx="90" cy="90" r="<?= $r ?>"/>
                  <circle class="circle-fill" cx="90" cy="90" r="<?= $r ?>"
                    stroke-dasharray="<?= $circ ?>"
                    stroke-dashoffset="<?= $offset ?>"/>
                </svg>
                <div class="circle-text">
                  <div class="circle-percent"><?= $progress ?>%</div>
                  <div class="circle-label">complété</div>
                </div>
                
              </div>
              <div style="margin-top:10px; font-size:12px; font-weight:600; text-align:center;
color:
<?php
  if ($etatProjet['etat'] == 'accompli') echo '#16a34a';
  elseif ($etatProjet['etat'] == 'rate') echo '#dc2626';
  else echo '#e8820c';
?>
;">
  <?= $etatProjet['message'] ?>
</div>
            </div>
          </div>

        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- MODALE DE DÉCONNEXION -->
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

<script>
function openModal(id = 'modalProjects') {
  document.getElementById(id).classList.add('open');
}

function closeModal(id = 'modalProjects') {
  document.getElementById(id).classList.remove('open');
}

function handleModalClick(e) {
  if (e.target.id === 'modalProjects') closeModal('modalProjects');
}
</script>
</body>
</html>
