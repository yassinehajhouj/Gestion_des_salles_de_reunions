<?php
require_once('connexiondb.php');
require_once('identifier.php');

// Vérification des droits admin
if ($_SESSION['user']['role'] != 'ADMIN') {
    header('Location: salles.php');
    exit();
}

// Récupération de l'ID de la salle
$idsalle = isset($_GET['idsalle']) ? $_GET['idsalle'] : 0;

// Récupération des données actuelles
$requete = "SELECT * FROM salle WHERE idsalle = ?";
$resultat = $pdo->prepare($requete);
$resultat->execute([$idsalle]);

if (!$salle = $resultat->fetch()) {
    header('Location: salles.php');
    exit();
}

// Initialisation des variables
$message = '';
$nom = $salle['nom'];
$capacite = $salle['capacite'];
$position = $salle['position'];
$old_photo = $salle['photo'];
$photo = $old_photo;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Nettoyage des données
    $nom = trim($_POST['nom']);
    $capacite = trim($_POST['capacite']);
    $position = trim($_POST['position']);
    
    // Validation
    if (empty($nom) || empty($capacite) || empty($position)) {
        $message = '<div class="alert alert-danger">Tous les champs obligatoires doivent être remplis</div>';
    } else {
        // Gestion de l'upload de photo
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $file_name = $_FILES['photo']['name'];
            $file_tmp = $_FILES['photo']['tmp_name'];
            $file_size = $_FILES['photo']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_ext, $allowed_ext)) {
                if ($file_size <= 2097152) { // 2MB max
                    $photo = uniqid('salle_', true).'.'.$file_ext;
                    $upload_path = '../images/'.$photo;
                    
                    if (move_uploaded_file($file_tmp, $upload_path)) {
                        // Suppression de l'ancienne photo si différente de la valeur par défaut
                        if ($old_photo != 'default_room.jpg' && file_exists('../images/'.$old_photo)) {
                            unlink('../images/'.$old_photo);
                        }
                    } else {
                        $message = '<div class="alert alert-danger">Erreur lors de l\'enregistrement de la photo</div>';
                        $photo = $old_photo;
                    }
                } else {
                    $message = '<div class="alert alert-danger">La taille de la photo ne doit pas dépasser 2MB</div>';
                }
            } else {
                $message = '<div class="alert alert-danger">Format de photo non valide (seuls JPG, PNG, GIF sont acceptés)</div>';
            }
        }
        
        // Mise à jour en base si aucune erreur
        if (empty($message)) {
            try {
                $requete = "UPDATE salle SET nom=?, capacite=?, position=?, photo=? WHERE idsalle=?";
                $resultat = $pdo->prepare($requete);
                $resultat->execute([$nom, $capacite, $position, $photo, $idsalle]);
                
                header('Location: salles.php?message=modification_ok');
                exit();
            } catch (PDOException $e) {
                $message = '<div class="alert alert-danger">Erreur lors de la mise à jour : '.$e->getMessage().'</div>';
                // Nettoyage de la nouvelle photo en cas d'échec
                if ($photo != $old_photo && file_exists('../images/'.$photo)) {
                    unlink('../images/'.$photo);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Modifier une salle</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="../css/monstyle.css">
    <style>
        body {
            background-color: #f5f5f5;
            padding-top: 60px;
        }
        .panel-custom {
            border-color: #ff6600;
        }
        .panel-custom .panel-heading {
            background-color: #ff6600;
            color: white;
            border-color: #ff6600;
        }
        .btn-custom {
            background-color: #ff6600;
            color: white;
            border-color: #e65c00;
        }
        .btn-custom:hover {
            background-color: #e65c00;
            color: white;
        }
        .photo-preview-container {
            text-align: center;
            margin-bottom: 15px;
        }
        .photo-preview {
            max-width: 100%;
            height: 180px;
            border: 1px solid #ddd;
            border-radius: 4px;
            object-fit: cover;
        }
        .file-upload {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .file-upload-btn {
            position: relative;
            overflow: hidden;
            margin: 10px 0;
        }
        .file-upload-input {
            position: absolute;
            top: 0;
            right: 0;
            margin: 0;
            padding: 0;
            font-size: 20px;
            cursor: pointer;
            opacity: 0;
            width: 100%;
            height: 100%;
        }
        .text-muted {
            color: #6c757d;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
<?php include("menu.php"); ?>

<div class="container">
    <div class="panel panel-custom margetop">
        <div class="panel-heading text-center">
            <h4><span class="glyphicon glyphicon-edit"></span> Modifier la salle</h4>
        </div>
        <div class="panel-body">
            <?php 
            // Affichage des messages
            if (isset($_GET['message']) && $_GET['message'] == 'modification_ok') {
                echo '<div class="alert alert-success">La salle a été modifiée avec succès</div>';
            }
            echo $message; 
            ?>
            
            <form method="post" action="editersalle.php?idsalle=<?php echo $idsalle; ?>" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="nom">Nom de la salle *</label>
                    <input type="text" name="nom" class="form-control" 
                           value="<?php echo htmlspecialchars($nom); ?>" 
                           placeholder="Nom de la salle" required>
                </div>
                
                <div class="form-group">
                    <label for="capacite">Capacité (personnes) *</label>
                    <input type="number" name="capacite" class="form-control" 
                           value="<?php echo htmlspecialchars($capacite); ?>" 
                           min="1" placeholder="10" required>
                </div>
                
                <div class="form-group">
                    <label for="position">Localisation *</label>
                    <input type="text" name="position" class="form-control" 
                           value="<?php echo htmlspecialchars($position); ?>" 
                           placeholder="Bâtiment, étage..." required>
                </div>
                
                <div class="form-group">
                    <label>Photo actuelle</label>
                    <div class="photo-preview-container">
                        <img id="photoPreview" src="../images/<?php echo htmlspecialchars($photo); ?>" 
                             class="photo-preview" 
                             alt="Photo de la salle"
                             onerror="this.src='../images/default_room.jpg'">
                    </div>
                    <div class="file-upload">
                        <div class="file-upload-btn btn btn-default">
                            <span>Changer la photo...</span>
                            <input type="file" name="photo" id="photoUpload" 
                                   class="file-upload-input" 
                                   accept="image/jpeg, image/png, image/gif">
                        </div>
                        <small class="text-muted">Formats: JPG, PNG, GIF (max 2MB)</small>
                    </div>
                </div>
                
                <div class="form-group text-center">
                    <button type="submit" class="btn btn-custom">
                        <span class="glyphicon glyphicon-save"></span> Enregistrer
                    </button>
                    <a href="salles.php" class="btn btn-default">
                        <span class="glyphicon glyphicon-remove"></span> Annuler
                    </a>
                </div>
                
                <div class="text-muted text-center">
                    <small>* Champs obligatoires</small>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
<script>
    // Aperçu de la photo sélectionnée
    document.getElementById('photoUpload').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('photoPreview').src = e.target.result;
            }
            reader.readAsDataURL(file);
        }
    });
</script>
</body>
</html>