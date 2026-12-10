<?php
session_start();
require_once('config/db.php');

if (empty($_SESSION['user_id'])) {
    header("Location: connexion.php");
    exit();
}

$id = 0;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}

$stmt = $pdo->prepare("SELECT * FROM commandes WHERE id_commande = ? AND id_client = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$commande = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$commande) {
    header("Location: index.php");
    exit();
}

$mail = "";
if (isset($_GET['mail'])) {
    $mail = $_GET['mail'];
}

$stmt = $pdo->prepare("SELECT * FROM adresse WHERE id_adresse = ?");
$stmt->execute([$commande['id_adresse_facturation']]);
$facturation = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM adresse WHERE id_adresse = ?");
$stmt->execute([$commande['id_adresse_livraison']]);
$livraison = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM ligne_commande WHERE id_commande = ?");
$stmt->execute([$id]);
$lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($lignes as $cle => $ligne) {
    $stmt = $pdo->prepare("SELECT nom FROM produit WHERE id_produit = ?");
    $stmt->execute([$ligne['id_produit']]);
    $produit = $stmt->fetch(PDO::FETCH_ASSOC);

    $lignes[$cle]['nom'] = $ligne['id_produit'];
    if ($produit) {
        $lignes[$cle]['nom'] = $produit['nom'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bleach-commerce confirmation</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/commande.css">
</head>

<body>
    <?php include 'config/header.php'; ?>

    <section class="pageTitre">
        <h1>Merci pour votre commande</h1>
        <div class="trait"></div>
        <p>Commande n° <?= $commande['id_commande'] ?> du <?= date('d/m/Y à H:i', strtotime($commande['date_creation'])) ?></p>
    </section>

    <section class="commande commandeDeux">
        <div class="commandeRecap">
            <?php if ($mail == "ok") { ?>
                <p class="message messageOk">Un e-mail de confirmation vous a été envoyé.</p>
            <?php } elseif ($mail == "ko") { ?>
                <p class="message messageErreur">Votre commande est bien enregistrée, mais l'e-mail de confirmation n'a pas pu être envoyé.</p>
            <?php } ?>

            <h2>Votre commande</h2>

            <?php foreach ($lignes as $ligne) { ?>
                <div class="commandeLigne">
                    <span><?= htmlspecialchars($ligne['nom']) ?> x <?= $ligne['Quantite'] ?></span>
                    <span><?= number_format($ligne['prix_unitaire_fixe'] * $ligne['Quantite'], 2, ',', ' ') ?> €</span>
                </div>
            <?php } ?>

            <div class="commandeLigne">
                <span>Livraison</span>
                <span>Offerte</span>
            </div>
            <div class="commandeLigne commandeTotal">
                <span>Total</span>
                <span><?= number_format($commande['total_ttc'], 2, ',', ' ') ?> €</span>
            </div>

            <p class="commandeAdresseTexte">Payée par <?= htmlspecialchars($commande['type_carte']) ?> se terminant par <?= htmlspecialchars($commande['carte_fin']) ?></p>
        </div>

        <div class="commandeRecap">
            <?php if ($facturation) { ?>
                <h3>Adresse de facturation</h3>
                <p class="commandeAdresseTexte">
                    <?= htmlspecialchars($facturation['rue']) ?><br>
                    <?= htmlspecialchars($facturation['code_postal']) ?> <?= htmlspecialchars($facturation['ville']) ?><br>
                    <?= htmlspecialchars($facturation['pays']) ?>
                </p>
            <?php } ?>

            <?php if ($livraison) { ?>
                <h3>Adresse de livraison</h3>
                <p class="commandeAdresseTexte">
                    <?= htmlspecialchars($livraison['rue']) ?><br>
                    <?= htmlspecialchars($livraison['code_postal']) ?> <?= htmlspecialchars($livraison['ville']) ?><br>
                    <?= htmlspecialchars($livraison['pays']) ?>
                </p>
            <?php } ?>

            <a href="articles.php" class="btn btnOrange">Continuer vos achats</a>
        </div>
    </section>

    <?php include 'config/footer.php'; ?>
</body>

</html>
