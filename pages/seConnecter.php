<?php
session_start();
require_once('connexiondb.php');

// Vérification si le formulaire a été soumis
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['erreurLogin'] = "<strong>Erreur!</strong> Méthode de requête invalide.";
    header('Location: login.php');
    exit();
}

// Récupération et validation des données
$login = filter_input(INPUT_POST, 'login', FILTER_SANITIZE_STRING);
$pwd = $_POST['pwd'] ?? '';

// Vérification des champs obligatoires
if (empty($login) || empty($pwd)) {
    $_SESSION['erreurLogin'] = "<strong>Erreur!</strong> Tous les champs sont requis.";
    header('Location: login.php');
    exit();
}

// Requête préparée pour éviter les injections SQL
$requete = "SELECT iduser, login, email, role, etat 
            FROM utilisateur 
            WHERE login = :login 
            AND pwd = MD5(:pwd)";
$stmt = $pdo->prepare($requete);
$stmt->bindParam(':login', $login);
$stmt->bindParam(':pwd', $pwd);
$stmt->execute();

if ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if ($user['etat'] == 1) {
        // Régénération de l'ID de session pour prévenir les attaques
        session_regenerate_id(true);
        
        // Stockage minimal des infos utilisateur en session
        $_SESSION['user'] = [
            'iduser' => $user['iduser'],
            'login' => $user['login'],
            'email' => $user['email'],
            'role' => $user['role']
        ];
        
        // Redirection sécurisée
        header('Location: ../index.php');
        exit();
    } else {
        $_SESSION['erreurLogin'] = "<strong>Erreur!</strong> Votre compte est désactivé.<br>Veuillez contacter l'administrateur.";
        header('Location: login.php');
        exit();
    }
} else {
    // Message d'erreur générique pour ne pas révéler trop d'informations
    $_SESSION['erreurLogin'] = "<strong>Erreur!</strong> Identifiants incorrects.";
    header('Location: login.php');
    exit();
}