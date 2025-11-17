<?php
require_once('connexiondb.php');
require_once('identifier.php');

// Vérifier si l'utilisateur est admin
$isAdmin = ($_SESSION['user']['role'] == 'ADMIN');

// Recherche
$login = isset($_GET['login']) ? $_GET['login'] : "";

// Pagination
$size = isset($_GET['size']) ? intval($_GET['size']) : 5;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $size;

// Requête principale - Les admins en premier, puis par id décroissant
$requeteUser = $pdo->prepare(
    "SELECT * FROM utilisateur 
     WHERE login LIKE :login 
     ORDER BY role = 'ADMIN' DESC, iduser DESC 
     LIMIT :offset, :size"
);
$requeteUser->bindValue(':login', '%' . $login . '%', PDO::PARAM_STR);
$requeteUser->bindValue(':offset', $offset, PDO::PARAM_INT);
$requeteUser->bindValue(':size', $size, PDO::PARAM_INT);
$requeteUser->execute();

// Compter les utilisateurs
$requeteCount = $pdo->prepare("SELECT COUNT(*) AS countUser FROM utilisateur WHERE login LIKE :login");
$requeteCount->execute([':login' => '%' . $login . '%']);
$tabCount = $requeteCount->fetch();
$nbrUser = $tabCount['countUser'];
$nbrPage = ceil($nbrUser / $size);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Gestion des utilisateurs</title>
    <link rel="stylesheet" type="text/css" href="../css/bootstrap.css">
    <link rel="stylesheet" type="text/css" href="../css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="../css/monstyle.css">
    <style>
        body {
            background-image: url('../images/background.jpg');
            background-size: cover;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .container {
            flex: 1;
            padding-top: 20px;
        }
        .panel-heading {
            background-color: #ff6600 !important;
            color: white !important;
            text-align: center;
            font-size: 17px;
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
        .margetop30 {
            margin-top: 30px;
        }
        table {
            background-color: white;
            margin-bottom: 20px;
        }
        .admin-row {
            background-color: #fff3cd !important;
        }
    </style>
</head>
<body>

<?php include("menu.php"); ?>

<div class="container">
  <div class="text-center" style="margin: 3px 0;">
    <h2 style="font-size:30px; font-weight:700; color:#ff6600;">
        <?php echo $isAdmin ? 'Bienvenue — Gérez vos utilisateurs efficacement' : 'BienVenue — dans l’espace dédié aux utilisateurs'; ?>
    </h2>
  </div>
  
  <!-- Barre de recherche accessible à tous -->
  <div class="panel panel-success margetop30">
      <div class="panel-body text-center">
          <form method="get" action="utilisateurs.php" class="form-inline text-center">
              <input type="text" name="login" placeholder="Rechercher par login" class="form-control" value="<?php echo htmlspecialchars($login); ?>"/>
              <button type="submit" class="btn btn-orange">
                  <span class="glyphicon glyphicon-search"></span> Chercher
              </button>
              <a href="utilisateurs.php" class="btn btn-default">
                  <span class="glyphicon glyphicon-refresh"></span> Réinitialiser
              </a>
          </form>
      </div>
  </div>

  <div class="panel panel-primary">
      <div class="panel-heading">
          Liste des utilisateurs (<?php echo $nbrUser ?> utilisateurs)
      </div>
      <div class="panel-body">
          <table class="table table-striped table-bordered">
              <thead>
                  <tr>
                      <th>Login</th>
                      <th>Email</th>
                      <th>Rôle</th>
                      <th>État</th>
                      <?php if ($isAdmin): ?>
                      <th>Actions</th>
                      <?php endif; ?>
                  </tr>
              </thead>
              <tbody>
              <?php while ($user = $requeteUser->fetch()): ?>
                  <tr class="<?php echo $user['role'] == 'ADMIN' ? 'admin-row' : ($user['etat'] == 1 ? 'success' : 'danger'); ?>">
                      <td>
                          <?php echo htmlspecialchars($user['login']); ?>
                          <?php if ($user['role'] == 'ADMIN'): ?>
                              <span class="glyphicon glyphicon-star" style="color: #ffc107;" title="Administrateur"></span>
                          <?php endif; ?>
                      </td>
                      <td><?php echo htmlspecialchars($user['email']); ?></td>
                      <td><?php echo htmlspecialchars($user['role']); ?></td>
                      <td><?php echo $user['etat'] == 1 ? 'Activé' : 'Désactivé'; ?></td>
                      
                      <?php if ($isAdmin): ?>
                      <td>
                          <!-- Bouton Éditer -->
                          <a href="editerUtilisateur.php?idUser=<?php echo $user['iduser']; ?>" 
                             class="btn btn-orange text-info btn-xs" title="Éditer">
                              <span class="glyphicon glyphicon-edit"></span>
                          </a>
                          &nbsp;

                          <!-- Bouton Activer/Désactiver -->
                          <button class="btn btn-orange text-info btn-xs" 
                                  data-toggle="modal" 
                                  data-target="#modalEtat<?php echo $user['iduser']; ?>">
                              <span class="glyphicon <?php echo $user['etat'] == 1 ? 'glyphicon-remove' : 'glyphicon-ok'; ?>" 
                                    title="<?php echo $user['etat'] == 1 ? 'Désactiver' : 'Activer'; ?>">
                              </span>
                          </button>

                          <!-- Modale Activer/Désactiver -->
                          <div class="modal fade" id="modalEtat<?php echo $user['iduser']; ?>" tabindex="-1" role="dialog"
                               aria-labelledby="modalEtatLabel<?php echo $user['iduser']; ?>" aria-hidden="true">
                              <div class="modal-dialog modal-sm" role="document">
                                  <div class="modal-content">
                                      <div class="modal-header bg-warning text-white">
                                          <h5 class="modal-title" id="modalEtatLabel<?php echo $user['iduser']; ?>">Confirmation</h5>
                                          <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                      </div>
                                      <div class="modal-body text-center">
                                          <p>Voulez-vous vraiment 
                                              <?php echo $user['etat'] == 1 ? 'désactiver' : 'activer'; ?> cet utilisateur ?
                                          </p>
                                      </div>
                                      <div class="modal-footer justify-content-center">
                                          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Annuler</button>
                                          <a href="activerUtilisateur.php?idUser=<?php echo $user['iduser']; ?>&etat=<?php echo $user['etat']; ?>" 
                                             class="btn btn-orange btn-sm">
                                              <?php echo $user['etat'] == 1 ? 'Désactiver' : 'Activer'; ?>
                                          </a>
                                      </div>
                                  </div>
                              </div>
                          </div>
                      </td>
                      <?php endif; ?>
                  </tr>
              <?php endwhile; ?>
              </tbody>
          </table>

          <!-- Pagination -->
          <div class="text-center">
              <ul class="pagination">
                  <?php for ($i = 1; $i <= $nbrPage; $i++): ?>
                      <li class="<?php if ($i == $page) echo 'active'; ?>">
                          <a href="utilisateurs.php?page=<?php echo $i; ?>&login=<?php echo urlencode($login); ?>">
                              <?php echo $i; ?>
                          </a>
                      </li>
                  <?php endfor; ?>
              </ul>
          </div>
      </div>
  </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

</body>
</html>