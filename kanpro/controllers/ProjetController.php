<?php
require_once __DIR__ . '/../models/ProjetModel.php';

class ProjetController {
    private $model;

    public function __construct() {
        $this->model = new ProjetModel();
    }

    // -------------------------
    // Vérification rôle admin
    // -------------------------
    private function estAdmin($idProjet, $idUtilisateur) {
        $role = $this->model->getRoleUtilisateur($idProjet, $idUtilisateur);
        return $role === 'Administrateur';
    }

    // -------------------------
    // PROJET
    // -------------------------
    public function creerProjet($titreP, $descriptionP, $dateLimiteP, $idAdmin){
        
    // Vérifier si le titre existe déjà
     $titreTrim = trim($titreP);

    if ($this->model->titreDejaUtilise($titreTrim, $idAdmin)) {
        return ['success' => false, 'message' => 'Un projet avec ce titre existe déjà'];
    }

    $success = $this->model->creerProjet($titreTrim, $descriptionP, $dateLimiteP, $idAdmin);

        if ($success) {
            $idProjet = $this->model->getLastInsertId();

            // L'admin est ajouté directement avec rôle Administrateur
            $sql = "INSERT INTO MembreProjet (idProjet, idUtilisateur, role) 
                    VALUES (:projet, :user, 'Administrateur')";
            $stmt = $this->model->conn->prepare($sql);
            $stmt->execute([':projet' => $idProjet, ':user' => $idAdmin]);

            return ['success' => true, 'message' => 'Projet créé avec succès'];
        }

        return false;
    }

    public function modifierProjet($idProjet, $titreP, $descriptionP, $dateLimiteP, $idUtilisateur) {

    // ← AJOUTER ICI
    $titreTrim = trim($titreP);
    $descTrim  = trim($descriptionP);

    if ($titreTrim === '' || $descTrim === '' || $dateLimiteP === '') {
        return ['success' => false, 'message' => 'Tous les champs sont obligatoires'];
    }

    $projet = $this->model->getProjetParId($idProjet);
    if (!$projet) {
        return ['success' => false, 'message' => 'Projet introuvable'];
    }

    if (!$this->estAdmin($idProjet, $idUtilisateur)) {
        return ['success' => false, 'message' => 'Seul l\'admin peut modifier le projet'];
    }

    

    // ✅ Aucune modification détectée
   if (
     $titreTrim  === $projet['titreP'] &&
    $descTrim   === $projet['descriptionP'] &&
    $dateLimiteP === $projet['dateLimiteP']
) {
        return ['success' => true, 'no_change' => true, 'message' => 'Aucune modification effectuée'];
    }

    if ($this->model->titreDejaUtilise($titreTrim, $idUtilisateur, (int)$idProjet)) {
    return [
        'success' => false,
        'message' => 'Un projet avec ce titre existe déjà'
    ];
}

    $success = $this->model->modifierProjet($idProjet, $titreTrim, $descTrim, $dateLimiteP);
    return $success
        ? ['success' => true,  'message' => 'Projet modifié avec succès']
        : ['success' => false, 'message' => 'Erreur lors de la modification'];
}

    public function supprimerProjet($idProjet, $idUtilisateur) {

        $projet = $this->model->getProjetParId($idProjet);

        if (!$projet) {
        return ['success' => false, 'message' => 'Projet introuvable'];
        }

        if (!$this->estAdmin($idProjet, $idUtilisateur)) {
            return ['success' => false, 'message' => 'Seul l’admin peut supprimer le projet'];
        }
        $success = $this->model->supprimerProjet($idProjet);
        return $success ? ['success' => true, 'message' => 'Projet supprimé'] :
                          ['success' => false, 'message' => 'Erreur lors de la suppression'];
    }

    // -------------------------
    // MEMBRES
    // -------------------------

    

