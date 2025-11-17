<?php
session_start();
require_once("connexiondb.php");

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// Récupère l'ID de la réunion à supprimer
$idReunion = isset($_GET['id']) ? $_GET['id'] : 0;

// Vérification que l'ID est bien un nombre
if (!is_numeric($idReunion) || $idReunion == 0) {
    $msg = "Erreur : ID réunion invalide.";
    header("Location: alerte.php?message=" . urlencode($msg));
    exit();
}

try {
    // Vérifie si la réunion existe
    $check = $pdo->prepare("SELECT * FROM reunion WHERE idreunion = ?");
    $check->execute([$idReunion]);
    $reunion = $check->fetch();

    if (!$reunion) {
        $msg = "Réunion introuvable.";
        header("Location: alerte.php?message=" . urlencode($msg));
        exit();
    }

    // Vérification des droits de suppression
    $user = $_SESSION['user'];
    $isAdmin = ($user['role'] == 'ADMIN');
    $isOwner = ($reunion['idutilisateur'] == $user['idutilisateur']);

    // Seul l'admin ou le propriétaire peut supprimer
    if (!$isAdmin && !$isOwner) {
        $msg = "Vous n'avez pas les droits pour supprimer cette réunion.";
        header("Location: alerte.php?message=" . urlencode($msg));
        exit();
    }

    // Suppression
    $requete = "DELETE FROM reunion WHERE idreunion = ?";
    $stmt = $pdo->prepare($requete);
    $stmt->execute([$idReunion]);

    header("Location: reunions.php");
    exit();

} catch (PDOException $e) {
    $msg = "Erreur lors de la suppression : " . $e->getMessage();
    header("Location: alerte.php?message=" . urlencode($msg));
    exit();
}
?>