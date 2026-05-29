<?php
require_once __DIR__ . '/../config/Database.php';

class TacheModel {
    private $conn;

    public function __construct() {
        $this->conn = (new Database())->getConnection();
    }

    // -------------------------
    // CRUD
    // -------------------------

    public function creerTache($data) {
        $sql = "INSERT INTO Tache 
                (titreT, descriptionT, priorite, dateLimite, idProjet, idUtilisateur, idTachePrerequis)
VALUES (:titre, :description, :priorite, :dateLimite, :projet, :user, :prerequis)";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':titre' => $data['titreT'],
            ':description' => $data['descriptionT'],
            ':priorite' => $data['priorite'],
            ':dateLimite' => $data['dateLimite'],
            
            ':projet' => $data['idProjet'],
            ':user' => $data['idUtilisateur'],
            ':prerequis' => $data['idTachePrerequis']
        ]);
    }

    public function modifierTache($idTache, $data) {
    $sql = "UPDATE Tache 
            SET titreT = :titre,
                descriptionT = :description,
                priorite = :priorite,
                dateLimite = :dateLimite,
                idUtilisateur = :user,
                idTachePrerequis = :prerequis
            WHERE idTache = :id";

    $stmt = $this->conn->prepare($sql);

    return $stmt->execute([
        ':titre' => $data['titreT'],
        ':description' => $data['descriptionT'],
        ':priorite' => $data['priorite'],
        ':dateLimite' => $data['dateLimite'],
        ':user' => $data['idUtilisateur'] ?? null,
        ':prerequis' => $data['idTachePrerequis'] ?? null,
        ':id' => $idTache
    ]);
}

    public function supprimerTache($idTache) {
        $stmt = $this->conn->prepare("DELETE FROM Tache WHERE idTache = :id");
        return $stmt->execute([':id' => $idTache]);
    }

    public function abandonnerTache($idTache){
    $stmt = $this->conn->prepare("
        UPDATE Tache
        SET idUtilisateur = NULL
        WHERE idTache = :id
    ");

    return $stmt->execute([
        ':id' => $idTache
    ]);
}


    public function reattribuerTache($idTache, $idUtilisateur) {

    $stmt = $this->conn->prepare("
        UPDATE Tache
        SET idUtilisateur = :user
        WHERE idTache = :id
    ");

    $stmt->bindValue(':user', $idUtilisateur, $idUtilisateur === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':id', $idTache, PDO::PARAM_INT);

    return $stmt->execute();
}

    public function modifierStatut($idTache, $statut) {
        $stmt = $this->conn->prepare(
            "UPDATE Tache SET statut = :statut WHERE idTache = :id"
        );
        return $stmt->execute([
            ':statut' => $statut,
            ':id' => $idTache
        ]);
    }

    // -------------------------
    // UTILS
    // -------------------------

    public function getTacheParId($idTache) {
        $stmt = $this->conn->prepare("SELECT * FROM Tache WHERE idTache = :id");
        $stmt->execute([':id' => $idTache]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function verifierRetard($idTache) {
    $stmt = $this->conn->prepare(
        "SELECT dateLimite, statut FROM Tache WHERE idTache = :id"
    );
    $stmt->execute([':id' => $idTache]);
    $tache = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tache) return false;

    $aujourdhui = date('Y-m-d');

    return (
        $tache['statut'] != 'Terminé' &&
        $tache['dateLimite'] <= $aujourdhui
    );
}

    public function getMesTaches($idUtilisateur) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM Tache WHERE idUtilisateur = :id"
        );
        $stmt->execute([':id' => $idUtilisateur]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

   public function getTachesParProjet($idProjet) {
    $stmt = $this->conn->prepare(
        "SELECT 
 t.idTache,
 t.titreT,
 t.descriptionT,
 t.priorite,
 t.dateLimite,
 t.statut,
 t.idUtilisateur,
 t.idTachePrerequis,
 u.prenom
 FROM Tache t
 LEFT JOIN Utilisateur u ON t.idUtilisateur = u.idUtilisateur
 WHERE t.idProjet = :id
 ORDER BY 
  CASE 
    WHEN t.priorite = 'haute' THEN 1
    WHEN t.priorite = 'moyenne' THEN 2
    WHEN t.priorite = 'faible' THEN 3
  END,
  t.dateLimite ASC");
    $stmt->execute([':id' => $idProjet]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

public function titreExisteDansProjet($titre, $idProjet, $excludeId = null) {
    $sql = "SELECT COUNT(*) FROM Tache WHERE titreT = :titre AND idProjet = :projet";
    if ($excludeId) {
        $sql .= " AND idTache != :excludeId";
    }
    $stmt = $this->conn->prepare($sql);
    $params = [':titre' => $titre, ':projet' => $idProjet];
    if ($excludeId) {
        $params[':excludeId'] = $excludeId;
    }
    $stmt->execute($params);
    return $stmt->fetchColumn() > 0;
}

public function countMesTaches($idUser) {
    $sql = "SELECT COUNT(*) FROM Tache WHERE idUtilisateur = :id";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([':id' => $idUser]);
    return $stmt->fetchColumn();
}

public function countTachesTerminees($idUser)
{
    $sql = "
        SELECT COUNT(*) 
        FROM Tache 
        WHERE idUtilisateur = :id 
        AND statut = 'Terminé'
    ";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([
        ':id' => $idUser
    ]);

    return $stmt->fetchColumn();
}

}