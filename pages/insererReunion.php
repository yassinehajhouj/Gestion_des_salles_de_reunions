<?php
require_once('identifier.php');
require_once('connexiondb.php');

// Vérification des données obligatoires
if (!isset($_POST['salleId']) || !isset($_POST['utilisateurId']) || !isset($_POST['date']) || 
    !isset($_POST['heureDebut']) || !isset($_POST['heureFin']) || !isset($_POST['objectif']) || 
    !isset($_POST['participants'])) {
    header("location:nouvelleReunion.php?idsalle=".$_POST['salleId']."&erreur=1");
    exit();
}

// Récupération et sécurisation des données
$salleId = intval($_POST['salleId']);
$utilisateurId = intval($_POST['utilisateurId']);
$date = htmlspecialchars($_POST['date']);
$heureDebut = htmlspecialchars($_POST['heureDebut']);
$heureFin = htmlspecialchars($_POST['heureFin']);
$objectif = htmlspecialchars($_POST['objectif']);

// Formatage des participants
$participants = is_array($_POST['participants']) ? implode(',', $_POST['participants']) : '';

// Vérification de la disponibilité de la salle
$requete = "SELECT * FROM reunion 
            WHERE salleId = ? 
            AND date = ? 
            AND (
                (? BETWEEN heureDebut AND heureFin) 
                OR (? BETWEEN heureDebut AND heureFin) 
                OR (heureDebut BETWEEN ? AND ?) 
                OR (heureFin BETWEEN ? AND ?)
            )";
$params = [$salleId, $date, $heureDebut, $heureFin, $heureDebut, $heureFin, $heureDebut, $heureFin];
$resultat = $pdo->prepare($requete);
$resultat->execute($params);

if ($resultat->fetch()) {
    // La salle est déjà réservée pour cette plage horaire
    $_SESSION['message'] = [
        'type' => 'danger',
        'text' => 'La salle est déjà réservée pour cette plage horaire.'
    ];
    header("location:nouvelleReunion.php?idsalle=".$salleId);
    exit();
}

// Insertion de la réunion
$requete = "INSERT INTO reunion(utilisateurId, salleId, date, heureDebut, heureFin, objectif, participants) 
            VALUES(?, ?, ?, ?, ?, ?, ?)";
$params = [$utilisateurId, $salleId, $date, $heureDebut, $heureFin, $objectif, $participants];

try {
    $resultat = $pdo->prepare($requete);
    $resultat->execute($params);
    
    $_SESSION['message'] = [
        'type' => 'success',
        'text' => 'La réunion a été enregistrée avec succès.'
    ];
    
    // Redirection vers la liste des réunions
    header('location:reunions.php');
    exit();
    
} catch (PDOException $e) {
    $_SESSION['message'] = [
        'type' => 'danger',
        'text' => 'Une erreur est survenue lors de l\'enregistrement : ' . $e->getMessage()
    ];
    header("location:nouvelleReunion.php?idsalle=".$salleId);
    exit();
}