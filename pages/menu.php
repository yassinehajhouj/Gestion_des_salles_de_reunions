<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion ONCF</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;700&display=swap" rel="stylesheet">

    <style>
        body {
            margin: 0;
            font-family: 'Montserrat', sans-serif;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background-color: #f5f5f5;
        }

        /* BARRE DE NAVIGATION HORIZONTALE */
        .top-navbar {
            width: 100%;
            background-color: #ff6600;
            color: white;
            padding: 15px 30px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .nav-group {
            display: flex;
            align-items: center;
        }

        .top-navbar .brand {
            font-size: 22px;
            font-weight: bold;
            color: white;
            text-decoration: none;
            margin-right: 30px;
            white-space: nowrap;
        }

        .top-navbar ul {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
        }

        .top-navbar ul li {
            margin: 0 10px;
        }

        .top-navbar ul li a {
            display: block;
            padding: 10px 15px;
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: background 0.3s ease;
            border-radius: 4px;
            white-space: nowrap; /* Empêche le retour à la ligne */
        }

        .top-navbar ul li a:hover {
            background-color: #e65c00;
        }

        .top-navbar ul li a i {
            margin-right: 0px;
        }

        /* STYLE SPÉCIAL POUR LE NOM D’UTILISATEUR */
        .username {
            max-width: 200px;         /* Largeur max */
            overflow: hidden;         /* Cache le surplus */
            text-overflow: ellipsis;  /* Ajoute "..." si trop long */
            display: inline-block;    /* Obligatoire pour text-overflow */
            vertical-align: middle;
            white-space: nowrap;      /* Toujours sur une seule ligne */
        }

        /* CONTENU PRINCIPAL */
        .main-content {
            margin-top: 0px;
            padding: 0;
            background-image: url('../images/oncf.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            flex-grow: 1;
            position: relative;
        }

        .background-overlay {
            background-color: rgba(255, 255, 255, 0.92);
            position: absolute;
            top: 0; bottom: 0; left: 0; right: 0;
            z-index: 1;
        }

        .main-content .content {
            position: relative;
            z-index: 2;
            padding: 40px;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .top-navbar {
                flex-direction: column;
                padding: 15px;
            }
            
            .nav-group {
                width: 100%;
                justify-content: center;
                margin: 5px 0;
            }
            
            .top-navbar .brand {
                margin-right: 0;
                margin-bottom: 10px;
            }
            
            .main-content {
                margin-top: 180px;
            }
        }

        @media (max-width: 576px) {
            .top-navbar ul li {
                margin: 0 5px;
            }
            
            .top-navbar ul li a {
                padding: 8px 10px;
                font-size: 12px;
            }
            
            .top-navbar ul li a i {
                margin-right: 5px;
            }
        }
    </style>
</head>

<body>

<!-- Barre de navigation horizontale -->
<div class="top-navbar">
    <div class="nav-group">
        <a href="../index.php" class="brand">gestion des salles de réunions — ONCF</a>
        <ul>
            <li><a href="salles.php"><i class="fa fa-vcard"></i> Salles</a></li>
            <li><a href="reunions.php"><i class="fa fa-vcard"></i> Réunions</a></li>
            <li><a href="Utilisateurs.php"><i class="fa fa-users"></i> Utilisateurs</a></li>
        </ul>
    </div>
    
    <div class="nav-group">
        <ul>
            <li>
                <a class="username" href="editer_son_compte.php?idUser=<?= $_SESSION['user']['iduser'] ?>">
                    <i class="fa fa-user"></i> <?= htmlspecialchars($_SESSION['user']['login']) ?>
                </a>
            </li>
            <li><a href="seDeconnecter.php"><i class="fa fa-sign-out"></i> Déconnexion</a></li>
        </ul>
    </div>
</div>

<!-- Contenu principal -->
<div class="main-content" id="main-content">
    <div class="background-overlay"></div>
    <div class="content">
        <!-- Contenu dynamique ici -->
    </div>
</div>

<!-- JS -->
<script src="../js/jquery-3.6.0.min.js"></script>
<script src="../js/bootstrap.min.js"></script>

</body>
</html>
