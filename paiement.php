<?php
session_start();
require_once('config/db.php');
require_once('config/carte.php');

if (empty($_SESSION['user_id'])) {
    header("Location: connexion.php?retour=panier");
    exit();
}

if (empty($_SESSION['panier'])) {
    header("Location: panier.php");
    exit();
}

if (empty($_SESSION['commande'])) {
    header("Location: commande.php");
    exit();
}

$idClient = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT nom, email FROM client WHERE id_client = ?");
$stmt->execute([$idClient]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM adresse WHERE id_adresse = ? AND id_client = ?");
$stmt->execute([$_SESSION['commande']['facturation'], $idClient]);
$facturation = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM adresse WHERE id_adresse = ? AND id_client = ?");
$stmt->execute([$_SESSION['commande']['livraison'], $idClient]);
$livraison = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$facturation || !$livraison) {
    unset($_SESSION['commande']);
    header("Location: commande.php");
    exit();
}

$lignes = [];
$total = 0;

foreach ($_SESSION['panier'] as $id => $quantite) {
    $stmt = $pdo->prepare("SELECT id_produit, nom, prix_actuel FROM produit WHERE id_produit = ?");
    $stmt->execute([$id]);
    $produit = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$produit) {
        unset($_SESSION['panier'][$id]);
        header("Location: panier.php?status=introuvable");
        exit();
    }

    $produit['quantite'] = $quantite;
    $produit['sous_total'] = $produit['prix_actuel'] * $quantite;
    $total = $total + $produit['sous_total'];
    $lignes[] = $produit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $titulaire = "";
    $numero = "";
    $expiration = "";
    $cvv = "";

    if (isset($_POST["titulaire"])) {
        $titulaire = trim($_POST["titulaire"]);
    }
    if (isset($_POST["numero"])) {
        $numero = str_replace(" ", "", trim($_POST["numero"]));
    }
    if (isset($_POST["expiration"])) {
        $expiration = trim($_POST["expiration"]);
    }
    if (isset($_POST["cvv"])) {
        $cvv = trim($_POST["cvv"]);
    }

    if (!preg_match("/^[0-9]+$/", $numero) || typeCarte($numero) == "") {
        header("Location: paiement.php?status=type");
        exit();
    }

    if (!verifierLuhn($numero)) {
        header("Location: paiement.php?status=luhn");
        exit();
    }

    if (!verifierExpiration($expiration)) {
        header("Location: paiement.php?status=expiration");
        exit();
    }

    $typeCarte = typeCarte($numero);

    if ($typeCarte == "American Express") {
        $cvvValide = preg_match("/^[0-9]{4}$/", $cvv);
    } else {
        $cvvValide = preg_match("/^[0-9]{3}$/", $cvv);
    }
    if (!$cvvValide) {
        header("Location: paiement.php?status=cvv");
        exit();
    }

    if ($titulaire == "") {
        header("Location: paiement.php?status=titulaire");
        exit();
    }

    $carteFin = substr($numero, -4);

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO commandes (date_creation, statut, total_ttc, id_client, id_adresse_livraison, id_adresse_facturation, type_carte, carte_fin) VALUES (NOW(), 'payee', ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$total, $idClient, $livraison["id_adresse"], $facturation["id_adresse"], $typeCarte, $carteFin]);
        $idCommande = $pdo->lastInsertId();

        $stockOk = true;

        foreach ($lignes as $ligne) {
            $stmt = $pdo->prepare("INSERT INTO ligne_commande (id_commande, id_produit, Quantite, prix_unitaire_fixe) VALUES (?, ?, ?, ?)");
            $stmt->execute([$idCommande, $ligne["id_produit"], $ligne["quantite"], $ligne["prix_actuel"]]);

            $stmt = $pdo->prepare("UPDATE produit SET stock_dispo = stock_dispo - ? WHERE id_produit = ? AND stock_dispo >= ?");
            $stmt->execute([$ligne["quantite"], $ligne["id_produit"], $ligne["quantite"]]);

            if ($stmt->rowCount() == 0) {
                $stockOk = false;
                break;
            }
        }

        if (!$stockOk) {
            $pdo->rollBack();

            foreach ($_SESSION['panier'] as $id => $quantite) {
                $stmt = $pdo->prepare("SELECT stock_dispo FROM produit WHERE id_produit = ?");
                $stmt->execute([$id]);
                $produit = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$produit || $produit['stock_dispo'] <= 0) {
                    unset($_SESSION['panier'][$id]);
                } elseif ($quantite > $produit['stock_dispo']) {
                    $_SESSION['panier'][$id] = $produit['stock_dispo'];
                }
            }

            header("Location: panier.php?status=stock");
            exit();
        }

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header("Location: paiement.php?status=error");
        exit();
    }

    $_SESSION['panier'] = [];
    unset($_SESSION['commande']);

    $sujet = "Bleach Commerce - Confirmation de votre commande n° " . $idCommande;

    $contenu = "Bonjour " . $client["nom"] . ",\r\n\r\n";
    $contenu .= "Merci pour votre commande sur Bleach Commerce, votre paiement a bien été accepté.\r\n\r\n";
    $contenu .= "Commande n° " . $idCommande . "\r\n\r\n";
    foreach ($lignes as $ligne) {
        $contenu .= "- " . $ligne["nom"] . " x " . $ligne["quantite"] . " : " . number_format($ligne["sous_total"], 2, ',', ' ') . " €\r\n";
    }
    $contenu .= "\r\nTotal : " . number_format($total, 2, ',', ' ') . " € (livraison offerte)\r\n\r\n";
    $contenu .= "Adresse de livraison :\r\n";
    $contenu .= $livraison["rue"] . "\r\n";
    $contenu .= $livraison["code_postal"] . " " . $livraison["ville"] . "\r\n";
    $contenu .= $livraison["pays"] . "\r\n\r\n";
    $contenu .= "Commande payée par " . $typeCarte . " se terminant par " . $carteFin . ".\r\n\r\n";
    $contenu .= "Une question sur votre commande ? Répondez à ce mail ou passez par la page Contact du site.\r\n\r\n";
    $contenu .= "À bientôt sur Bleach Commerce,\r\n";
    $contenu .= "Alexis & Juventin";

    $entetes = "From: contact@bleach-commerce.fr\r\n";
    $entetes .= "Content-Type: text/plain; charset=UTF-8";

    $mail = "ko";
    if (@mail($client["email"], $sujet, $contenu, $entetes)) {
        $mail = "ok";
    }

    header("Location: confirmation.php?id=" . $idCommande . "&mail=" . $mail);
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
    <title>Bleach-commerce paiement</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/commande.css">
