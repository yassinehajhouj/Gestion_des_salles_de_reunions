<?php
require_once("connexiondb.php");
require_once("../les_fonctions/fonctions.php");

$validationErrors = array();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login = $_POST['login'];
    $pwd1 = $_POST['pwd1'];
    $pwd2 = $_POST['pwd2'];
    $email = $_POST['email'];

    if (isset($login)) {
        $filtredLogin = filter_var($login, FILTER_SANITIZE_STRING);
        if (strlen($filtredLogin) < 4) {
            $validationErrors[] = "Erreur : Le login doit contenir au moins 4 caractères.";
        }
    }

    if (isset($pwd1) && isset($pwd2)) {
        if (empty($pwd1)) {
            $validationErrors[] = "Erreur : Le mot de passe ne doit pas être vide.";
        }
        if (md5($pwd1) !== md5($pwd2)) {
            $validationErrors[] = "Erreur : Les deux mots de passe ne sont pas identiques.";
        }
    }

    if (isset($email)) {
        $filtredEmail = filter_var($email, FILTER_SANITIZE_EMAIL);
        if (!filter_var($filtredEmail, FILTER_VALIDATE_EMAIL)) {
            $validationErrors[] = "Erreur : Email non valide.";
        }
    }

    if (empty($validationErrors)) {
        if (rechercher_par_login($login) == 0 && rechercher_par_email($email) == 0) {
            $requete = $pdo->prepare("INSERT INTO utilisateur(login,email,pwd,role,etat) 
                VALUES(:plogin,:pemail,:ppwd,:prole,:petat)");
            $requete->execute([
                'plogin' => $login,
                'pemail' => $email,
                'ppwd' => md5($pwd1),
                'prole' => 'USER',  // Changé de VISITEUR à USER
                'petat' => 1        // Changé de 0 (inactif) à 1 (actif)
            ]);
            $success_msg = "Félicitations ! Votre compte a été créé avec succès. Vous pouvez maintenant vous connecter.";
            header("refresh:3;url=login.php"); // Redirection après 3 secondes
        } else {
            if (rechercher_par_login($login) > 0) {
                $validationErrors[] = 'Désolé, ce login existe déjà.';
            }
            if (rechercher_par_email($email) > 0) {
                $validationErrors[] = 'Désolé, cet email est déjà utilisé.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouveau Compte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }

        .card {
            margin-top: 50px;
            border: none;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }

        .btn-orange {
            background-color: #f37021;
            color: white;
            border: none;
        }

        .btn-orange:hover {
            background-color: #e35b11;
        }

        .form-control:focus {
            border-color: #f37021;
            box-shadow: 0 0 0 0.2rem rgba(243,112,33,0.25);
        }

        .input-password {
            position: relative;
        }

        .input-password input {
            padding-right: 40px;
        }

        .input-password .fa {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #aaa;
        }

        .alert {
            margin-top: 10px;
        }
    </style>
</head>
<body>

<div class="container col-md-6">
    <div class="card p-4">
        <div class="text-center mt-4">
            <img src="https://upload.wikimedia.org/wikipedia/commons/0/04/Logo-oncf.png" alt="Logo ONCF" style="width: 150px;">
        </div>
        <h3 class="text-center" style="color: #ff6600;">Créer un nouveau compte</h3>
        <form method="post" novalidate>

            <div class="mb-3">
                <input type="text" name="login" class="form-control" required minlength="4"
                       placeholder="Nom d'utilisateur">
            </div>

            <div class="mb-3 input-password">
                <input type="password" name="pwd1" id="pwd1" class="form-control" required minlength="3"
                       placeholder="Mot de passe">
                <i class="fa fa-eye" onclick="togglePwd('pwd1', this)"></i>
            </div>

            <div class="mb-3 input-password">
                <input type="password" name="pwd2" id="pwd2" class="form-control" required minlength="3"
                       placeholder="Confirmer mot de passe">
                <i class="fa fa-eye" onclick="togglePwd('pwd2', this)"></i>
            </div>

            <div class="mb-3">
                <input type="email" name="email" class="form-control" required placeholder="Email">
            </div>

            <div class="d-grid">
              <button type="submit" class="btn btn-orange btn-block">
                Créer le compte
               </button>
            </div>
        </form>

        <?php if (!empty($validationErrors)) {
            foreach ($validationErrors as $error) {
                echo '<div class="alert alert-danger">' . $error . '</div>';
            }
        } ?>

        <?php if (isset($success_msg)) {
            echo '<div class="alert alert-success">' . $success_msg . '</div>';
        } ?>

        <div class="extra-links mt-3 text-center">
            <a href="login.php" style="color: #ff6600;">← Retour à la connexion</a>
        </div>
    </div>
</div>

<script>
function togglePwd(inputId, icon) {
    const input = document.getElementById(inputId);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        input.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
}
</script>

</body>
</html>