    public function ajouterMembreParEmail($idProjet, $email, $idAdmin) {

        $projet = $this->model->getProjetParId($idProjet);

        if (!$projet) {
        return ['success' => false, 'message' => 'Projet introuvable'];
        }

        if (!$this->estAdmin($idProjet, $idAdmin)) {
            return ['success' => false, 'message' => 'Seul l’admin peut ajouter un membre'];
        }

        $idUtilisateur = $this->model->getUtilisateurParEmail($email);
        if (!$idUtilisateur) {
            return ['success' => false, 'message' => "Aucun utilisateur trouvé avec cet email"];
        }

        if ($this->model->estDejaMembreProjet($idProjet, $idUtilisateur)) {
    return ['success' => false, 'message' => "Cet utilisateur est déjà membre de ce projet"];
}

        // Ajouter le membre avec rôle par défaut "Membre"
        $success = $this->model->ajouterMembre($idProjet, $idUtilisateur);

        return $success ? ['success' => true, 'message' => "Membre ajouté avec succès"] :
                          ['success' => false, 'message' => "Erreur lors de l'ajout du membre"];
    }

    public function supprimerMembre($idProjet, $idUtilisateur, $idAdmin) {

        $projet = $this->model->getProjetParId($idProjet);

        if (!$projet) {
        return ['success' => false, 'message' => 'Projet introuvable'];
        }    

        if (!$this->estAdmin($idProjet, $idAdmin)) {
            return ['success' => false, 'message' => 'Seul l’admin peut supprimer un membre'];
        }
        $success = $this->model->supprimerMembre($idProjet, $idUtilisateur);
        return $success ? ['success' => true, 'message' => 'Membre supprimé'] :
                          ['success' => false, 'message' => 'Erreur lors de la suppression'];
    }

    // -------------------------
    // STATISTIQUES (TACHES)
    // -------------------------
    public function getTotalTaches($idProjet) {
        return $this->model->getTotalTaches($idProjet);
    }

    public function getTachesTerminees($idProjet) {
        return $this->model->getTachesTerminees($idProjet);
    }

    public function getTachesEnCours($idProjet) {
        return $this->model->getTachesEnCours($idProjet);
    }

    public function getTachesEnRetard($idProjet) {
        return $this->model->getTachesEnRetard($idProjet);
    }

    // -------------------------
    // PROGRESSION (%)
    // -------------------------
    public function calculerProgression($idProjet) {

        $projet = $this->model->getProjetParId($idProjet);

        if (!$projet) {
        return ['success' => false, 'message' => 'Projet introuvable'];
        }

        $total = $this->model->getTotalTaches($idProjet);
        $terminees = $this->model->getTachesTerminees($idProjet);

        if ($total == 0) return 0;

        return round(($terminees / $total) * 100, 2);
    }
public function verifierAccomplissement($idProjet) {
    $projet = $this->model->getProjetParId($idProjet);

    if (!$projet) {
        return ['success' => false, 'message' => 'Projet introuvable'];
    }

    $dateLimite = $projet['dateLimiteP'];
    $today = date('Y-m-d');

    $total = $this->model->getTotalTaches($idProjet);
    $terminees = $this->model->getTachesTerminees($idProjet);

    // ✅ CAS 1 : toutes les tâches terminées
    if ($total > 0 && $terminees == $total) {

    // ✔️ terminé avant ou à temps
    if ($today <= $dateLimite) {
        return [
            'success' => true,
            'etat' => 'accompli',
            'message' => 'Projet accompli 🎉'
        ];
    }

    // ❌ terminé mais en retard
    return [
        'success' => true,
        'etat' => 'accompli_en_retard',
        'message' => 'Projet accompli mais hors délai ⚠️'
    ];
}

// ❌ pas terminé et deadline dépassée
if ($today > $dateLimite) {
    return [
        'success' => true,
        'etat' => 'en_retard',
        'message' => 'Projet en retard ❌'
    ];
}

// ⏳ pas terminé et dans les délais
return [
    'success' => true,
    'etat' => 'en_cours',
    'message' => 'Projet en cours ⏳'
];
}

public function getProjetsUtilisateur($idUtilisateur) {
    return $this->model->getProjetsParUtilisateur($idUtilisateur);
}

public function countMesProjets($idUtilisateur) {
    return $this->model->countMesProjets($idUtilisateur);
}

public function countProjetsMembre($idUtilisateur) {
    return $this->model->countProjetsMembre($idUtilisateur);
}

}