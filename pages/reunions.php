<?php
require_once('identifier.php');
require_once("connexiondb.php");

$date = isset($_GET['date']) ? $_GET['date'] : "";
$idsalle = isset($_GET['idsalle']) ? $_GET['idsalle'] : 0;

$size = isset($_GET['size']) ? $_GET['size'] : 5;
$page = isset($_GET['page']) ? $_GET['page'] : 1;
$offset = ($page - 1) * $size;

$requeteSalle = "SELECT * FROM salle";

$conditionDate = !empty($date) ? "r.date = '$date'" : "1=1";
$conditionSalle = $idsalle != 0 ? "AND s.idsalle = $idsalle" : "";

// Modification pour trier par date décroissante et vérifier si la date est passée
$requeteReunion = "
    SELECT r.*, s.nom AS nomSalle, u.login AS organisateur,
           CASE WHEN r.date < CURDATE() THEN 1 ELSE 0 END AS estPassee
    FROM reunion r
    JOIN salle s ON r.salleId = s.idsalle
    JOIN utilisateur u ON r.utilisateurId = u.iduser
    WHERE $conditionDate $conditionSalle
    ORDER BY r.date DESC, r.heureDebut DESC
    LIMIT $size OFFSET $offset";

$requeteCount = "
    SELECT COUNT(*) countR
    FROM reunion r
    JOIN salle s ON r.salleId = s.idsalle
    WHERE $conditionDate $conditionSalle";

$resultatSalle = $pdo->query($requeteSalle);
$resultatReunion = $pdo->query($requeteReunion);
$resultatCount = $pdo->query($requeteCount);
$tabCount = $resultatCount->fetch();
$nbrReunions = $tabCount['countR'];

