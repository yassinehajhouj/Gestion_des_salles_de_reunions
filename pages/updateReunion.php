<?php
session_start();
require_once("connexiondb.php");

// Vérifier que l'utilisateur est connecté et est ADMIN
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'ADMIN') {
    $_SESSION['message'] = ['type' => 'warning', 'text' => 'Accès refusé : droits insuffisants'];
    header("Location: login.php");
    exit();
}

// Récupération et validation des données du formulaire
$id = isset($_POST['idreunion']) ? intval($_POST['idreunion']) : 0;
if ($id == 0) {
    $_SESSION['message'] = ['type' => 'danger', 'text' => 'Réunion introuvable'];
    header("Location: reunions.php");
    exit();
}

// [Le reste de votre code de validation...]

// Vérification des conflits de réservation
$sqlCheck = "SELECT COUNT(*) as count FROM reunion 
             WHERE salleId = ? 
             AND idreunion != ?
             AND (
                 (? BETWEEN dateDebut AND dateFin) 
                 OR (? BETWEEN dateDebut AND dateFin) 
                 OR (dateDebut BETWEEN ? AND ?) 
                 OR (dateFin BETWEEN ? AND ?)
             )";
$stmtCheck = $pdo->prepare($sqlCheck);
$stmtCheck->execute($paramsCheck);
$result = $stmtCheck->fetch();

if ($result['count'] > 0) {
    // [Code existant pour les conflits...]
    $_SESSION['message'] = ['type' => 'danger', 'text' => $message];
    header("Location: editerReunion.php?id=".$id);
    exit();
}

// Petit message de confirmation
$_SESSION['message'] = ['type' => 'info', 'text' => 'Vérification des disponibilités...'];

// Requête SQL de mise à jour
$sql = "UPDATE reunion 
        SET objectif = ?, dateDebut = ?, dateFin = ?, Participants = ?, salleId = ?, utilisateurId = ? 
        WHERE idreunion = ?";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $objectif,
        $dateDebutComplet,
        $dateFinComplet,
        $participantsStr,
        $salleId,
        $utilisateurId,
        $id
    ]);
    
    // Message de succès avec icône
    $_SESSION['message'] = [
        'type' => 'success', 
        'text' => '<i class="bi bi-check-circle-fill"></i> La réunion a été modifiée avec succès !'
    ];
    
    // Petit message supplémentaire pour l'utilisateur
    $_SESSION['toast'] = [
        'title' => 'Modification réussie',
        'message' => 'Les détails de la réunion ont bien été mis à jour',
        'type' => 'success'
    ];
    
} catch (PDOException $e) {
    $_SESSION['message'] = [
        'type' => 'danger', 
        'text' => '<i class="bi bi-exclamation-triangle-fill"></i> Erreur : ' . $e->getMessage()
    ];
}

// Redirection vers la page des réunions
header("Location: reunions.php");
exit();
?>