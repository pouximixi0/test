<?php
session_start();
require_once('config/db.php');

if (!empty($_SESSION['user_name'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty($_POST["email"])) {
        header("Location: mot_de_passe_oublie.php?status=vide");
        exit();
    }

    $email = trim($_POST["email"]);

    $stmt = $pdo->prepare("SELECT id_client, nom FROM client WHERE email = ?");
    $stmt->execute([$email]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$client) {
        header("Location: mot_de_passe_oublie.php?status=inconnu");
        exit();
    }

    $nouveauMdp = substr(str_shuffle("abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789"), 0, 10);

    $sujet = "Bleach Commerce - Votre nouveau mot de passe";

    $contenu = "Bonjour " . $client["nom"] . ",\r\n\r\n";
    $contenu .= "Vous avez demandé la réinitialisation de votre mot de passe sur Bleach Commerce.\r\n\r\n";
    $contenu .= "Voici vos nouveaux identifiants de connexion :\r\n";
    $contenu .= "Identifiant : " . $email . "\r\n";
    $contenu .= "Nouveau mot de passe : " . $nouveauMdp . "\r\n\r\n";
    $contenu .= "Si vous n'êtes pas à l'origine de cette demande, contactez-nous via la page Contact du site.\r\n\r\n";
    $contenu .= "À bientôt sur Bleach Commerce,\r\n";
    $contenu .= "Alexis & Juventin";

    $entetes = "From: contact@bleach-commerce.fr\r\n";
    $entetes .= "Content-Type: text/plain; charset=UTF-8";

    if (!mail($email, $sujet, $contenu, $entetes)) {
        header("Location: mot_de_passe_oublie.php?status=error");
        exit();
    }

    $stmt = $pdo->prepare("UPDATE client SET mot_de_passe = ? WHERE id_client = ?");
    $stmt->execute([hash('sha256', $nouveauMdp), $client["id_client"]]);

    header("Location: mot_de_passe_oublie.php?status=envoye");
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
    <title>Bleach-commerce mot de passe oublié</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/compte.css">
</head>

<body>
    <?php include "config/header.php"; ?>

    <section class="compte">
        <div class="compteFormulaire">
            <h1>Mot de passe oublié</h1>
            <div class="trait"></div>

            <?php if ($status == "envoye") { ?>
                <p class="message messageOk">Votre mot de passe a été réinitialisé. Le nouveau mot de passe vous a été envoyé par e-mail.</p>
            <?php } elseif ($status == "inconnu") { ?>
                <p class="message messageErreur">Aucun compte n'a été trouvé pour cette adresse e-mail.</p>
            <?php } elseif ($status == "vide") { ?>
                <p class="message messageErreur">Merci de saisir votre adresse e-mail.</p>
            <?php } elseif ($status == "error") { ?>
                <p class="message messageErreur">L'e-mail n'a pas pu être envoyé, votre mot de passe n'a pas été modifié. Réessayez plus tard.</p>
            <?php } else { ?>
                <p class="compteLien">Saisissez l'adresse e-mail de votre compte : un nouveau mot de passe vous sera envoyé.</p>
            <?php } ?>

            <form action="mot_de_passe_oublie.php" method="post" class="formulaire">
                <div class="champ">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="vous@exemple.fr" required>
                </div>

                <button type="submit" class="btn btnNoir">Réinitialiser</button>
            </form>

            <p class="compteLien"><a href="connexion.php">Retour à la connexion</a></p>
        </div>
    </section>

    <?php include 'config/footer.php'; ?>
</body>

</html>
