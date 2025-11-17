<?php
require_once('identifier.php');
require_once('connexiondb.php');

$idsalle = isset($_GET['idsalle']) ? intval($_GET['idsalle']) : 0;
if ($idsalle == 0) {
    die("Salle introuvable");
}

// Récupérer la salle
$sql = "SELECT * FROM salle WHERE idsalle = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$idsalle]);
$salle = $stmt->fetch();
if (!$salle) {
    die("Salle introuvable");
}

// Récupérer les utilisateurs activés
$sqlUsers = "SELECT iduser, login FROM utilisateur WHERE etat = 1 ORDER BY login";
$users = $pdo->query($sqlUsers)->fetchAll();

// Déterminer si l'utilisateur est admin
$isAdmin = ($_SESSION['user']['role'] == 'ADMIN');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Nouvelle réunion - <?php echo htmlspecialchars($salle['nom']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        body {
            background: #f8f9fa;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            max-width: 700px;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgb(0 0 0 / 0.1);
        }
        h2 {
            color: #ff6600;
            font-weight: 700;
            margin-bottom: 25px;
            text-align: center;
        }
        .btn-orange {
            background-color: #ff6600;
            color: white;
        }
        .btn-orange:hover {
            background-color: #e65c00;
            color: white;
        }
        .select2-container--default .select2-selection--multiple {
            min-height: 40px;
        }
    </style>
</head>
<body>
<?php include("menu.php"); ?>
<div class="container">
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['message']['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['message']['text']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <h2 style="font-size:24px; font-weight:700; color:#ff6600;">Nouvelle réunion dans la salle : <?php echo htmlspecialchars($salle['nom']); ?></h2>

    <form action="insererReunion.php" method="post" novalidate id="reunionForm">
        <input type="hidden" name="salleId" value="<?php echo $idsalle; ?>" />
        <input type="hidden" name="utilisateurId" value="<?php echo $_SESSION['user']['iduser']; ?>" />

        <div class="mb-3">
            <label for="date" class="form-label">Date :</label>
            <input type="date" id="date" name="date" class="form-control" required 
                   min="<?php echo date('Y-m-d'); ?>">
        </div>

        <div class="mb-3">
            <label for="heureDebut" class="form-label">Heure de début :</label>
            <input type="time" id="heureDebut" name="heureDebut" class="form-control" step="60" required>
        </div>

        <div class="mb-3">
            <label for="heureFin" class="form-label">Heure de fin :</label>
            <input type="time" id="heureFin" name="heureFin" class="form-control" step="60" required>
        </div>

        <div class="mb-3">
            <label for="objectif" class="form-label">Objectif :</label>
            <input type="text" id="objectif" name="objectif" class="form-control" maxlength="255" required>
        </div>

        <div class="mb-3">
            <label for="participants" class="form-label">Participants :</label>
            <select id="participants" name="participants[]" class="form-control" multiple="multiple" required>
                <?php foreach ($users as $user): ?>
                    <option value="<?php echo htmlspecialchars($user['login']); ?>">
                        <?php echo htmlspecialchars($user['login']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">Tapez pour chercher et sélectionner plusieurs participants.</small>
        </div>

        <button type="submit" class="btn btn-orange">
            <span class="glyphicon glyphicon-save"></span> 
            <?php echo $isAdmin ? 'Réserver' : 'Créer la réunion'; ?>
        </button>
        <a href="javascript:history.back()" class="btn btn-info">
            <span class="glyphicon glyphicon-arrow-left"></span> Retour
        </a>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    $(document).ready(function() {
        $('#participants').select2({
            placeholder: "Sélectionnez les participants",
            width: '100%'
        });
        
        // Formatage des champs d'heure sans secondes
        $('input[type="time"]').on('change', function() {
            var time = $(this).val();
            if (time.length > 0) {
                $(this).val(time.substring(0, 5));
            }
        });

        // Validation du formulaire côté client
        $('#reunionForm').on('submit', function(e) {
            const date = $('#date').val();
            const heureDebut = $('#heureDebut').val();
            const heureFin = $('#heureFin').val();
            const today = new Date().toISOString().split('T')[0];
            
            // Vérifier que la date n'est pas dans le passé
            if (date < today) {
                alert("Vous ne pouvez pas réserver une salle pour une date passée");
                e.preventDefault();
                return false;
            }
            
            // Vérifier que l'heure de fin est après l'heure de début
            if (date === today && heureFin <= heureDebut) {
                alert("L'heure de fin doit être après l'heure de début");
                e.preventDefault();
                return false;
            }
            
            return true;
        });
    });
</script>
</body>
</html>