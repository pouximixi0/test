<?php
session_start();
require_once('config/db.php');

if (!empty($_SESSION['user_name'])) {
    header("Location: index.php");
    exit();
}

$token = "";
if (isset($_POST["token"])) {
    $token = $_POST["token"];
} elseif (isset($_GET["token"])) {
    $token = $_GET["token"];
}

if ($token == "") {
    header("Location: mot_de_passe_oublie.php?status=expire");
    exit();
}

$stmt = $pdo->prepare("SELECT id_client FROM client WHERE token_reinit = ? AND token_expiration > NOW()");
$stmt->execute([hash('sha256', $token)]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$client) {
    header("Location: mot_de_passe_oublie.php?status=expire");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $mdp = "";
    $mdp2 = "";
    if (isset($_POST["mdp"])) {
        $mdp = $_POST["mdp"];
    }
    if (isset($_POST["mdp2"])) {
        $mdp2 = $_POST["mdp2"];
    }

    if ($mdp == "" || $mdp2 == "") {
        header("Location: reinitialiser_mdp.php?token=" . urlencode($token) . "&status=vide");
        exit();
    }

    if (strlen($mdp) < 6) {
        header("Location: reinitialiser_mdp.php?token=" . urlencode($token) . "&status=mdp");
        exit();
    }

    if ($mdp != $mdp2) {
        header("Location: reinitialiser_mdp.php?token=" . urlencode($token) . "&status=confirm");
        exit();
    }

    $stmt = $pdo->prepare("UPDATE client SET mot_de_passe = ?, token_reinit = NULL, token_expiration = NULL WHERE id_client = ?");
    $stmt->execute([hash('sha256', $mdp), $client["id_client"]]);

    header("Location: connexion.php?status=reinitialise");
    exit();
}

$status = "";
if (isset($_GET['status'])) {
    $status = $_GET['status'];
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bleach-commerce nouveau mot de passe</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/compte.css">
</head>

<body>
    <?php include "config/header.php"; ?>

    <section class="compte">
        <div class="compteFormulaire">
            <h1>Nouveau mot de passe</h1>
            <div class="trait"></div>

            <?php if ($status == "vide") { ?>
                <p class="message messageErreur">Merci de remplir tous les champs.</p>
            <?php } elseif ($status == "mdp") { ?>
                <p class="message messageErreur">Le mot de passe doit faire au moins 6 caractères.</p>
            <?php } elseif ($status == "confirm") { ?>
                <p class="message messageErreur">Les deux mots de passe ne sont pas identiques.</p>
            <?php } else { ?>
                <p class="compteLien">Choisissez un nouveau mot de passe pour votre compte.</p>
            <?php } ?>

            <form action="reinitialiser_mdp.php" method="post" class="formulaire">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="champsLigne">
                    <div class="champ">
                        <label for="mdp">Mot de passe</label>
                        <input type="password" id="mdp" name="mdp" minlength="6" required>
                    </div>

                    <div class="champ">
                        <label for="mdp2">Confirmation</label>
                        <input type="password" id="mdp2" name="mdp2" minlength="6" required>
                    </div>
                </div>

                <button type="submit" class="btn btnNoir">Enregistrer</button>
            </form>

            <p class="compteLien"><a href="connexion.php">Retour à la connexion</a></p>
        </div>
    </section>

    <?php include 'config/footer.php'; ?>
</body>

</html>
