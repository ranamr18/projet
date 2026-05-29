<?php
$activePage = 'parametres';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/ProjetController.php';
require_once __DIR__ . '/../../models/UtilisateurModel.php';

if (!isset($_SESSION['idUtilisateur'])) {
    header("Location: Connexion.php");
    exit();
}

$idUser = $_SESSION['idUtilisateur'];
$controller = new UtilisateurController();
$model = new UtilisateurModel();
$user = $model->getUtilisateurParId($idUser);

// Pour le lien tableau de bord dans la sidebar
$projetController = new ProjetController();
$projets = $projetController->getProjetsUtilisateur($idUser);
$defaultProject = null;
if (!empty($projets)) {
    $random = $projets[array_rand($projets)];
    $defaultProject = $random['idProjet'];
}

$errorInfo = ''; $successInfo = '';
$errorPw   = ''; $successPw   = '';

/* ===== UPDATE PRENOM ===== */
if (isset($_POST['update_prenom'])) {
    $prenom = trim($_POST['prenom'] ?? '');
    if (!$prenom) {
        $errorInfo = "Le prénom est obligatoire.";
    } elseif (!preg_match('/^[a-zA-ZÀ-ÿ\s]+$/', $prenom)) {
        $errorInfo = "Le prénom doit contenir uniquement des lettres.";
    } else {
        $result = $controller->modifierProfilUtilisateur($idUser, $prenom, $user['email']);
        if (!$result['success']) { $errorInfo = $result['message']; }
        else { $successInfo = "Prénom mis à jour !"; $user['prenom'] = $prenom; }
    }
}

/* ===== UPDATE EMAIL ===== */
if (isset($_POST['update_email'])) {
    $email = trim($_POST['email'] ?? '');
    if (!$email) {
        $errorInfo = "Email obligatoire.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errorInfo = "Email invalide, doit être du type exemple@domaine.com";
    } else {
        $userActuel = $model->getUtilisateurParId($idUser);
        $result = $controller->modifierProfilUtilisateur($idUser, $userActuel['prenom'], $email);
        if (!$result['success']) { $errorInfo = $result['message']; }
        else { $successInfo = "Email mis à jour !"; $user['email'] = $email; }
    }
}

