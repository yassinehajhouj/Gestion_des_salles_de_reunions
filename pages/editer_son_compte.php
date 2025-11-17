<?php
require_once('identifier.php');
require_once('connexiondb.php');

$idUser = isset($_GET['idUser']) ? intval($_GET['idUser']) : $_SESSION['user']['iduser'];

if ($_SESSION['user']['iduser'] != $idUser) {
    header("Location: alerte.php?message=".urlencode("Vous ne pouvez modifier que votre propre compte."));
    exit();
}

$requete = "SELECT * FROM utilisateur WHERE iduser = ?";
$stmt = $pdo->prepare($requete);
$stmt->execute([$idUser]);
$utilisateur = $stmt->fetch();

if (!$utilisateur) {
    header("Location: alerte.php?message=".urlencode("Utilisateur introuvable."));
    exit();
}

$login = $utilisateur['login'];
$email = $utilisateur['email'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Edition de mon compte</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        body {
            background-image: url('../images/background.jpg');
            background-size: cover;
            background-attachment: fixed;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        
        .navbar-fixed-top {
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }
        
        .edit-account-container {
            max-width: 600px;
            margin: 80px auto 40px;
            background-color: rgba(255, 255, 255, 0.97);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }
        
        h1.text-center {
            color: #ff6600;
            font-weight: bold;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-control {
            height: 45px;
            font-size: 16px;
            border-radius: 5px;
            border: 1px solid #ddd;
            padding: 10px 15px;
        }
        
        .form-control:focus {
            border-color: #ff6600;
            box-shadow: 0 0 0 0.2rem rgba(255, 102, 0, 0.25);
        }
        
        .btn-orange {
            background-color: #ff6600;
            border: none;
            color: #fff;
            font-weight: bold;
            padding: 10px 25px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .btn-orange:hover {
            background-color: #e65c00;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .btn-default {
            border-radius: 5px;
            padding: 10px 25px;
        }
        
        label {
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
            color: #555;
        }
        
        .change-pwd-link {
            color: #ff6600;
            font-size: 16px;
            margin-top: 20px;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .change-pwd-link:hover {
            color: #e65c00;
            text-decoration: none;
            transform: translateX(5px);
        }
    </style>
</head>
<body>
    <!-- Menu fixe en haut -->
    <nav class="navbar navbar-inverse navbar-fixed-top">
        <?php include("menu.php"); ?>
    </nav>

    <!-- Contenu principal avec le nouveau design -->
    <div class="edit-account-container">
        <h1 class="text-center">Édition de mon compte</h1>
        
        <form method="post" action="update_son_compte.php" class="form-horizontal">
            <input type="hidden" name="iduser" value="<?php echo $idUser; ?>">

            <div class="form-group">
                <label for="login">Login :</label>
                <input type="text" name="login" class="form-control" 
                       value="<?php echo htmlspecialchars($login); ?>" 
                       placeholder="Votre identifiant" required>
            </div>

            <div class="form-group">
                <label for="email">Adresse email :</label>
                <input type="email" name="email" class="form-control" 
                       value="<?php echo htmlspecialchars($email); ?>" 
                       placeholder="Votre adresse email" required>
            </div>

            <div class="text-center">
                <button type="submit" class="btn btn-orange">
                    <i class="fa fa-check"></i> Enregistrer
                </button>
                &nbsp;
                <a href="javascript:history.back()" class="btn btn-default">
                    <i class="fa fa-arrow-left"></i> Retour
                </a>
            </div>
            
            <div class="text-center">
                <a href="editPwd.php" class="change-pwd-link">
                    <i class="fa fa-lock"></i> Changer mon mot de passe
                </a>
            </div>
        </form>
    </div>

    <script src="../js/jquery-3.2.1.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>