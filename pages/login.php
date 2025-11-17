<?php
session_start();
$erreurLogin = isset($_SESSION['erreurLogin']) ? $_SESSION['erreurLogin'] : "";
session_destroy();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Connexion | ONCF</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- Bootstrap -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    
    <!-- Style personnalisé -->
    <link rel="stylesheet" href="../css/monstyle.css">

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }

        .login-container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .login-card {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }

        .logo-container {
            text-align: center;
            margin-bottom: 10px;
        }

        .logo-container img {
            width: 150px;
        }

        .btn-orange {
            background-color: #f37021;
            color: white;
            border: none;
        }

        .btn-orange:hover {
            background-color: #e35b11;
        }

        .extra-links {
            text-align: center;
            margin-top: 15px;
        }

        .extra-links a {
            color: #f37021;
            text-decoration: none;
        }

        .extra-links a:hover {
            text-decoration: underline;
        }

        .position-relative {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            top: 38px;
            right: 15px;
            cursor: pointer;
        }

        .toggle-password img {
            width: 20px;
            opacity: 0.6;
        }

        .toggle-password img:hover {
            opacity: 1;
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-card">
        <div class="logo-container">
            <img src="../images/Logo-oncf.png" alt="ONCF Logo">
        </div>
        <h2 class="text-center mb-4">Accédez à votre espace de gestion des salles de réunion</h2>
        
        <form method="post" action="seConnecter.php">
            <?php if (!empty($erreurLogin)) { ?>
                <div class="alert alert-danger">
                    <?= $erreurLogin ?>
                </div>
            <?php } ?>

            <div class="form-group mb-3">
                <label for="login">Login</label>
                <input type="text" name="login" class="form-control" placeholder="Votre login" required>
            </div>

            <div class="form-group mb-3 position-relative">
                <label for="pwd">Mot de passe</label>
                <input type="password" id="pwd" name="pwd" class="form-control" placeholder="Votre mot de passe" required>
                <span class="toggle-password" onclick="togglePassword()">
                    <img src="https://cdn-icons-png.flaticon.com/512/709/709612.png" alt="Afficher" id="eyeIcon">
                </span>
            </div>

            <button type="submit" class="btn btn-orange btn-block w-100 mb-2">
                <span class="glyphicon glyphicon-log-in"></span> Se connecter
            </button>

            <div class="extra-links">
                <a href="InitialiserPwd.php">Mot de passe oublié ?</a>
                <span> | </span>
                <a href="nouvelUtilisateur.php">Créer un compte</a>
            </div>
        </form>
    </div>
</div>

<!-- Script pour afficher/masquer mot de passe -->
<script>
function togglePassword() {
    const passwordInput = document.getElementById('pwd');
    const eyeIcon = document.getElementById('eyeIcon');

    if (passwordInput.type === "password") {
        passwordInput.type = "text";
        eyeIcon.src = "https://cdn-icons-png.flaticon.com/512/709/709612.png"; // œil ouvert
    } else {
        passwordInput.type = "password";
        eyeIcon.src = "https://cdn-icons-png.flaticon.com/512/565/565655.png"; // œil fermé
    }
}
</script>

</body>
</html>