</head>

<body>
    <?php include 'config/header.php'; ?>

    <section class="pageTitre">
        <h1>Paiement</h1>
        <div class="trait"></div>
        <p>Étape 2 sur 2 : récapitulatif et paiement par carte bancaire.</p>
    </section>

    <section class="commande commandeDeux">
        <div class="commandeRecap">
            <h2>Récapitulatif</h2>

            <?php foreach ($lignes as $ligne) { ?>
                <div class="commandeLigne">
                    <span><?= htmlspecialchars($ligne['nom']) ?> x <?= $ligne['quantite'] ?></span>
                    <span><?= number_format($ligne['sous_total'], 2, ',', ' ') ?> €</span>
                </div>
            <?php } ?>

            <div class="commandeLigne">
                <span>Livraison</span>
                <span>Offerte</span>
            </div>
            <div class="commandeLigne commandeTotal">
                <span>Total</span>
                <span><?= number_format($total, 2, ',', ' ') ?> €</span>
            </div>

            <h3>Adresse de facturation</h3>
            <p class="commandeAdresseTexte">
                <?= htmlspecialchars($facturation['rue']) ?><br>
                <?= htmlspecialchars($facturation['code_postal']) ?> <?= htmlspecialchars($facturation['ville']) ?><br>
                <?= htmlspecialchars($facturation['pays']) ?>
            </p>

            <h3>Adresse de livraison</h3>
            <p class="commandeAdresseTexte">
                <?= htmlspecialchars($livraison['rue']) ?><br>
                <?= htmlspecialchars($livraison['code_postal']) ?> <?= htmlspecialchars($livraison['ville']) ?><br>
                <?= htmlspecialchars($livraison['pays']) ?>
            </p>

            <a href="commande.php" class="commandeLien">Modifier mes adresses</a>
        </div>

        <form action="paiement.php" method="post" class="formulaire commandeFormulaire" autocomplete="off">
            <h2>Carte bancaire</h2>

            <?php if ($status == "type") { ?>
                <p class="message messageErreur">Numéro de carte non accepté : seules les cartes Visa, Mastercard et American Express sont acceptées.</p>
            <?php } elseif ($status == "luhn") { ?>
                <p class="message messageErreur">Le numéro de carte n'est pas valide.</p>
            <?php } elseif ($status == "expiration") { ?>
                <p class="message messageErreur">La date d'expiration n'est pas valide (format MM/AA).</p>
            <?php } elseif ($status == "cvv") { ?>
                <p class="message messageErreur">Le cryptogramme n'est pas valide (3 chiffres, 4 pour American Express).</p>
            <?php } elseif ($status == "titulaire") { ?>
                <p class="message messageErreur">Merci de saisir le nom du titulaire de la carte.</p>
            <?php } elseif ($status == "error") { ?>
                <p class="message messageErreur">Une erreur est survenue, le paiement n'a pas été effectué. Réessayez plus tard.</p>
            <?php } ?>

            <div class="champ">
                <label for="titulaire">Titulaire de la carte</label>
                <input type="text" id="titulaire" name="titulaire" required>
            </div>

            <div class="champ">
                <label for="numero">Numéro de carte</label>
                <input type="text" id="numero" name="numero" inputmode="numeric" maxlength="23" placeholder="4111 1111 1111 1111" required>
            </div>

            <div class="champsLigne">
                <div class="champ">
                    <label for="expiration">Expiration</label>
                    <input type="text" id="expiration" name="expiration" maxlength="5" placeholder="MM/AA" required>
                </div>

                <div class="champ">
                    <label for="cvv">Cryptogramme</label>
                    <input type="password" id="cvv" name="cvv" inputmode="numeric" maxlength="4" required>
                </div>
            </div>

            <div class="commandeBoutons">
                <a href="panier.php" class="btn btnNoir">Retour au panier</a>
                <button type="submit" class="btn btnOrange">Payer <?= number_format($total, 2, ',', ' ') ?> €</button>
            </div>
        </form>
    </section>

    <?php include 'config/footer.php'; ?>
</body>

</html>
