<?php
require_once __DIR__ . '/../models/TacheModel.php';
require_once __DIR__ . '/../models/ProjetModel.php';

class TacheController {
    private $model;
    private $projetModel;

    public function __construct() {
        $this->model = new TacheModel();
        $this->projetModel = new ProjetModel();
    }

    // -------------------------
    // Vérifier rôle
    // -------------------------
    private function estAdmin($idProjet, $idUtilisateur) {
        $role = $this->projetModel->getRoleUtilisateur($idProjet, $idUtilisateur);
        return $role === 'Administrateur';
    }

    // -------------------------
    // CRÉER TÂCHE (ADMIN)
    // -------------------------
   public function creerTache($idProjet, $data, $idUtilisateur) {
    $data['idProjet'] = $idProjet;
        if (!$this->estAdmin($data['idProjet'], $idUtilisateur)) {
            return ['success' => false, 'message' => 'Seul l\'admin peut créer une tâche'];
        }

        // Vérifier si le titre existe déjà dans ce projet
    if ($this->model->titreExisteDansProjet($data['titreT'], $data['idProjet'])) {
        return ['success' => false, 'message' => 'Une tâche avec ce titre existe déjà dans ce projet'];
    }

        $success = $this->model->creerTache($data);

        return $success ?
            ['success' => true, 'message' => 'Tâche créée'] :
            ['success' => false, 'message' => 'Erreur création'];
    }

    // -------------------------
    // MODIFIER TÂCHE (ADMIN)
    // -------------------------
    public function modifierTache($idTache, $data, $idUtilisateur) {
    $tache = $this->model->getTacheParId($idTache);

    if (!$tache) {
        return ['success' => false, 'message' => 'Tâche introuvable'];
    }

    if (!$this->estAdmin($tache['idProjet'], $idUtilisateur)) {
        return ['success' => false, 'message' => 'Seul l\'admin peut modifier'];
    }

    // ── Détection : rien n'a changé ──
    $sameTitle  = trim($tache['titreT'])              === trim($data['titreT']);
    $sameDesc   = trim($tache['descriptionT'] ?? '')  === trim($data['descriptionT'] ?? '');
    $samePrio   = strtolower($tache['priorite'])      === strtolower($data['priorite']);
    $sameDate   = $tache['dateLimite']                === $data['dateLimite'];
    $sameUser   = ($tache['idUtilisateur']    ?? null) == ($data['idUtilisateur']    ?? null);
    $samePrereq = ($tache['idTachePrerequis'] ?? null) == ($data['idTachePrerequis'] ?? null);

    if ($sameTitle && $sameDesc && $samePrio && $sameDate && $sameUser && $samePrereq) {
        return ['success' => true, 'no_change' => true, 'message' => 'Aucune modification effectuée'];
    }

    // Vérifier doublon de titre en excluant la tâche en cours de modification
    if ($this->model->titreExisteDansProjet($data['titreT'], $tache['idProjet'], $idTache)) {
        return ['success' => false, 'message' => 'Une tâche avec ce titre existe déjà dans ce projet'];
    }

    $success = $this->model->modifierTache($idTache, $data);

    return $success ?
        ['success' => true, 'message' => 'Tâche modifiée'] :
        ['success' => false, 'message' => 'Erreur modification'];
}

    // -------------------------
    // SUPPRIMER TÂCHE (ADMIN)
    // -------------------------
    public function supprimerTache($idTache, $idUtilisateur) {
        $tache = $this->model->getTacheParId($idTache);
        if (!$tache) {
        return ['success' => false, 'message' => 'Tâche introuvable'];
        }

        if (!$this->estAdmin($tache['idProjet'], $idUtilisateur)) {
            return ['success' => false, 'message' => 'Seul l’admin peut supprimer'];
        }

        $success = $this->model->supprimerTache($idTache);

        return $success ?
            ['success' => true, 'message' => 'Tâche supprimée'] :
            ['success' => false, 'message' => 'Erreur suppression'];
    }

