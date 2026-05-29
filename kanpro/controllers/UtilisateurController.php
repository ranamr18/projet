<?php
require_once __DIR__ . '/../models/UtilisateurModel.php';


class UtilisateurController {
    private $model;

    public function __construct() {
        $this->model = new UtilisateurModel();
    }

    /**
     * Inscription d'un nouvel utilisateur
     * Vérifie que l'email n'existe pas déjà
     */
    public function sInscrire($prenom, $email, $motDePasse) {
        // ✅ Vérification du format de l'email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    return ['success' => false, 'message' => 'Email invalide, doit être du type "exemple@domaine.com"'];
}

        // ✅ Vérification prénom (lettres uniquement)
        if (!preg_match('/^[a-zA-ZÀ-ÿ\s]+$/', $prenom)) {
        return ['success' => false, 'message' => 'Prénom invalide, lettres uniquement'];
        }

        $existingUser = $this->model->getUtilisateurParEmail($email);
        if ($existingUser) {
            return ['success' => false, 'message' => 'Email déjà utilisé'];
        }

        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $success = $this->model->creerUtilisateur([
            'prenom' => $prenom,
            'email' => $email,
            'motDePasse' => $hash
        ]);

        return $success ?
            ['success' => true, 'message' => 'Inscription réussie'] :
            ['success' => false, 'message' => 'Erreur lors de l\'inscription'];
    }

    /**
     * Connexion utilisateur
     */
    public function seConnecter($email, $motDePasse) {
        $user = $this->model->getUtilisateurParEmail($email);
        if (!$user) {
            return ['success' => false, 'message' => 'Email inexistant'];
        }

        if (!password_verify($motDePasse, $user['motDePasse'])) {
            return ['success' => false, 'message' => 'Mot de passe incorrect'];
        }

        $_SESSION['idUtilisateur'] = $user['idUtilisateur'];
        $_SESSION['prenom'] = $user['prenom'];
        $_SESSION['email'] = $user['email'];

        return ['success' => true, 'message' => 'Connexion réussie'];
    }

    /**
     * Déconnexion
     */
    public function seDeconnecter() {
        $this->model->seDeconnecter();
    }

    /**
     * Modifier le profil (prenom + email)
     * Vérifie que l'email n'est pas déjà utilisé par un autre utilisateur
     */
    public function modifierProfilUtilisateur($idUtilisateur, $prenom, $email) {

    $currentUser = $this->model->getUtilisateurParId($idUtilisateur);

    if (!$currentUser) {
        return ['success' => false, 'message' => 'Utilisateur introuvable'];
    }

    $user = $this->model->getUtilisateurParEmail($email);

    if ($user && $user['idUtilisateur'] != $idUtilisateur) {
        return ['success' => false, 'message' => 'Email déjà utilisé par un autre utilisateur'];
    }

    $rows = $this->model->modifierProfil($idUtilisateur, [
        'prenom' => $prenom,
        'email' => $email
    ]);

    if ($rows !== false) {
        $_SESSION['prenom'] = $prenom;
        $_SESSION['email'] = $email;
        return ['success' => true, 'message' => 'Profil mis à jour'];
    }

    return ['success' => false, 'message' => 'Aucune modification détectée'];
}

    /**
     * Changer le mot de passe après vérification de l'ancien
     */
    public function changerMotDePasse($idUtilisateur, $ancienMotDePasse, $nouveauMotDePasse) {

    $user = $this->model->getUtilisateurParId($idUtilisateur);

    if (!$user) {
        return ['success' => false, 'message' => 'Utilisateur non trouvé'];
    }

    if (!password_verify($ancienMotDePasse, $user['motDePasse'])) {
        return ['success' => false, 'message' => 'Mot de passe actuel incorrect'];
    }

    $hash = password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);

    $success = $this->model->modifierMotDePasse($idUtilisateur, $hash);

    if ($success) {
        return ['success' => true, 'message' => 'Mot de passe changé avec succès'];
    }

    return ['success' => false, 'message' => 'Erreur lors de la mise à jour'];
}

    /**
     * Vérifier si l'utilisateur est connecté
     */
    public function estConnecte() {
        return isset($_SESSION['idUtilisateur']);
    }

    public function getUtilisateurParEmail($email) {
    return $this->model->getUtilisateurParEmail($email);
}



}