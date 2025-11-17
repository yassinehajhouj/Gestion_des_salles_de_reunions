<?php
require_once('identifier.php');
require_once("connexiondb.php");

$nom = isset($_GET['nom']) ? $_GET['nom'] : "";
$size = isset($_GET['size']) ? $_GET['size'] : 6;
$page = isset($_GET['page']) ? $_GET['page'] : 1;
$offset = ($page - 1) * $size;

$requete = "SELECT * FROM salle WHERE nom LIKE '%$nom%' LIMIT $size OFFSET $offset";
$requeteCount = "SELECT COUNT(*) as countF FROM salle WHERE nom LIKE '%$nom%'";

$resultatF = $pdo->query($requete);
$resultatCount = $pdo->query($requeteCount);
$tabCount = $resultatCount->fetch();
$nbrsalle = $tabCount['countF'];

$reste = $nbrsalle % $size;
$nbrPage = ($reste === 0) ? ($nbrsalle / $size) : (floor($nbrsalle / $size) + 1);
?>
<!DOCTYPE HTML>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Gestion des salles</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="../css/monstyle.css">

    <style>
        body {
            background-image: url('../images/background.jpg');
            background-size: cover;
            background-attachment: fixed;
        }

        .panel-heading {
            background-color: #ff6600 !important;
            color: white !important;
            text-align: center;
            font-size: 18px;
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
            margin-top: 60px;
        }

        /* Styles cartes salle */
        .card-salle {
            background: white;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.15);
            padding: 20px;
            margin-bottom: 20px;
            transition: box-shadow 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .card-salle:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }
        .card-header {
            font-size: 20px;
            font-weight: 700;
            color: #ff6600;
            margin-bottom: 12px;
        }
        .card-content p {
            font-size: 16px;
            margin: 5px 0;
            color: #333;
        }
        .card-actions {
            margin-top: 15px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .salle-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 4px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
        }

        /* Formulaire flex pour aligner éléments */
        form.form-inline {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }
        form.form-inline > div {
            display: flex;
            align-items: center;
        }
        form.form-inline input.form-control {
            margin-right: 8px;
        }
    </style>
</head>

<body>
<?php include("menu.php"); ?>

<div class="container">
  <div class="text-center" style="margin: 3px 0;">
    <h2 style="font-size:24px; font-weight:700; color:#ff6600;">Bienvenue — Gérez et Organisez vos réunions en toute simplicité</h2>
  </div>

  <div class="panel panel-success margetop30">
    <div class="panel-body">
      <form method="get" action="salles.php" class="form-inline">
        <div>
          <input type="text" name="nom" placeholder="Nom de la salle" class="form-control" value="<?php echo htmlspecialchars($nom); ?>" />
          <button type="submit" class="btn btn-orange">
            <span class="glyphicon glyphicon-search"></span> Chercher...
          </button>
        </div>

        <?php if ($_SESSION['user']['role'] == 'ADMIN') { ?>
          <a href="nouvellesalle.php" class="btn btn-orange">
            <span class="glyphicon glyphicon-plus"></span> Ajouter une Salle
          </a>
        <?php } ?>
      </form>
    </div>
  </div>

  <?php 
  // Système de gestion des messages corrigé
  if (isset($_GET['message'])) {
      switch($_GET['message']) {
          case 'ajout_ok':
              echo '<div class="alert alert-success"><span class="glyphicon glyphicon-ok"></span> Salle ajoutée avec succès</div>';
              break;
          case 'modification_ok':
              echo '<div class="alert alert-success"><span class="glyphicon glyphicon-ok"></span> Salle modifiée avec succès</div>';
              break;
          case 'suppression_ok':
              echo '<div class="alert alert-success"><span class="glyphicon glyphicon-ok"></span> Salle supprimée avec succès</div>';
              break;
          case 'suppression_error':
              echo '<div class="alert alert-danger"><span class="glyphicon glyphicon-warning-sign"></span> Impossible de supprimer : cette salle est liée à une ou plusieurs réunions</div>';
              break;
          default:
              break;
      }
  }
  ?>

  <div class="panel panel-primary">
    <div class="panel-heading text-center">
      Liste Des Salles (<?php echo $nbrsalle ?> salle<?php echo $nbrsalle > 1 ? 's' : ''; ?>)
    </div>
    <div class="panel-body">
      <div class="row">
        <?php while ($salle = $resultatF->fetch()) { ?>
          <div class="col-md-6">
            <div class="card-salle">
              <div>
                <!-- Ajout de l'image de la salle -->
                <img src="../images/<?php echo htmlspecialchars($salle['photo']); ?>" 
                     class="salle-image" 
                     alt="<?php echo htmlspecialchars($salle['nom']); ?>"
                     onerror="this.src='../images/default_room.jpg'">
                
                <div class="card-header"><?php echo htmlspecialchars($salle['nom']); ?></div>
                <div class="card-content">
                  <p><strong>Localisation :</strong> <?php echo htmlspecialchars($salle['position']); ?></p>
                  <p><strong>Capacité :</strong> <?php echo htmlspecialchars($salle['capacite']); ?> personnes</p>
                </div>
              </div>
              <div class="card-actions">
                <a href="nouvelleReunion.php?idsalle=<?php echo $salle['idsalle']; ?>" class="btn btn-success btn-sm">
                  <span class="glyphicon glyphicon-calendar"></span> Réserver une réunion
                </a>
                <?php if ($_SESSION['user']['role'] == 'ADMIN') { ?>
                  <a href="editersalle.php?idsalle=<?php echo $salle['idsalle']; ?>" class="btn btn-orange btn-sm">
                    <span class="glyphicon glyphicon-edit"></span> Modifier
                  </a>
                  <button class="btn btn-danger btn-sm" data-toggle="modal" data-target="#modalDelete<?php echo $salle['idsalle']; ?>">
                    <span class="glyphicon glyphicon-trash"></span> Supprimer
                  </button>

                  <!-- Modal confirmation suppression -->
                  <div class="modal fade" id="modalDelete<?php echo $salle['idsalle']; ?>" tabindex="-1" role="dialog" aria-labelledby="modalLabel<?php echo $salle['idsalle']; ?>" aria-hidden="true">
                    <div class="modal-dialog modal-sm" role="document">
                      <div class="modal-content">
                        <div class="modal-header bg-danger text-white">
                          <h5 class="modal-title" id="modalLabel<?php echo $salle['idsalle']; ?>">Confirmation</h5>
                          <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body text-center">
                          <p>Voulez-vous vraiment supprimer <strong><?php echo htmlspecialchars($salle['nom']); ?></strong> ?</p>
                        </div>
                        <div class="modal-footer justify-content-center">
                          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Annuler</button>
                          <a href="supprimersalle.php?idsalle=<?php echo $salle['idsalle']; ?>" class="btn btn-danger btn-sm">Supprimer</a>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php } ?>
              </div>
            </div>
          </div>
        <?php } ?>
      </div>

      <!-- Pagination -->
      <div class="text-center">
        <ul class="pagination">
          <?php for ($i = 1; $i <= $nbrPage; $i++) { ?>
            <li class="<?php if ($i == $page) echo 'active'; ?>">
              <a href="salles.php?page=<?php echo $i; ?>&nom=<?php echo urlencode($nom); ?>">
                <?php echo $i; ?>
              </a>
            </li>
          <?php } ?>
        </ul>
      </div>

    </div>
  </div>
</div>

<!-- JS Bootstrap -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>