    // -------------------------
    // RÉATTRIBUER (ADMIN)
    // -------------------------
    public function reattribuerTache($idTache, $idNouveauUser, $idUtilisateur) {
        $tache = $this->model->getTacheParId($idTache);
        if (!$tache) {
        return ['success' => false, 'message' => 'Tâche introuvable'];
        }
        if (!$this->estAdmin($tache['idProjet'], $idUtilisateur)) {
            return ['success' => false, 'message' => 'Seul l’admin peut réattribuer'];
        }

        $success = $this->model->reattribuerTache($idTache, $idNouveauUser);

        return $success ?
            ['success' => true, 'message' => 'Tâche réattribuée'] :
            ['success' => false, 'message' => 'Erreur'];
    }

    // -------------------------
    // MODIFIER STATUT
    // -------------------------
    public function modifierStatut($idTache, $statut, $idUtilisateur) {
    $tache = $this->model->getTacheParId($idTache);

    if (!$tache) {
        return ['success' => false, 'message' => 'Tâche introuvable'];
    }

    // ── Vérification prérequis (sauf si on remet À faire) ──
    if (!empty($tache['idTachePrerequis']) && $statut !== 'À faire') {
        $prereq = $this->model->getTacheParId($tache['idTachePrerequis']);
        if ($prereq && $prereq['statut'] !== 'Terminé') {
            return ['success' => false, 'message' => 'La tâche prérequise n\'est pas encore terminée'];
        }
    }

    // ADMIN → peut tout faire
    if ($this->estAdmin($tache['idProjet'], $idUtilisateur)) {
        $this->model->modifierStatut($idTache, $statut);
        return ['success' => true, 'message' => 'Statut modifié (admin)'];
    }

    // MEMBRE → seulement sa tâche
    if ($tache['idUtilisateur'] != $idUtilisateur) {
        return ['success' => false, 'message' => 'Non autorisé'];
    }

    $this->model->modifierStatut($idTache, $statut);
    return ['success' => true, 'message' => 'Statut modifié'];
}

    // -------------------------
    // ABANDONNER TÂCHE (MEMBRE)
    // -------------------------
    public function abandonnerTache($idTache, $idUtilisateur) {
    $tache = $this->model->getTacheParId($idTache);

    if (!$tache) {
        return ['success' => false, 'message' => 'Tâche introuvable'];
    }

    if ($tache['idUtilisateur'] != $idUtilisateur) {
        return ['success' => false, 'message' => 'Non autorisé'];
    }

    // 🔥 ici tu n'as PAS besoin de $idUser
    $this->model->abandonnerTache($idTache);

    return ['success' => true, 'message' => 'Tâche abandonnée'];
}

    // -------------------------
    // AFFICHER MES TÂCHES
    // -------------------------
    public function getMesTaches($idUtilisateur) {
    return $this->model->getMesTaches($idUtilisateur);
    }

    // -------------------------
    // VALIDER TÂCHE (ADMIN)
    // -------------------------
    public function validerTache($idTache, $idUtilisateur) {
        $tache = $this->model->getTacheParId($idTache);
        
        if (!$tache) {
        return ['success' => false, 'message' => 'Tâche introuvable'];
        }

        if (!$this->estAdmin($tache['idProjet'], $idUtilisateur)) {
            return ['success' => false, 'message' => 'Seul admin valide'];
        }

        $this->model->modifierStatut($idTache, 'Terminé');

        return ['success' => true, 'message' => 'Tâche validée'];
    }

    // -------------------------
// REJETER TÂCHE (ADMIN)
// -------------------------
public function rejeterTache($idTache, $idUtilisateur) {
    $tache = $this->model->getTacheParId($idTache);
    
    if (!$tache) {
        return ['success' => false, 'message' => 'Tâche introuvable'];
    }

    if (!$this->estAdmin($tache['idProjet'], $idUtilisateur)) {
        return ['success' => false, 'message' => 'Seul admin peut rejeter'];
    }

    $this->model->modifierStatut($idTache, 'En cours');

    return ['success' => true, 'message' => 'Tâche rejetée'];
}

    public function getTachesParProjet($idProjet) {
    return $this->model->getTachesParProjet($idProjet);
}

public function verifierRetard($idTache) {
    return $this->model->verifierRetard($idTache);
}

public function countMesTaches($idUtilisateur) {
    return $this->model->countMesTaches($idUtilisateur);
}

public function countTachesTerminees($idUtilisateur)
{
    return $this->model->countTachesTerminees($idUtilisateur);
}

}