$reste = $nbrReunions % $size;
$nbrPage = ($reste === 0) ? $nbrReunions / $size : floor($nbrReunions / $size) + 1;
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Gestion des réunions ONCF</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    <link rel="stylesheet" href="../css/monstyle.css">
    <style>
        body {
            background: #f8f8f8;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .panel-heading {
            background: linear-gradient(135deg, #ff6600, #ff6600) !important;
            color: white !important;
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            border: none;
        }

        .btn-orange {
            background-color: #ff6600;
            border-color: #e65c00;
            color: white;
            transition: all 0.3s;
        }

        .btn-orange:hover {
            background-color: #e65c00;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .btn-oncf {
            background-color: #ff6600;
            border-color: #ff6600;
            color: white;
            transition: all 0.3s;
        }

        .btn-oncf:hover {
            background-color: #ff6600;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .pagination > .active > a {
            background: linear-gradient(135deg, #ff6600, #ff6600) !important;
            border-color: #ff6600 !important;
        }

        .table th {
            background-color: #ff6600;
            color: white;
            font-weight: 600;
        }

        .table th:nth-child(1) { background-color: #ff6600; }
        .table th:nth-child(2) { background-color: #ff6600; }
        .table th:nth-child(3) { background-color: #ff6600; }
        .table th:nth-child(4) { background-color: #ff6600; }
        .table th:nth-child(5) { background-color: #ff6600; }
        .table th:nth-child(6) { background-color: #ff6600; }
        .table th:nth-child(7) { background-color: #ff6600; }

        .margetop60 {
            margin-top: 60px;
        }

        table {
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .heures-reunion {
            white-space: nowrap;
            font-weight: 500;
        }

        .container {
            max-width: 95%;
        }

        .text-center h1 {
            color: #ff6600;
            font-weight: 700;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.1);
            position: relative;
            display: inline-block;
            padding-bottom: 10px;
        }

        .text-center h1::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 3px;
            background: linear-gradient(90deg, #ff6600, #ff6600);
            border-radius: 3px;
        }

        .panel-primary {
            border: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        .panel-body {
            padding: 20px;
        }

        .form-control {
            border-radius: 4px;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: #005baa;
            box-shadow: 0 0 0 0.2rem rgba(0, 91, 170, 0.25);
        }

        .modal-header {
            background: linear-gradient(135deg, #ff6600, #005baa);
            color: white;
        }

        .btn-danger {
            transition: all 0.3s;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .reunion-passee {
            background-color: #f8f8f8;
            color: #999;
        }
.col-participants {
    white-space: normal;   /* Permet le retour à la ligne */
    word-break: break-word;/* Autorise la coupure si nécessaire */
     max-width: 250px;
}

.col-participants span::after {
    content: ", ";
}
.col-Objectif {
    white-space: normal;   /* Autorise le retour à la ligne */
    word-wrap: break-word; /* Coupe si un mot est trop long */
    max-width: 200px;      /* Limite la largeur */
}.col-Salle{
    white-space: normal;   /* Autorise le retour à la ligne */
    word-wrap: break-word; /* Coupe si un mot est trop long */
    max-width: 200px;      /* Limite la largeur */
}


    </style>
</head>

<body>
<?php require("menu.php"); ?>

<div class="container">
    <div class="text-center" style="margin: 3px 0;">
        <h1 style="font-size:35px;"> Bienvenue — Gérez et suivez vos réservations facilement</h1>
    </div>

    <div class="panel panel-success margetop30">
        <div class="panel-body text-center">
            <form method="get" action="reunions.php" class="form-inline">

                <div class="form-group">
                    <label>Date :</label>
                    <input type="date" name="date" class="form-control" value="<?php echo $date ?>"/>
                </div>

                <label for="idsalle">Salle:</label>
                <select name="idsalle" class="form-control" id="idsalle">
                    <option value="0">Toutes les salles</option>
                    <?php while ($salle = $resultatSalle->fetch()) { ?>
                        <option value="<?php echo $salle['idsalle'] ?>" <?php if ($salle['idsalle'] == $idsalle) echo "selected" ?>>
                            <?php echo $salle['nom'] ?>
                        </option>
                    <?php } ?>
                </select>

                <button type="submit" class="btn btn-oncf ml-2">
                    <span class="glyphicon glyphicon-search"></span> Chercher...
                </button>
                 <a href="utilisateurs.php" class="btn btn-default">
                  <span class="glyphicon glyphicon-refresh"></span> Réinitialiser
              </a>
            </form>
        </div>
    </div>

    <div class="panel panel-primary">
        <div class="panel-heading">Liste des Réunions (<?php echo $nbrReunions ?>)</div>
        <div class="panel-body">
            <table class="table table-striped table-bordered text-center">
                <thead>
                    <tr>
                        <th class="col-Objectif">Objectif</th>
                        <th>Date</th>
                        <th>Heures</th>
                        <th>Organisateur</th>
                        <th class="col-Salle">Salle</th>
                        <th class="col-participants">Participants</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($reunion = $resultatReunion->fetch()) { 
                        $canEdit = ($_SESSION['user']['role'] == 'ADMIN' || $reunion['utilisateurId'] == $_SESSION['user']['iduser']);
                        $isPast = $reunion['estPassee'] == 1;
                        ?>
                        <tr class="<?php echo $isPast ? 'reunion-passee' : '' ?>">
                            <td class="col-Objectif"><?php echo $reunion['objectif'] ?></td>
                            <td><?php echo $reunion['date'] ?></td>
                            <td class="heures-reunion">
                                <?php echo substr($reunion['heureDebut'], 0, 5); ?> - <?php echo substr($reunion['heureFin'], 0, 5); ?>
                            </td>
                            <td><?php echo $reunion['organisateur'] ?></td>
                            <td class="col-Salle"><?php echo $reunion['nomSalle'] ?></td>
                          <td class="col-participants"><?php echo str_replace(",", ", ", $reunion['participants']); ?></td>

                            <td>
                                <?php if ($canEdit && !$isPast) { ?>
                                    <a href="editerReunion.php?id=<?php echo $reunion['idreunion'] ?>" class="btn btn-orange btn-xs">
                                        <span class="glyphicon glyphicon-edit"></span>
                                    </a>
                                    
                                    <button class="btn btn-oncf btn-xs" data-toggle="modal" data-target="#modalDelete<?php echo $reunion['idreunion']; ?>">
                                        <span class="glyphicon glyphicon-trash"></span>
                                    </button>

                                    <div class="modal fade" id="modalDelete<?php echo $reunion['idreunion']; ?>" tabindex="-1" role="dialog">
                                        <div class="modal-dialog modal-sm" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Confirmation</h5>
                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                </div>
                                                <div class="modal-body text-center">
                                                    <p>Voulez-vous vraiment supprimer cette réunion ?</p>
                                                </div>
                                                <div class="modal-footer justify-content-center">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Annuler</button>
                                                    <a href="supprimerReunion.php?id=<?php echo $reunion['idreunion']; ?>" class="btn btn-danger btn-sm">Supprimer</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php } else { ?>
                                    <button class="btn btn-default btn-xs" disabled title="<?php echo $isPast ? 'Réunion passée - Modification impossible' : 'Action non autorisée' ?>">
                                        <span class="glyphicon glyphicon-ban-circle"></span>
                                    </button>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>

            <div class="text-center">
                <ul class="pagination">
                    <?php for ($i = 1; $i <= $nbrPage; $i++) { ?>
                        <li class="<?php if ($i == $page) echo 'active' ?>">
                            <a href="reunions.php?page=<?php echo $i; ?>&date=<?php echo $date ?>&idsalle=<?php echo $idsalle ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
</body>
</html>