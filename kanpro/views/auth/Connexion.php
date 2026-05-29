<?php

require_once __DIR__ . '/../../config/session.php';

require_once __DIR__ . '/../../controllers/UtilisateurController.php'; // adapte le chemin si nécessaire



$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Vérification des champs vides
    if (!$email || !$password) {
        $errorMsg = 'Veuillez remplir tous les champs.';
    } else {
        // Appel du controller pour la connexion
        $controller = new UtilisateurController();
        $result = $controller->seConnecter($email, $password);

        if ($result['success']) {
            // Les sessions sont déjà créées DANS le controller
            header("Location: /kanpro/index.php");
            exit();
        } else {
            // Affiche le message d'erreur renvoyé par le controller
            $errorMsg = $result['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>KanPro – Connexion</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
<style>
/* Ici tu mets exactement ton CSS du design connexion que tu as déjà fourni */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html, body { height: 100%; width: 100%; }
body {
  font-family: 'Poppins', sans-serif;
  min-height: 100vh;

  background: linear-gradient(135deg, #dcd2ff 0%, #c4b5fd 40%, #b39df3 100%);
  
  display: flex;
  flex-direction: column;
  overflow: hidden;
  position: relative;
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

.main {
  flex: 1;
  display: flex;
  flex-direction: row;
  align-items: flex-start;
  justify-content: center;
  gap: 60px;
  padding: 20px 80px 40px;
  padding-top: -40px;
  position: relative;
  z-index: 2;
}

.illus-side {
  flex: 1;
  max-width: 520px;
  display: flex;
  align-items: center;
  justify-content: center;
  
}
.illus-side img {
  width: 70%;
  height: auto;
  max-height: 450px;
  object-fit: cover;
  display: block;
  filter: drop-shadow(0 16px 40px rgba(91, 63, 196, 0.4));
  transform: translate(-150px, 90px); /* -20px vers la gauche, 30px vers le bas */
}
@keyframes floating {
  0%, 100% { transform: translateY(0px); }
  50% { transform: translateY(-12px); }
}

/* CARD BLANCHE avec bordure lumineuse */
.card {
  width: 450px;
  flex-shrink: 0;
  background: #ffffff;
  border-radius: 24px;
  border: 2px solid rgba(180, 140, 255, 0.9);
  box-shadow:
    0 0 10px 2px rgba(160, 100, 255, 0.4),
    0 0 25px 6px rgba(130, 70, 255, 0.2),
    0 10px 30px rgba(0, 0, 0, 0.1);
  padding: 30px 30px 36px;
  display: flex;
  flex-direction: column;
  align-items: center;
  position: relative;
  top: -70px; /* remonte la card de 50px */
  animation: popIn 0.6s cubic-bezier(.22,1,.36,1) both;
}


/* Ligne lumineuse en haut de la card */
.card::before {
  content: '';
  position: absolute;
  top: -1px;
  left: 20%;
  right: 20%;
  height: 2px;
  background: linear-gradient(90deg, transparent, rgba(150, 100, 255, 0.9), transparent);
  border-radius: 2px;
}

@keyframes popIn {
  from { opacity: 0; transform: scale(0.93) translateY(12px); }
  to   { opacity: 1; transform: scale(1) translateY(0); }
}

.card h2 {
  font-size: 1.45rem;
  font-weight: 800;
  color: #5b3fc4;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  margin-bottom: 28px;
  text-align: center;
}

.field { width: 100%; margin-bottom: 14px; }
.field input {
  width: 100%;
  padding: 11px 70px;
  border: 1.5px solid #ddd9f7;
  border-radius: 30px;
  font-family: 'Poppins', sans-serif;
  font-size: 0.78rem;
  font-weight: 500;
  color: #3d2b8a;
  background: #f5f3ff;
  outline: none;
  text-align: center;
  text-transform: none;
  letter-spacing: 0.1em;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.field input::placeholder { color: #b8b0e0; }
.field input:focus {
  border-color: #7c5fc8;
  box-shadow: 0 0 0 3px rgba(124, 95, 200, 0.15);
  background: #fff;
}

.btn-login {
  width: 100%;
  padding: 12px;
  margin-top: 6px;
  margin-bottom: 14px;
  background: linear-gradient(135deg, #5b3fc4, #3d2b8a);
  color: #fff;
  border: none;
  border-radius: 30px;
  font-family: 'Poppins', sans-serif;
  font-size: 0.8rem;
  font-weight: 700;
  letter-spacing: 0.15em;
  text-transform: uppercase;
  cursor: pointer;
  box-shadow: 0 6px 20px rgba(91, 63, 196, 0.45);
  transition: opacity 0.2s, transform 0.12s;
}
.btn-login:hover { opacity: 0.88; }
.btn-login:active { transform: scale(0.97); }

.create-link {
  font-size: 0.68rem;
  font-weight: 600;
  color: #7c5fc8;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  text-decoration: none;
}
.create-link:hover { text-decoration: underline; }

.error-msg {
  display: none;
  width: 100%;
  font-size: 0.72rem;
  color: #c03060;
  text-align: center;
  background: #fff0f4;
  border-radius: 8px;
  padding: 7px 10px;
  margin-bottom: 12px;
}
.error-msg.show { display: block; animation: shake 0.3s ease; }
@keyframes shake {
  0%, 100% { transform: translateX(0); }
  30% { transform: translateX(-5px); }
  70% { transform: translateX(5px); }
}
.text-overlay {
  position: absolute; /* position au-dessus de l'image */
  top: 60px;          /* petit espace depuis le haut */
  left: 70px;         /* petit espace depuis la gauche */
  z-index: 5;         /* au-dessus de l'image */
  max-width: 400px;   /* largeur max du texte */
  color: #fefefe;     /* mauve foncé */
}
.text-overlay .main-title {
  font-size: 3rem;
  font-weight: 800;
  margin: 0 0 30px;
  color: #ffffff; /* mauve foncé */
}
.text-overlay .subtitle-small {
  font-size: 0.85rem;
  font-weight: 500;
  color: #ffffff; /* un peu plus clair */
  margin-bottom: 50px;
}
.text-overlay .subtitle-large {
  font-size: 1.6rem;
  font-weight: 600;
  margin: 0 0 20px;
  color: #ffffff; /* un mauve intermédiaire */
}
</style>
</head>
<body>

<div class="illus-side">
  <div class="text-overlay">
    <h1 class="main-title">KanPro</h1>
    <p class="subtitle-large">Gérez vos projets de la meilleure façon !</p>
    <p class="subtitle-small">Transformez vos idées en projets concrets et profitez d’une gestion de tâches simplifiée et agréable.</p>
  </div>
</div>
<div class="main">
    <div class="illus-side">
        <img src="/kanpro/views/auth/illustration.png" alt="illustration">
    </div>
    <div class="card">
        <h2>Bienvenue !</h2>
        <?php if($errorMsg): ?>
            <div class="error-msg show"><?php echo $errorMsg; ?></div>
        <?php else: ?>
            <div class="error-msg" id="errorMsg"></div>
        <?php endif; ?>
        <form method="post" action="">
            <div class="field">
                <input type="email" name="email" placeholder="Adresse email" autocomplete="off"/>
            </div>
            <div class="field" style="position:relative;">
    <input type="password" name="password" id="password" placeholder="Mot de passe"/>
    <span onclick="togglePassword('password', this)" style="position:absolute; right:18px; top:50%; transform:translateY(-50%); cursor:pointer;">
        <svg id="eye-password" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#b8b0e0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>
    </span>
</div>
            <button type="submit" class="btn-login">Se connecter</button>
        </form>
        <a class="create-link" href="/kanpro/views/auth/Inscription.php">Créer un compte</a>
    </div>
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