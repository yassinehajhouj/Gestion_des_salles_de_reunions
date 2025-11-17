<?php
require_once('connexiondb.php');
require_once('identifier.php');

// Vérifier que l'utilisateur est admin
if ($_SESSION['user']['role'] != 'ADMIN') {
    header('Location: salles.php');
    exit();
}

$message = '';
$nom = $capacite = $position = '';
$photo = 'default_room.jpg'; // Valeur par défaut

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Récupération des données
    $nom = trim($_POST['nom']);
    $capacite = trim($_POST['capacite']);
    $position = trim($_POST['position']);
    
    // Validation
    if (empty($nom) || empty($capacite) || empty($position)) {
        $message = '<div class="alert alert-danger">Tous les champs obligatoires doivent être remplis</div>';
    } else {
        // Traitement de l'upload de photo
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $file_name = $_FILES['photo']['name'];
            $file_tmp = $_FILES['photo']['tmp_name'];
            $file_size = $_FILES['photo']['size'];
            
            // Vérification de l'extension
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_ext, $allowed_ext)) {
                // Vérification de la taille (max 2MB)
                if ($file_size <= 2097152) {
                    // Génération d'un nom unique
                    $photo = uniqid('salle_', true).'.'.$file_ext;
                    $upload_path = '../images/'.$photo;
                    
                    // Déplacement du fichier
                    if (!move_uploaded_file($file_tmp, $upload_path)) {
                        $message = '<div class="alert alert-danger">Erreur lors de l\'upload de la photo</div>';
                        $photo = 'default_room.jpg';
                    }
                } else {
                    $message = '<div class="alert alert-danger">La photo ne doit pas dépasser 2MB</div>';
                }
            } else {
                $message = '<div class="alert alert-danger">Seuls les formats JPG, PNG et GIF sont autorisés</div>';
            }
        }
        
        // Insertion si pas d'erreur
        if (empty($message)) {
            try {
                $requete = "INSERT INTO salle(nom, capacite, position, photo) VALUES (?, ?, ?, ?)";
                $resultat = $pdo->prepare($requete);
                $resultat->execute([$nom, $capacite, $position, $photo]);
                
                header('Location: salles.php?message=ajout_ok');
                exit();
            } catch (PDOException $e) {
                $message = '<div class="alert alert-danger">Erreur: '.$e->getMessage().'</div>';
                // Supprimer la photo uploadée en cas d'erreur
                if ($photo != 'default_room.jpg' && file_exists('../images/'.$photo)) {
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
    <title>Ajouter une salle</title>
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
    </style>
</head>
<body>
<?php include("menu.php"); ?>

<div class="container">
    <div class="panel panel-custom margetop">
        <div class="panel-heading text-center">
            <h4><span class="glyphicon glyphicon-plus"></span> Ajouter une nouvelle salle</h4>
        </div>
        <div class="panel-body">
            <?php echo $message; ?>
            <form method="post" action="nouvellesalle.php" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="nom">Nom de la salle *</label>
                    <input type="text" name="nom" class="form-control" 
                           value="<?php echo htmlspecialchars($nom); ?>" 
                           placeholder="Nom de la salle" required>
                </div>
                
                <div class="form-group">
                    <label for="capacite">Capacité (nombre de personnes) *</label>
                    <input type="number" name="capacite" class="form-control" 
                           value="<?php echo htmlspecialchars($capacite); ?>" 
                           min="1" placeholder="10" required>
                </div>
                
                <div class="form-group">
                    <label for="position">Localisation *</label>
                    <input type="text" name="position" class="form-control" 
                           value="<?php echo htmlspecialchars($position); ?>" 
                           placeholder="Bâtiment, étage, etc." required>
                </div>
                
                <!-- Champ pour uploader une photo -->
                <div class="form-group">
                    <label>Photo de la salle</label>
                    <div class="file-upload">
                        <div class="photo-preview-container">
                            <img id="photoPreview" src="../images/default_room.jpg" 
                                 class="photo-preview" 
                                 alt="Aperçu de la photo">
                        </div>
                        <div class="file-upload-btn btn btn-default">
                            <span>Choisir une photo...</span>
                            <input type="file" name="photo" id="photoUpload" 
                                   class="file-upload-input" 
                                   accept="image/jpeg, image/png, image/gif">
                        </div>
                        <small class="text-muted">Formats acceptés: JPG, PNG, GIF (max 2MB)</small>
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
    // Aperçu de la photo avant upload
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