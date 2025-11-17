<?php
require_once('identifier.php');
require_once('connexiondb.php');

$iduser = $_SESSION['user']['iduser'];
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $oldpwd = $_POST['oldpwd'] ?? "";
    $newpwd = $_POST['newpwd'] ?? "";
    $confpwd = $_POST['confpwd'] ?? "";

    if ($newpwd !== $confpwd) {
        $msg = "<div class='alert alert-warning text-center'><strong>⚠ Les mots de passe ne correspondent pas.</strong></div>";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE iduser = ? AND pwd = MD5(?)");
        $stmt->execute([$iduser, $oldpwd]);

        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("UPDATE utilisateur SET pwd = MD5(?) WHERE iduser = ?");
            $stmt->execute([$newpwd, $iduser]);
            $msg = "<div class='alert alert-success text-center'><strong>✔ Mot de passe changé avec succès.</strong></div>";
        } else {
            $msg = "<div class='alert alert-danger text-center'><strong>❌ Ancien mot de passe incorrect.</strong></div>";
        }
    }
}
?>

<!DOCTYPE HTML>
<html lang="fr">
<head>
    <meta charset="utf-8"/>
    <title>Changement de mot de passe</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

    

    <style>
        body {
            background-image: url('../images/background.jpg');
            background-size: cover;
            background-attachment: fixed;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container.editpwd-page {
            max-width: 600px;
            margin: 60px auto;
            background-color: rgba(255, 255, 255, 0.97);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }

        h1 {
            color: #ff6600;
            font-weight: bold;
        }

        .input-container {
            position: relative;
            margin-bottom: 25px;
        }

        .input-container input {
            width: 100%;
            padding-right: 45px;
            height: 45px;
        }

        .input-container .fa-eye {
            position: absolute;
            right: 15px;
            top: 12px;
            cursor: pointer;
            color: #888;
        }

        .btn-orange {
            background-color: #ff6600;
            border: none;
            color: #fff;
            font-weight: bold;
            padding: 10px 25px;
            border-radius: 5px;
        }

        .btn-orange:hover {
            background-color: #e65c00;
        }

        .btn-default {
            border-radius: 5px;
        }
    </style>

    <script src="../js/jquery-3.3.1.js"></script>
    <script>
        $(function () {
            $('.fa-eye').on('click', function () {
                const input = $(this).siblings('input');
                const type = input.attr('type') === 'password' ? 'text' : 'password';
                input.attr('type', type);
                $(this).toggleClass('fa-eye-slash');
            });
        });
    </script>
</head>
<body>
<?php include("menu.php"); ?>
<div class="container editpwd-page">
    <h1 class="text-center">Changement de mot de passe</h1>

    <?php if (!empty($msg)) echo $msg; ?>

    <form class="form-horizontal" method="post">
        <!-- Ancien mot de passe -->
        <div class="input-container">
            <input type="password" name="oldpwd" class="form-control" placeholder="Ancien mot de passe" required>
            <i class="fa fa-eye"></i>
        </div>

        <!-- Nouveau mot de passe -->
        <div class="input-container">
            <input type="password" name="newpwd" class="form-control" placeholder="Nouveau mot de passe" minlength="4" required>
            <i class="fa fa-eye"></i>
        </div>

        <!-- Confirmation -->
        <div class="input-container">
            <input type="password" name="confpwd" class="form-control" placeholder="Confirmer le nouveau mot de passe" required>
            <i class="fa fa-eye"></i>
        </div>

        <!-- Boutons -->
        <div class="text-center">
            <button type="submit" class="btn btn-orange">
                <i class="fa fa-check"></i> Enregistrer
            </button>
            &nbsp;
            <a  href="javascript:history.back()" class="btn btn-default">Retour</a>
        </div>
    </form>
</div>

</body>
</html>
