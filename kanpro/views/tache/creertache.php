<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/TacheController.php';
require_once __DIR__ . '/../../models/ProjetModel.php';
require_once __DIR__ . '/../../models/UtilisateurModel.php';

if (!isset($_SESSION['idUtilisateur'])) {
    die("ERROR: Not connected");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("ERROR: POST method required");
}

$tacheController = new TacheController();
$projetModel     = new ProjetModel();
$idUser          = $_SESSION['idUtilisateur'];
$idProjet        = $_POST['idProjet'] ?? null;


if (!$idProjet) {
    die("ERROR: Project missing");
}

$projet = $projetModel->getProjetParId($idProjet);
if (!$projet) {
    die("ERROR: Project not found");
}

$titre               = trim($_POST['titreT']           ?? '');
$description         = trim($_POST['descriptionT']     ?? '');
$priorite            = $_POST['priorite']              ?? 'moyenne';
$dateLimite          = $_POST['dateLimite']            ?? '';
$idUtilisateurAssigne = $_POST['idUtilisateur']        ?? null;
$idTachePrerequis    = $_POST['idTachePrerequis']      ?? null;

$errors = [];

if (empty($titre)) {
    $errors[] = "Le titre est obligatoire";
}
if (empty($dateLimite)) {
    $errors[] = "La date limite est obligatoire";
}

if (!empty($errors)) {
   $_SESSION['error'] = '❌ Tous les champs sont obligatoires !';
$_SESSION['open_modal'] = 'createTaskOverlay'; // 🔥 TRÈS IMPORTANT

header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $idProjet);
exit;
}

$data = [
    'titreT'          => $titre,
    'descriptionT'    => $description,
    'priorite'        => $priorite,
    'dateLimite'      => $dateLimite,
    'idProjet'        => $idProjet,
    'idUtilisateur'   => !empty($idUtilisateurAssigne) ? $idUtilisateurAssigne : null,
    'idTachePrerequis'=> !empty($idTachePrerequis)     ? $idTachePrerequis     : null,
    
];

$result = $tacheController->creerTache($idProjet,$data, $idUser);

if ($result['success'] ?? $result) {
    $_SESSION['message'] = '✅ Tâche créée avec succès !';
} else {
    $_SESSION['error_tache'] = '❌ ' . ($result['message'] ?? "Impossible de créer la tâche");
$_SESSION['open_modal'] = 'createTaskOverlay'; // 🔥
}

header('Location: /kanpro/views/projet/liste_clean.php?view=detail&idProjet=' . $idProjet);
exit;
?>
