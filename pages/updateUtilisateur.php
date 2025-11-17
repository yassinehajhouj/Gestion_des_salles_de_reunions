<?php
session_start();
require_once('connexiondb.php');

if (!isset($_SESSION['user'])) {
    header("location:login.php");
    exit();
}

$idUser = isset($_POST['idUser']) ? intval($_POST['idUser']) : 0;
$login = $_POST['login'];
$email = $_POST['email'];
$role = $_POST['role'];

// Si mot de passe vide, ne pas le changer
if (!empty($pwd)) {
    $requete = $pdo->prepare("UPDATE utilisateur SET login=?, email=?,role=? WHERE iduser=?");
    $requete->execute([$login, $email, $role, $idUser]);
} else {
    $requete = $pdo->prepare("UPDATE utilisateur SET login=?, email=?, role=? WHERE iduser=?");
    $requete->execute([$login, $email, $role, $idUser]);
}

// Redirection
header("location:utilisateurs.php");
exit();
