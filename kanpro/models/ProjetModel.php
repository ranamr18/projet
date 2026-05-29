<?php
require_once __DIR__ . '/../config/Database.php';

class ProjetModel {
    public $conn; // public pour pouvoir l'utiliser dans le controller

    public function __construct() {
        $this->conn = (new Database())->getConnection();
    }

    // -------------------------
    // CRUD PROJET
    // -------------------------
    public function creerProjet($titreP, $descriptionP, $dateLimiteP, $idAdmin) {
    $sql = "INSERT INTO Projet (titreP, descriptionP, dateLimiteP, idAdmin)
            VALUES (:titre, :description, :dateLimite, :admin)";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([
        ':titre' => $titreP,
        ':description' => $descriptionP,
        ':dateLimite' => $dateLimiteP,
        ':admin' => $idAdmin
    ]);
}

    public function modifierProjet($idProjet, $titreP, $descriptionP, $dateLimiteP) {
    $sql = "UPDATE Projet 
            SET titreP = :titre, descriptionP = :description, dateLimiteP = :dateLimite
            WHERE idProjet = :id";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([
        ':titre' => $titreP,
        ':description' => $descriptionP,
        ':dateLimite' => $dateLimiteP,
        ':id' => $idProjet
    ]);
    }

    public function supprimerProjet($idProjet) {
        $stmt = $this->conn->prepare("DELETE FROM Projet WHERE idProjet = :id");
        return $stmt->execute([':id' => $idProjet]);
    }

    // -------------------------
    // MEMBRES
    // -------------------------

        public function estDejaMembreProjet($idProjet, $idUtilisateur): bool {
    $stmt = $this->conn->prepare(
        "SELECT COUNT(*) FROM MembreProjet WHERE idProjet = :projet AND idUtilisateur = :user"
    );
    $stmt->execute([':projet' => $idProjet, ':user' => $idUtilisateur]);
    return (int) $stmt->fetchColumn() > 0;
}

    public function ajouterMembre($idProjet, $idUtilisateur) {
        // Rôle par défaut = "Membre" en base
        $sql = "INSERT INTO MembreProjet (idProjet, idUtilisateur) 
                VALUES (:projet, :user)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':projet' => $idProjet,
            ':user' => $idUtilisateur
        ]);
    }

    public function supprimerMembre($idProjet, $idUtilisateur) {

        // 1. Désassigner les tâches sans créer de cache → pas de badge abandon
    $stmtTaches = $this->conn->prepare(
        "UPDATE Tache SET idUtilisateur = NULL 
         WHERE idProjet = :projet AND idUtilisateur = :user"
    );
    $stmtTaches->execute([
        ':projet' => $idProjet,
        ':user'   => $idUtilisateur
    ]);

        $sql = "DELETE FROM MembreProjet 
                WHERE idProjet = :projet AND idUtilisateur = :user";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':projet' => $idProjet,
            ':user' => $idUtilisateur
        ]);
    }

    // -------------------------
    // RÉCUPÉRATION D'INFO
    // -------------------------
    public function getProjetParId($idProjet) {
        $stmt = $this->conn->prepare("SELECT * FROM Projet WHERE idProjet = :id");
        $stmt->execute([':id' => $idProjet]);
        return $stmt->fetch(PDO::FETCH_ASSOC); // retourne false si inexistant
    }

    public function getRoleUtilisateur($idProjet, $idUtilisateur) {
        $stmt = $this->conn->prepare(
            "SELECT role FROM MembreProjet WHERE idProjet = :projet AND idUtilisateur = :user"
        );
        $stmt->execute([':projet' => $idProjet, ':user' => $idUtilisateur]);
        return $stmt->fetchColumn(); // 'Administrateur' ou 'Membre'
    }

    public function getUtilisateurParEmail($email) {
        $stmt = $this->conn->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = :email");
        $stmt->execute([':email' => $email]);
        return $stmt->fetchColumn(); // retourne false si pas trouvé
    }

    // -------------------------
    // STATISTIQUES (TACHES)
    // -------------------------
    public function getTotalTaches($idProjet) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM Tache WHERE idProjet = :id");
        $stmt->execute([':id' => $idProjet]);
        return $stmt->fetchColumn();
    }

    public function getTachesTerminees($idProjet) {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM Tache WHERE idProjet = :id AND statut = 'Terminé'"
        );
        $stmt->execute([':id' => $idProjet]);
        return $stmt->fetchColumn();
    }

    public function getTachesEnCours($idProjet) {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM Tache WHERE idProjet = :id AND statut = 'En cours'"
        );
        $stmt->execute([':id' => $idProjet]);
        return $stmt->fetchColumn();
    }

    public function getTachesEnRetard($idProjet) {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM Tache 
             WHERE idProjet = :id AND dateLimite < CURDATE() AND statut != 'Terminé'"
        );
        $stmt->execute([':id' => $idProjet]);
        return $stmt->fetchColumn();
    }

    public function getLastInsertId() {
        return $this->conn->lastInsertId();
    }

    public function getProjetsParUtilisateur($idUtilisateur) {
    $sql = "SELECT p.*
            FROM Projet p
            JOIN MembreProjet m ON p.idProjet = m.idProjet
            WHERE m.idUtilisateur = :id";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([':id' => $idUtilisateur]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    
public function countMesProjets($idUser) {
    $sql = "SELECT COUNT(*) FROM Projet WHERE idAdmin = :id";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([':id' => $idUser]);
    return $stmt->fetchColumn();
}

public function countProjetsMembre($idUser) {
    $sql = "SELECT COUNT(*) 
            FROM MembreProjet 
            WHERE idUtilisateur = :id
            AND role != 'Administrateur'";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([':id' => $idUser]);
    return $stmt->fetchColumn();
}

public function titreDejaUtilise(string $titre, int $idUtilisateur, ?int $excludeIdProjet = null): bool {
    $sql = "SELECT COUNT(*) FROM Projet p
            JOIN MembreProjet m ON p.idProjet = m.idProjet
            WHERE LOWER(p.titreP) = LOWER(:titre)
            AND m.idUtilisateur = :user";

    if ($excludeIdProjet !== null) {
        $sql .= " AND p.idProjet != :excludeId";
    }

    $stmt = $this->conn->prepare($sql);

    $params = [':titre' => trim($titre), ':user' => $idUtilisateur];
    if ($excludeIdProjet !== null) {
        $params[':excludeId'] = $excludeIdProjet;
    }

    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
}

}