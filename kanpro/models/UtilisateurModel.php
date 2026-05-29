<?php
require_once __DIR__ . '/../config/Database.php';

class UtilisateurModel {
    private $conn;

    public function __construct() {
        // Connexion à la base de données via PDO
        $this->conn = (new Database())->getConnection();
    }

    /**
     * Créer un nouvel utilisateur (inscription)
     * @param array $data ['prenom'=>..., 'email'=>..., 'motDePasse'=>...] (mot de passe déjà hashé)
     * @return bool
     */
    public function creerUtilisateur($data) {
        $sql = "INSERT INTO Utilisateur (prenom, email, motDePasse) 
                VALUES (:prenom, :email, :motDePasse)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($data);
    }

    /**
     * Vérifier les identifiants pour login
     * @param string $email
     * @return array|false
     */
    public function getUtilisateurParEmail($email) {
        $stmt = $this->conn->prepare("SELECT * FROM Utilisateur WHERE email = :email");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Modifier le profil : prénom et email
     * @param int $idUtilisateur
     * @param array $data ['prenom'=>..., 'email'=>...]
     * @return bool
     */
    public function modifierProfil($idUtilisateur, $data) {
    $sql = "UPDATE Utilisateur 
            SET prenom = :prenom, email = :email
            WHERE idUtilisateur = :id";

    $stmt = $this->conn->prepare($sql);

    return $stmt->execute([
        ':prenom' => $data['prenom'],
        ':email' => $data['email'],
        ':id' => $idUtilisateur
    ]);
}
    /**
     * Changer le mot de passe (après vérification de l'ancien)
     * @param int $idUtilisateur
     * @param string $newMotDePasseHash
     * @return bool
     */
    public function modifierMotDePasse($idUtilisateur, $newMotDePasseHash) {
        $stmt = $this->conn->prepare(
            "UPDATE Utilisateur SET motDePasse = :pwd WHERE idUtilisateur = :id"
        );
        return $stmt->execute([
            ':pwd' => $newMotDePasseHash,
            ':id' => $idUtilisateur
        ]);
    }

    /**
     * Récupérer un utilisateur par son ID
     * @param int $idUtilisateur
     * @return array|false
     */
    public function getUtilisateurParId($idUtilisateur) {
        $stmt = $this->conn->prepare("SELECT idUtilisateur, prenom, email, motDePasse 
        FROM Utilisateur 
        WHERE idUtilisateur = :id");
        $stmt->execute([':id' => $idUtilisateur]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Déconnexion (détruire la session)
     */
    public function seDeconnecter() {
        if(session_status() == PHP_SESSION_NONE){
            session_start();
        }
        session_unset();
        session_destroy();
    }
}