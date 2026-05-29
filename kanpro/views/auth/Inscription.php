<?php

require_once __DIR__ . '/../../config/session.php';

require_once __DIR__ . '/../../controllers/UtilisateurController.php'; // adapte le chemin si nécessaire

$errorMsg = '';
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prenom   = trim($_POST['prenom'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm'] ?? '');

    // Vérifications simples
    if (!$prenom || !$email || !$password || !$confirm) {
        $errorMsg = 'Veuillez remplir tous les champs.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Adresse email invalide.';
    } elseif (strlen($password) < 8) {
        $errorMsg = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($password !== $confirm) {
        $errorMsg = 'Les mots de passe ne correspondent pas.';
    } else {
        $controller = new UtilisateurController();
        $result = $controller->sInscrire($prenom, $email, $password); // le mot de passe en clair

        if (!$result['success']) {
        // Si inscription échoue, affiche le message d'erreur renvoyé par le contrôleur
        $errorMsg = $result['message'];
        } else {
        // Si inscription réussie, affiche succès et redirige
        $successMsg = $result['message'];
        header("Location: Connexion.php");
        exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>KanPro – Inscription</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
<style>
/* Mets ici tout ton CSS actuel pour la page inscription */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html, body { height: 100%; width: 100%; }

body {
  font-family: 'Poppins', sans-serif;
  min-height: 100vh;

  background: linear-gradient(135deg, #dcd2ff 0%, #c4b5fd 40%, #b39df3 100%);
  
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;

  position: relative;
  overflow: hidden;
}
body::before {
  content: "";
  position: absolute;
  top: -20%;
  right: -10%;
  width: 70%;
  height: 140%;

  background: rgba(255, 255, 255, 0.3);
  border-radius: 50%;

  transform: rotate(20deg);
}

body::after {
  content: "";
  position: absolute;
  bottom: -30%;
  left: -10%;
  width: 60%;
  height: 120%;

  background: rgba(255, 255, 255, 0.15);
  border-radius: 50%;

  transform: rotate(-20deg);
}

nav a {
  text-decoration: none; font-size: 0.68rem; font-weight: 600;
  letter-spacing: 0.16em; text-transform: uppercase;
  color: #3d2b8a; transition: color 0.2s;
}
nav a:hover { color: #fff; }
.card {
  
  width: 400px;
  flex-shrink: 0;
  background: #ffffff;
  border-radius: 24px;
  box-shadow: 0 0 15px 4px rgba(180, 120, 255, 0.35),
            0 0 40px 10px rgba(160, 100, 240, 0.2),
            0 0 70px 20px rgba(140, 80, 220, 0.1);
border: 1.5px solid rgba(180, 140, 255, 0.5);
  padding: 15px 25px 15px;
  display: flex;
  flex-direction: column;
  align-items: center;
  position: relative;
  animation: popIn 0.6s cubic-bezier(.22,1,.36,1) both;

}
@keyframes popIn {
  from { opacity: 0; transform: scale(0.93) translateY(12px); }
  to   { opacity: 1; transform: scale(1) translateY(0); }
}
.card h2 {
  font-size: 1.4rem; font-weight: 800; color: #5b3fc4;
  letter-spacing: 0.06em; text-transform: uppercase;
  margin-bottom: 8px; text-align: center;
}
.card .subtitle {
  font-size: 0.75rem; color: #a090d0;
  text-align: center; margin-bottom: 26px; letter-spacing: 0.03em;
}
.field { width: 100%; margin-bottom: 8px; }
.field label {
  display: block; font-size: 0.7rem; font-weight: 600;
  color: #5b3fc4; letter-spacing: 0.08em; text-transform: uppercase;
  margin-bottom: 5px; padding-left: 4px;
}
.field input {
  width: 100%; padding: 11px 60px;
  border: 1.5px solid #ddd9f7; border-radius: 30px;
  font-family: 'Poppins', sans-serif; font-size: 0.8rem;
  font-weight: 500; color: #3d2b8a; background: #f5f3ff;
  outline: none; letter-spacing: 0.05em;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.field input::placeholder { color: #c0b8e8; }
.field input:focus {
  border-color: #7c5fc8;
  box-shadow: 0 0 0 3px rgba(124,95,200,0.15);
  background: #fff;
}
.btn-register {
  width: 100%; padding: 10px; margin-top: 8px; margin-bottom: 10px;
  background: linear-gradient(135deg, #5b3fc4, #3d2b8a);
  color: #fff; border: none; border-radius: 30px;
  font-family: 'Poppins', sans-serif; font-size: 0.8rem;
  font-weight: 700; letter-spacing: 0.15em; text-transform: uppercase;
  cursor: pointer; box-shadow: 0 6px 20px rgba(91,63,196,0.45);
  transition: opacity 0.2s, transform 0.12s;
}
.btn-register:hover  { opacity: 0.88; }
.btn-register:active { transform: scale(0.97); }
.login-link {
  font-size: 0.7rem; font-weight: 600; color: #7c5fc8;
  letter-spacing: 0.08em; text-transform: uppercase; text-decoration: none;
}
.login-link:hover { text-decoration: underline; }
.error-msg {
  display: none; width: 100%; font-size: 0.72rem; color: #c03060;
  text-align: center; background: #fff0f4; border-radius: 8px;
  padding: 7px 10px; margin-bottom: 10px;
}
.error-msg.show { display: block; animation: shake 0.3s ease; }
.success-msg {
  display: none; width: 100%; font-size: 0.72rem; color: #2e7d52;
  text-align: center; background: #edfff5; border-radius: 8px;
  padding: 7px 10px; margin-bottom: 10px;
}
.success-msg.show { display: block; }
@keyframes shake {
  0%, 100% { transform: translateX(0); }
  30% { transform: translateX(-5px); }
  70% { transform: translateX(5px); }
}
.divider {
  display: flex; align-items: center; gap: 10px;
  width: 100%; margin: 4px 0 14px;
}
.divider::before, .divider::after {
  content: ''; flex: 1; height: 1px; background: #e0dbf5;
}
.divider span { font-size: 0.65rem; color: #b0a8d8; font-weight: 500; }
</style>
</head>
<body>

<div class="card">
  <h2>Créer un compte</h2>
  <p class="subtitle">Rejoignez KanPro dès maintenant</p>

  <?php if($errorMsg): ?>
    <div class="error-msg show"><?php echo $errorMsg; ?></div>
  <?php elseif($successMsg): ?>
    <div class="success-msg show"><?php echo $successMsg; ?></div>
  <?php else: ?>
    <div class="error-msg" id="errorMsg"></div>
    <div class="success-msg" id="successMsg"></div>
  <?php endif; ?>

  <form method="post" action="">
      <div class="field">
        <label>Prénom</label>
        <input type="text" name="prenom" placeholder="Votre prénom" value="<?php echo htmlspecialchars($_POST['prenom'] ?? ''); ?>"/>
      </div>
      <div class="field">
        <label>Adresse email</label>
        <input type="email" name="email" placeholder="exemple@gmail.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"/>
      </div>
      <div class="field" style="position:relative;">
    <label>Mot de passe</label>
    <input type="password" name="password" id="password" placeholder="Minimum 8 caractères"/>
    <span onclick="togglePassword('password', this)" style="position:absolute; right:18px; bottom:10px; cursor:pointer;">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#b8b0e0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>
    </span>
</div>
<div class="field" style="position:relative;">
    <label>Confirmer le mot de passe</label>
    <input type="password" name="confirm" id="confirm" placeholder="Confirmation"/>
    <span onclick="togglePassword('confirm', this)" style="position:absolute; right:18px; bottom:10px; cursor:pointer;">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#b8b0e0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>
    </span>
</div>
      <button type="submit" class="btn-register">CRÉER MON COMPTE</button>
  </form>

  <div class="divider"><span>ou</span></div>
  <a class="login-link" href="/kanpro/views/auth/Connexion.php">J'ai déjà un compte → Connexion</a>
</div>

</body>
</html>

<script>
function togglePassword(inputId, span) {
    const input = document.getElementById(inputId);
    const svg = span.querySelector('svg');
    if (input.type === 'password') {
        input.type = 'text';
        svg.innerHTML = `
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
            <circle cx="12" cy="12" r="3"/>
            <line x1="2" y1="2" x2="22" y2="22"/>
        `;
    } else {
        input.type = 'password';
        svg.innerHTML = `
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
            <circle cx="12" cy="12" r="3"/>
        `;
    }
}
</script>