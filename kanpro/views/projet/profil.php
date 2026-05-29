<?php
$activePage = 'profil';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../models/UtilisateurModel.php';
require_once __DIR__ . '/../../controllers/ProjetController.php';
require_once __DIR__ . '/../../controllers/TacheController.php';

if (!isset($_SESSION['idUtilisateur'])) {
    header("Location: Connexion.php");
    exit();
}

$idUser = $_SESSION['idUtilisateur'];

$model = new UtilisateurModel();
$user = $model->getUtilisateurParId($idUser);

if (!$user) {
    die("Utilisateur introuvable");
}

// Pour le lien tableau de bord dans la sidebar
$controller = new ProjetController();
$projets = $controller->getProjetsUtilisateur($idUser);




$tacheController = new TacheController();

/* 🔥 PROJETS */
$mesProjetsCount = $controller->countMesProjets($idUser);
$projetsMembreCount = $controller->countProjetsMembre($idUser);

/* 🔥 TÂCHES */
$tachesCount = $tacheController->countMesTaches($idUser);
$tachesTerminees = $tacheController->countTachesTerminees($idUser);

$defaultProject = null;
if (!empty($projets)) {
    $random = $projets[array_rand($projets)];
    $defaultProject = $random['idProjet'];
}

$initial = strtoupper(substr($user['prenom'], 0, 1));

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>KanPro – Profil</title>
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
 display: flex; flex-direction: column; align-items: center; text-decoration: none; color: inherit;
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
.nav-btn.active { background:var(--primary);
 width: 36px;
  height: 36px;
  border-radius: 10px; }
.nav-btn.active svg { stroke:#fff; }
.nav-btn:hover:not(.active) { background:rgba(255,255,255,0.07); }
.logout-btn {
  width:42px; height:42px; border-radius:12px; border:none; cursor:pointer;
  display:flex; align-items:center; justify-content:center;
  background:transparent; margin-top:auto; text-decoration: none;
  display:flex; align-items:center; justify-content:center;
}
.logout-btn svg { width:20px; height:20px; stroke:#9ca3c4; fill:none; stroke-width:1.8; }
.logout-btn:hover { background:rgba(255,255,255,0.07); }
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

/* ═══ Layout ═══ */
.app { display: flex; height: 100vh; overflow: hidden; }
.main {
  flex: 1; display: flex; flex-direction: column;
  overflow-y: auto; background: #f0eeff; padding: 16px 24px;
}
.topbar { display: flex; align-items: center; gap: 16px; margin-bottom: 36px; }
.page-title { font-size: 1.3rem; font-weight: 700; color: #1a0a3d; }
.page-subtitle { font-size: 0.75rem; color: #a090c0; margin-top: 2px; }

/* ═══ Card profil ═══ */
.profil-card {
  background: #fff;
  border-radius: 24px;
  box-shadow: 0 10px 30px rgba(30,10,80,0.08);
  border: 1px solid rgba(108,63,219,0.12);

  padding: 38px;
  max-width: 620px;
  width: 100%;

  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 20px;
}
.avatar-circle {
  width: 90px; height: 90px; border-radius: 50%;
  background: linear-gradient(135deg, #7c3aed, #d5adf8);
  display: flex; align-items: center; justify-content: center;
  font-size: 2.2rem; font-weight: 800; color: #fff;
  box-shadow: 0 6px 24px rgba(86,5,108,0.35);
}
.profil-info { width: 100%; display: flex; flex-direction: column; gap: 18px; }
.info-row {
  width: 100%; background: #f8f5ff;
  border: 1.5px solid #ddd9f7; border-radius: 18px;
  padding: 18px 24px; display: flex; flex-direction: column; gap: 4px;
}
.info-label { font-size: 0.62rem; font-weight: 700; color: #56056c; text-transform: uppercase; letter-spacing: 0.1em; }
.info-value { font-size: 0.85rem; font-weight: 500; color: #2d1a6e; }
.btn-edit {
  width: 100%; padding: 12px; margin-top: 6px;
  background: var(--primary); color: #fff; border: none; border-radius: 30px;
  font-family: 'Sora', sans-serif; font-size: 0.8rem;
  font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase;
  cursor: pointer; box-shadow: 0 6px 18px rgba(86,5,108,0.4);
  transition: opacity 0.2s, transform 0.12s;
}
.btn-edit:hover { opacity: 0.88; }
.btn-edit:active { transform: scale(0.97);}
.profil-side {
  width: 280px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

/* chaque bloc */
.side-card {
  background: #ffffff;
  border: 1.5px solid #e6ddff;
  border-radius: 18px;
  padding: 18px 20px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.04);
  transition: transform 0.15s ease;
}

.side-card:hover {
  transform: translateY(-2px);
}

/* titre */
.side-title {
  font-size: 13px;
  font-weight: 600;
  color: #6c3fdb;
  margin-bottom: 10px;
  letter-spacing: 0.02em;
}

/* nombre */
.side-value {
  font-size: 18px;
  font-weight: 700;
  color: #1a0a3d;

}
.profile-layout {
  display: flex;
  gap: 32px;
  align-items: flex-start;
  justify-content: center;
}


/* carte stats */
.side-card {
  background: linear-gradient(145deg, #ffffff, #f7f5ff);
  border: 1px solid rgba(108,63,219,0.08);
  border-radius: 20px;
  padding: 20px;
  box-shadow: 0 8px 18px rgba(0,0,0,0.05);

  transition: 0.2s ease;
}

.side-card:hover {
  transform: translateY(-3px);
}


.profile-link.active .avatar {
  outline: 2px solid white;
  box-shadow: 0 0 0 3px var(--primary);
}

</style>
</head>
<body>
<div class="app">

  <?php include __DIR__ . '/../../views/projet/sidebar.php'; ?>

  <main class="main">

  <div class="topbar">
    <div>
      <div class="page-title">Profil</div>
      <div class="page-subtitle">Mon espace KanPro — Mon profil & mon activité</div>
    </div>
  </div>

  <div class="profile-layout">

    <!-- LEFT : profil -->
    <div class="profil-card">
      <div class="avatar-circle"><?= $initial ?></div>

      <div class="profil-info">
        <div class="info-row">
          <div class="info-label">Prénom</div>
          <div class="info-value"><?= htmlspecialchars($user['prenom']) ?></div>
        </div>

        <div class="info-row">
          <div class="info-label">Adresse email</div>
          <div class="info-value"><?= htmlspecialchars($user['email']) ?></div>
        </div>
      </div>

      <button class="btn-edit"
        onclick="window.location.href='/kanpro/views/projet/parametres.php'">
        MODIFIER MES INFORMATIONS
      </button>
    </div>

    <!-- RIGHT : stats -->
    <div class="profil-side">

      <div class="side-card">
        <div class="side-title">📁 Mes projets</div>
        <div class="side-value"><?= $mesProjetsCount ?></div>
      </div>

      <div class="side-card">
        <div class="side-title">👥 Projets auxquels je participe</div>
        <div class="side-value"><?= $projetsMembreCount ?></div>
      </div>

      <div class="side-card">
        <div class="side-title">📌 Mes tâches</div>
        <div class="side-value"><?= $tachesCount ?></div>
      </div>

      <div class="side-card">
        <div class="side-title">✔ Tâches terminées</div>
        <div class="side-value"><?= $tachesTerminees ?></div>
      </div>

    </div>

  </div>

</main>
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
</script> 

</body>
</html>
