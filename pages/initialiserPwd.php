<?php
require_once('connexiondb.php');
require_once('../les_fonctions/fonctions.php');

$email = isset($_POST['email']) ? trim($_POST['email']) : "";
$erreur = "";
$msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user = rechercher_user_par_email($email);

    if ($user != null) {
        $id = $user['iduser'];

        // Réinitialisation du mot de passe à "123@456$789#"
        $requete = $pdo->prepare("UPDATE utilisateur SET pwd = MD5('123@456$789#') WHERE iduser = ?");
        $requete->execute([$id]);

        $to = $user['email'];
        $objet = "Initialisation de votre mot de passe";
        $content = "Bonjour,\n\nVotre nouveau mot de passe est :123@456$789#\nVeuillez le modifier à la prochaine ouverture de session.\n\nCordialement.";
        $entetes = "From:gestion des salles de réunions<yassinehajhouj15@gmail.com>\r\n";

        if (mail($to, $objet, $content, $entetes)) {
            $erreur = "non";
            $msg = "Un message contenant votre nouveau mot de passe a été envoyé sur votre adresse Email.";
        } else {
            $erreur = "oui";
            $msg = "Erreur lors de l'envoi de l'email. Vérifiez la configuration SMTP dans XAMPP.";
        }

    } else {
        $erreur = "oui";
        $msg = "<strong>Erreur !</strong> L'adresse email est incorrecte.";
    }
}
?>

<!DOCTYPE HTML>
<html>
<head>
    <meta charset="utf-8"/>
    <title>Récupération de mot de passe | Gestion des salles</title>
    <link rel="stylesheet" type="text/css" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .panel {
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin-top: 50px;
            border: none;
        }
        .panel-heading {
            background-color: #ff6600 !important;
            color: white !important;
            font-size: 18px;
            font-weight: 600;
            border-radius: 8px 8px 0 0 !important;
            padding: 15px;
            text-align: center;
        }
        .panel-body {
            padding: 30px;
            background-color: #fff;
            border-radius: 0 0 8px 8px;
        }
        .form-control {
            height: 45px;
            border-radius: 4px;
            border: 1px solid #ddd;
            padding-left: 15px;
            box-shadow: none;
        }
        .form-control:focus {
            border-color: #ff6600;
            box-shadow: 0 0 0 0.2rem rgba(255, 102, 0, 0.25);
        }
        .btn-success {
            background-color: #28a745;
            border-color: #28a745;
            width: 100%;
            padding: 12px;
            font-weight: 600;
            border-radius: 4px;
            margin-top: 15px;
        }
        .btn-success:hover {
            background-color: #218838;
            border-color: #1e7e34;
        }
        .alert {
            border-radius: 4px;
            padding: 15px;
        }
        .control-label {
            font-weight: 500;
            color: #555;
            margin-bottom: 8px;
            display: block;
        }
        .container {
            max-width: 500px;
        }
        .password-icon {
            position: absolute;
            right: 15px;
            top: 10px;
            color: #777;
        }
        .form-group {
            position: relative;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="panel panel-primary">
        <div class="panel-heading">
            <i class="fas fa-key"></i> Réinitialisation du mot de passe
        </div>
        <div class="panel-body">
            <?php if (!empty($msg)) { ?>
                <div class="alert alert-<?php echo $erreur === "oui" ? 'danger' : 'success'; ?>">
                    <?= $msg ?>
                </div>
                <?php if ($erreur === "non") {
                    header("refresh:3;url=login.php");
                    exit();
                } else {
                    header("refresh:3;url=initialiserPwd.php");
                    exit();
                }
            } ?>

            <form method="post" class="form">
                <div class="form-group">
                    <label class="control-label">Adresse email de récupération</label>
                    <div class="input-group">
                        <span class="input-group-addon"><i class="fas fa-envelope"></i></span>
                        <input type="email" name="email" class="form-control" required placeholder="exemple@oncf.ma"/>
                    </div>
                </div>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-sync-alt"></i> Réinitialiser le mot de passe
                </button>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="../js/bootstrap.min.js"></script>
</body>
</html>