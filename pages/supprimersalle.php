<?php
require_once('identifier.php');
require_once('connexiondb.php');

if (!isset($_GET['idsalle'])) {
    header("location:salles.php");
    exit();
}

$idsalle = $_GET['idsalle'];

// Vérifier s'il existe des réunions liées à cette salle
$requeteCheck = "SELECT COUNT(*) AS countReunions FROM reunion WHERE salleId = ?";
$stmtCheck = $pdo->prepare($requeteCheck);
$stmtCheck->execute([$idsalle]);
$row = $stmtCheck->fetch();

if ($row['countReunions'] > 0) {
    // Rediriger avec un message d'erreur si la salle est utilisée
    header("location:salles.php?message=salle_occupee");
    exit();
}

// Supprimer la salle si elle n'est pas utilisée
$requete = "DELETE FROM salle WHERE idsalle = ?";
$params = array($idsalle);
$stmt = $pdo->prepare($requete);
$stmt->execute($params);

// Redirection après suppression
header("location:salles.php?message=suppression_ok");
exit();
?>
