<?php
require_once('identifier.php');
require_once('connexiondb.php');



$idUser = isset($_GET['idUser']) ? intval($_GET['idUser']) : 0;

// Empêcher un utilisateur non admin d'éditer les autres comptes
if ($_SESSION['user']['role'] !== 'ADMIN' && $_SESSION['user']['iduser'] != $idUser) {
    header("location:utilisateurs.php");
    exit();
}

// Récupérer les données de l'utilisateur à modifier
$requete = $pdo->prepare("SELECT * FROM utilisateur WHERE iduser = ?");
$requete->execute([$idUser]);
$user = $requete->fetch();

if (!$user) {
    header("location:utilisateurs.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Éditer Utilisateur</title>
    <link rel="stylesheet" href="../css/bootstrap.css">
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    <link rel="stylesheet" href="../css/monstyle.css">
     <style>
        body {
            background-image: url('../images/background.jpg'); /* Remplace avec ton image si tu veux */
            background-size: cover;
            background-attachment: fixed;
        }

        .panel-heading {
            background-color: #ff6600 !important;
            color: white !important;
            text-align: center;
            font-size: 16px;
            font-weight: bold;
        }

        .btn-orange {
            background-color: #ff6600;
            border-color: #e65c00;
            color: white;
        }

        .btn-orange:hover {
            background-color: #e65c00;
            color: white;
        }

        .pagination > .active > a {
            background-color: #ff6600 !important;
            border-color: #e65c00 !important;
        }

        .margetop60 {
            margin-top: 30px;
        }

        table {
            background-color: white;
        }
    </style>
</head>
<body>

<?php include("menu.php"); ?>


<div class="container">
    <div class="panel panel-primary margetop60">
        <div class="panel-heading">Édition de l'utilisateur: <?php echo htmlspecialchars($user['login']); ?></div>
        <div class="panel-body">
            <form method="post" action="updateUtilisateur.php" class="form">
                <input type="hidden" name="idUser" value="<?php echo $user['iduser']; ?>"/>

                <div class="form-group">
                    <label for="login">Login :</label>
                    <input type="text" name="login" class="form-control" value="<?php echo htmlspecialchars($user['login']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email :</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>

                <?php if ($_SESSION['user']['role'] === 'ADMIN') { ?>
                    <div class="form-group">
                        <label for="role">Rôle :</label>
                        <select name="role" class="form-control">
                            <option value="ADMIN" <?php if ($user['role'] == "ADMIN") echo "selected"; ?>>ADMIN</option>
                            <option value="USER" <?php if ($user['role'] == "USER") echo "selected"; ?>>USER</option>
                        </select>
                    </div>
                    </div>
                <?php } else { ?>
                    <input type="hidden" name="role" value="<?php echo $user['role']; ?>">
                    <input type="hidden" name="etat" value="<?php echo $user['etat']; ?>">
                <?php } ?>

                          <button type="submit" class="btn btn-orange">
                                <span class="glyphicon glyphicon-save"></span>  Enregistrer
                        </button>
                <a href="utilisateurs.php" class="btn btn-info">
                    <span class="glyphicon glyphicon-arrow-left"></span> Retour
                </a>
            </form>
        </div>
    </div>
</div>

</body>
</html>


