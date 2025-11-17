<?php
require_once('identifier.php'); // sécuriser la session
require_once('connexiondb.php');

if (!isset($_SESSION['user'])) {
    header("location:login.php");
    exit();
}

$id = $_SESSION['user']['iduser'];
$login = isset($_POST['login']) ? $_POST['login'] : '';
$email = isset($_POST['email']) ? $_POST['email'] : '';

// Vérifier que le login n'est pas déjà utilisé par un autre utilisateur
$verifLogin = $pdo->prepare("SELECT COUNT(*) FROM utilisateur WHERE login = ? AND iduser != ?");
$verifLogin->execute([$login, $id]);
$loginExists = $verifLogin->fetchColumn();

if ($loginExists > 0) {
    $msg = "Ce login est déjà utilisé par un autre utilisateur.";
    header("location:alerte.php?message=" . urlencode($msg));
    exit();
}

$requete = "UPDATE utilisateur SET login = ?, email = ? WHERE iduser = ?";
$params = [$login, $email, $id];

$resultat = $pdo->prepare($requete);
$resultat->execute($params);

// Mettre à jour les infos dans la session
$_SESSION['user']['login'] = $login;
$_SESSION['user']['email'] = $email;

// Redirection
header('location:utilisateurs.php');
exit();
?>
