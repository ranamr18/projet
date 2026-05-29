<?php
require_once __DIR__ . '/config/session.php';

// récupérer page demandée
$page = $_GET['page'] ?? 'projets';

/*
 |-------------------------------------------------
 | SI PAS CONNECTÉ → FORCER LOGIN
 |-------------------------------------------------
*/
if (!isset($_SESSION['idUtilisateur'])) {
    $page = 'login';
}

$idUser = $_SESSION['idUtilisateur'] ?? null;

switch ($page) {

    /*
     |---------------- LOGIN ----------------
    */
    case 'login':
        include __DIR__ . '/views/auth/Connexion.php';
        break;

    /*
     |---------------- PROJETS ----------------
    */
    case 'projets':
        include __DIR__ . '/views/projet/liste_clean.php';
        break;

    /*
     |---------------- TACHES ----------------
    */
    case 'taches':
        include __DIR__ . '/views/tache/kanban.php';
        break;

    case 'tableaudebord':
        include __DIR__ . '/views/projet/tableaudebord.php';
        break;
    /*
     |---------------- DEFAULT ----------------
    */
    default:
        echo "Page introuvable";
        break;
}