/* ===== UPDATE PASSWORD ===== */
if (isset($_POST['update_pw'])) {
    $current = trim($_POST['currentPw'] ?? '');
    $new     = trim($_POST['newPw']     ?? '');
    $confirm = trim($_POST['confirmPw'] ?? '');
    if (!$current || !$new || !$confirm) {
        $errorPw = "Tous les champs sont obligatoires.";
    } elseif (strlen($new) < 8) {
        $errorPw = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif ($new !== $confirm) {
        $errorPw = "Les mots de passe ne correspondent pas.";
    } else {
        $result = $controller->changerMotDePasse($idUser, $current, $new);
        if ($result['success']) { $successPw = $result['message']; }
        else { $errorPw = $result['message']; }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>KanPro – Paramètres</title>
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
.topbar { display: flex; align-items: center; gap: 16px; margin-bottom: 20px; }
.page-title { font-size: 1.3rem; font-weight: 700; color: #1a0a3d; }
.page-subtitle { font-size: 0.75rem; color: #a090c0; margin-top: 2px; }

.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
.panel {
  background: #fff; border-radius: 18px;
  border: 1.5px solid #e6e6ee;;
  box-shadow: 0 2px 12px rgba(86,5,108,0.08); overflow: hidden;
   height: 100%;
}
.panel-header {
  display: flex; align-items: center; gap: 10px;
  padding: 18px 24px 16px; border-bottom: 1px solid #e8d5ff;
}
.panel-header svg { width: 18px; height: 18px; color: #56056c; }
.panel-header h3 { font-size: 0.88rem; font-weight: 700; color: #2d1a6e; }
.panel-body { padding: 22px 24px 26px; }
.field { margin-bottom: 16px; }
.field:last-of-type { margin-bottom: 0; }
.field label {
  display: block; font-size: 0.68rem; font-weight: 700;
  color: #56056c; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 7px;
}
.input-wrap { position: relative; }
.input-wrap input {
  width: 100%; padding: 11px 18px;
  border: 1.5px solid #ddd9f7; border-radius: 30px;
  font-family: 'Sora', sans-serif; font-size: 0.82rem;
  font-weight: 500; color: #2d1a6e; background: #f8f5ff;
  outline: none; transition: border-color 0.2s, box-shadow 0.2s;
}
.input-wrap input::placeholder { color: #c0b8e8; }
.input-wrap input:focus {
  border-color: #56056c;
  box-shadow: 0 0 0 3px rgba(86,5,108,0.12); background: #fff;
}
.msg {
  display: none; font-size: 0.72rem; text-align: center;
  border-radius: 10px; padding: 8px 14px; margin-bottom: 14px;
}
.msg.error   { background: #fff0f4; color: #c03060; border: 1px solid #f5c0d0; }
.msg.success { background: #edfff5; color: #2e7d52; border: 1px solid #a8f0c6; }
.msg.show { display: block; }
.btn-save {
  width: 100%; padding: 12px; margin-top: 18px;
  background: var(--primary); color: #fff; border: none; border-radius: 30px;
  font-family: 'Sora', sans-serif; font-size: 0.8rem;
  font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase;
  cursor: pointer; box-shadow: 0 6px 18px rgba(86,5,108,0.4);
  transition: opacity 0.2s, transform 0.12s;
}
.btn-save:hover { opacity: 0.88; }
.btn-save:active { transform: scale(0.97); }
</style>
</head>
<body>
<div class="app">

  <?php include __DIR__ . '/../../views/projet/sidebar.php'; ?>


  
  <main class="main">
    <div class="topbar">
      <div>
        <div class="page-title">Paramètres</div>
        <div class="page-subtitle">Je gère mes informations personnelles</div>
      </div>
    </div>

    <div class="grid">

      <!-- Informations personnelles -->
      <div class="panel">
        <div class="panel-header">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
          </svg>
          <h3>Informations personnelles</h3>
        </div>
        <div class="panel-body">

          <?php if (!empty($successInfo)): ?>
            <div class="msg success show"><?= $successInfo ?></div>
          <?php elseif (!empty($errorInfo)): ?>
            <div class="msg error show"><?= $errorInfo ?></div>
          <?php endif; ?>

          <div class="field">
            <label>Modifier le Prénom</label>
            <form method="POST">
              <div class="input-wrap">
                <input type="text" name="prenom" placeholder="Votre nouveau prénom"/>
              </div>
              <button class="btn-save" type="submit" name="update_prenom">ENREGISTRER</button>
            </form>
          </div>

          <div class="field">
            <label>Modifier l'Adresse email</label>
            <form method="POST">
              <div class="input-wrap">
                <input type="email" name="email" placeholder="exemple@gmail.com"/>
              </div>
              <button class="btn-save" type="submit" name="update_email">ENREGISTRER</button>
            </form>
          </div>

        </div>
      </div>

      <!-- Mot de passe -->
      <div class="panel">
        <div class="panel-header">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <rect x="3" y="11" width="18" height="11" rx="2"/>
            <path d="M7 11V7a5 5 0 0110 0v4"/>
          </svg>
          <h3>Mot de passe</h3>
        </div>
        <div class="panel-body">

          <?php if (!empty($successPw)): ?>
            <div class="msg success show"><?= $successPw ?></div>
          <?php elseif (!empty($errorPw)): ?>
            <div class="msg error show"><?= $errorPw ?></div>
          <?php endif; ?>

          <div class="field">
            <form method="POST">
              <label>Mot de passe actuel</label>
              <div class="input-wrap">
                <input type="password" name="currentPw" placeholder="••••••••"/>
              </div>

              <div class="field" style="margin-top:16px;">
                <label>Nouveau mot de passe</label>
                <div class="input-wrap">
                  <input type="password" name="newPw" placeholder="Minimum 8 caractères"/>
                </div>
              </div>

              <div class="field">
                <label>Confirmer le nouveau mot de passe</label>
                <div class="input-wrap">
                  <input type="password" name="confirmPw" placeholder="Retapez le mot de passe"/>
                </div>
              </div>

              <button class="btn-save" type="submit" name="update_pw">METTRE À JOUR</button>
            </form>
          </div>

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

function openModal(id) {
  document.getElementById(id).classList.add('open');
}

function closeModal(id) {
  document.getElementById(id).classList.remove('open');
}

</script>

</body>
</html>
