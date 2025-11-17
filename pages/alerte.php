<?php
$message = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : "Message non spécifié.";
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Message</title>
    <link rel="stylesheet" type="text/css" href="../css/bootstrap.css">
</head>
<body>

<div class="container" style="margin-top: 100px;">
    <div class="alert alert-warning text-center">
        <h4><?php echo $message; ?></h4>
        <br>
        <a href="javascript:history.back()" class="btn btn-primary">Retour</a>
    </div>
</div>

</body>
</html>
