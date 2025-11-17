<?php
require_once('identifier.php');
require_once('connexiondb.php');

$idreunion = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get meeting details
$sql = "SELECT r.*, s.nom AS nomSalle 
        FROM reunion r 
        JOIN salle s ON r.salleId = s.idsalle 
        WHERE r.idreunion = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$idreunion]);
$reunion = $stmt->fetch();

// Verify permissions
if (!$reunion) {
    header("location:reunions.php?erreur=1");
    exit();
}

if ($_SESSION['user']['role'] != 'ADMIN' && $reunion['utilisateurId'] != $_SESSION['user']['iduser']) {
    header("location:reunions.php?erreur=2");
    exit();
}

// Get rooms and active users
$salles = $pdo->query("SELECT * FROM salle")->fetchAll();
$users = $pdo->query("SELECT iduser, login FROM utilisateur WHERE etat = 1 ORDER BY login")->fetchAll();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $date = htmlspecialchars($_POST['date']);
    $heureDebut = htmlspecialchars($_POST['heureDebut']);
    $heureFin = htmlspecialchars($_POST['heureFin']);
    $objectif = htmlspecialchars($_POST['objectif']);
    $participants = is_array($_POST['participants']) ? implode(',', $_POST['participants']) : '';
    $salleId = intval($_POST['salleId']);

    // Server-side validation: Check if start time is before end time
    if ($heureDebut >= $heureFin) {
        $_SESSION['message'] = ['type' => 'danger', 'text' => 'L\'heure de début doit être antérieure à l\'heure de fin.'];
    } else {
        // Check room availability (excluding current meeting)
        $requete = "SELECT * FROM reunion 
                    WHERE salleId = ? 
                    AND date = ? 
                    AND idreunion != ?
                    AND (
                        (? BETWEEN heureDebut AND heureFin) 
                        OR (? BETWEEN heureDebut AND heureFin) 
                        OR (heureDebut BETWEEN ? AND ?) 
                        OR (heureFin BETWEEN ? AND ?)
                    )";
        $params = [$salleId, $date, $idreunion, $heureDebut, $heureFin, $heureDebut, $heureFin, $heureDebut, $heureFin];
        $resultat = $pdo->prepare($requete);
        $resultat->execute($params);

        if ($resultat->fetch()) {
            $_SESSION['message'] = ['type' => 'danger', 'text' => 'La salle est déjà réservée pour cette plage horaire.'];
        } else {
            // Update meeting
            $requete = "UPDATE reunion SET 
                        salleId = ?, 
                        date = ?, 
                        heureDebut = ?, 
                        heureFin = ?, 
                        objectif = ?, 
                        participants = ? 
                        WHERE idreunion = ?";
            $params = [$salleId, $date, $heureDebut, $heureFin, $objectif, $participants, $idreunion];
            
            try {
                $pdo->prepare($requete)->execute($params);
                $_SESSION['message'] = ['type' => 'success', 'text' => 'La réunion a été modifiée avec succès.'];
                header('location:reunions.php');
                exit();
            } catch (PDOException $e) {
                $_SESSION['message'] = ['type' => 'danger', 'text' => 'Erreur lors de la modification : ' . $e->getMessage()];
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier Réunion</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            padding: 20px;
        }
        .container {
            max-width: 700px;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        h2 {
            color: #ff6600;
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
        .error-message {
            border: 1px solid #dc3545;
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Modifier la Réunion</h2>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['message']['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['message']['text']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>
    
    <form method="post" action="editerReunion.php?id=<?php echo $idreunion; ?>" id="reunionForm">
        <div class="mb-3">
            <label class="form-label">Salle :</label>
            <select name="salleId" class="form-control" required>
                <?php foreach ($salles as $salle): ?>
                    <option value="<?php echo $salle['idsalle']; ?>" <?php if ($salle['idsalle'] == $reunion['salleId']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($salle['nom']); ?> (Capacité: <?php echo $salle['capacite']; ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Date :</label>
            <input type="date" name="date" class="form-control" value="<?php echo $reunion['date']; ?>" required>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Heure de début :</label>
                <input type="time" name="heureDebut" id="heureDebut" class="form-control" value="<?php echo substr($reunion['heureDebut'], 0, 5); ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Heure de fin :</label>
                <input type="time" name="heureFin" id="heureFin" class="form-control" value="<?php echo substr($reunion['heureFin'], 0, 5); ?>" required>
            </div>
        </div>
        
        <div id="timeError" class="alert alert-danger d-none" role="alert">
            L'heure de début doit être antérieure à l'heure de fin.
        </div>

        <div class="mb-3">
            <label class="form-label">Objectif :</label>
            <input type="text" name="objectif" class="form-control" value="<?php echo htmlspecialchars($reunion['objectif']); ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Participants :</label>
            <select name="participants[]" class="form-control" multiple="multiple" required>
                <?php 
                $currentParticipants = explode(',', $reunion['participants']);
                foreach ($users as $user): 
                    $selected = in_array($user['login'], $currentParticipants) ? 'selected' : '';
                ?>
                    <option value="<?php echo htmlspecialchars($user['login']); ?>" <?php echo $selected; ?>>
                        <?php echo htmlspecialchars($user['login']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-orange" id="submitBtn">Enregistrer les modifications</button>
        <a href="reunions.php" class="btn btn-secondary">Annuler</a>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        // Initialize Select2 for participants
        $('select[name="participants[]"]').select2({
            placeholder: "Sélectionnez les participants",
            width: '100%'
        });

        // Variable to track if user has interacted with time fields
        let timeFieldsChanged = false;

        // Time validation function
        function validateTimes(showMessage = true) {
            const startTime = $('#heureDebut').val();
            const endTime = $('#heureFin').val();
            const errorDiv = $('#timeError');
            const submitBtn = $('#submitBtn');
            
            if (startTime && endTime) {
                if (startTime >= endTime) {
                    // Only show error message if user has changed the fields or on form submit
                    if (showMessage && timeFieldsChanged) {
                        errorDiv.removeClass('d-none');
                        $('#heureDebut, #heureFin').addClass('error-message');
                    }
                    submitBtn.prop('disabled', false); // Keep button enabled for initial load
                    return false;
                } else {
                    errorDiv.addClass('d-none');
                    $('#heureDebut, #heureFin').removeClass('error-message');
                    submitBtn.prop('disabled', false);
                    return true;
                }
            }
            return true;
        }

        // Validate times on input change
        $('#heureDebut, #heureFin').on('change blur input', function() {
            timeFieldsChanged = true; // Mark that user has interacted with time fields
            validateTimes(true); // Show messages after user interaction
        });

        // Form submission validation
        $('#reunionForm').on('submit', function(e) {
            timeFieldsChanged = true; // Ensure messages show on submit
            if (!validateTimes(true)) {
                e.preventDefault();
                $('html, body').animate({
                    scrollTop: $('#timeError').offset().top - 100
                }, 500);
            }
        });

        // Initial validation on page load (without showing messages)
        validateTimes(false);
    });
</script>
</body>
</html>