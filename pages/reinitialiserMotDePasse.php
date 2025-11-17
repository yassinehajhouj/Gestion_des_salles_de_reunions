<?php
session_start();
require_once("connexiondb.php");

if (!isset($_GET['token']) || $_GET['token'] !== $_SESSION['reset_token']) {
    die("Lien invalide ou expiré.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $newPwd = $_POST['newPwd'];
    $hashedPwd = md5($newPwd);

    $iduser = $_SESSION['reset_user_id'];
    $requete = $pdo->prepare("UPDATE utilisateur SET pwd = ? WHERE iduser = ?");
    $requete->execute([$hashedPwd, $iduser]);

    unset($_SESSION['reset_token']);
    unset($_SESSION['reset_user_id']);

    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Nouveau mot de passe</title>
    <link rel="stylesheet" type="text/css" href="../css/bootstrap.min.css">
</head>
<body>
<div class="container col-md-6 col-md-offset-3 col-lg-4 col-lg-offset-4">
    <div class="panel panel-primary margetop60">
        <div class="panel-heading">Nouveau mot de passe</div>
        <div class="panel-body">
            <form method="post">
                <div class="form-group">
                    <label for="newPwd">Nouveau mot de passe :</label>
                    <input type="password" name="newPwd" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-success">Réinitialiser</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
