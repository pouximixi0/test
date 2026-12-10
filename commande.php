<?php
session_start();
require_once('config/db.php');

if (empty($_SESSION['user_id'])) {
    header("Location: connexion.php?retour=panier");
    exit();
}

if (empty($_SESSION['panier'])) {
    header("Location: panier.php");
    exit();
}

$idClient = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT nom, email, telephone FROM client WHERE id_client = ?");
$stmt->execute([$idClient]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM adresse WHERE id_client = ?");
$stmt->execute([$idClient]);
$adresses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$blocs = [
    "fact" => "Adresse de facturation",
    "liv" => "Adresse de livraison"
];

$erreurs = [];
$nom = $client["nom"];
$email = $client["email"];
$telephone = $client["telephone"];
if ($telephone == null) {
    $telephone = "";
}
$meme = true;
$saisie = [];

foreach ($blocs as $prefixe => $titre) {
    $saisie[$prefixe . "_choix"] = "nouvelle";
    if (count($adresses) > 0) {
        $saisie[$prefixe . "_choix"] = $adresses[0]["id_adresse"];
    }
    $saisie[$prefixe . "_rue"] = "";
    $saisie[$prefixe . "_cp"] = "";
    $saisie[$prefixe . "_ville"] = "";
    $saisie[$prefixe . "_pays"] = "France";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = "";
    $email = "";
    $telephone = "";
    if (isset($_POST["nom"])) {
        $nom = trim($_POST["nom"]);
    }
    if (isset($_POST["email"])) {
        $email = trim($_POST["email"]);
    }
    if (isset($_POST["telephone"])) {
        $telephone = trim($_POST["telephone"]);
    }
    $meme = isset($_POST["meme"]);

    foreach ($blocs as $prefixe => $titre) {
        foreach (["choix", "rue", "cp", "ville", "pays"] as $champ) {
            if (isset($_POST[$prefixe . "_" . $champ])) {
                $saisie[$prefixe . "_" . $champ] = trim($_POST[$prefixe . "_" . $champ]);
            }
        }
    }

    if ($nom == "") {
        $erreurs[] = "Le nom est obligatoire.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email n'est pas valide.";
    } else {
        $stmt = $pdo->prepare("SELECT id_client FROM client WHERE email = ? AND id_client != ?");
        $stmt->execute([$email, $idClient]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            $erreurs[] = "Cette adresse email est déjà utilisée par un autre compte.";
        }
    }

    foreach ($blocs as $prefixe => $titre) {
        if ($prefixe == "liv" && $meme) {
            continue;
        }

        if ($saisie[$prefixe . "_choix"] == "nouvelle") {
            if ($saisie[$prefixe . "_rue"] == "" || $saisie[$prefixe . "_cp"] == "" || $saisie[$prefixe . "_ville"] == "" || $saisie[$prefixe . "_pays"] == "") {
                $erreurs[] = $titre . " : merci de remplir tous les champs.";
            } elseif ($saisie[$prefixe . "_pays"] == "France" && !preg_match("/^[0-9]{5}$/", $saisie[$prefixe . "_cp"])) {
                $erreurs[] = $titre . " : le code postal doit contenir 5 chiffres.";
            }
        } else {
            $stmt = $pdo->prepare("SELECT id_adresse FROM adresse WHERE id_adresse = ? AND id_client = ?");
            $stmt->execute([$saisie[$prefixe . "_choix"], $idClient]);
            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                $erreurs[] = $titre . " : cette adresse n'est pas valide.";
            }
        }
    }

    if (count($erreurs) == 0) {
        $stmt = $pdo->prepare("UPDATE client SET nom = ?, email = ?, telephone = ? WHERE id_client = ?");
        $stmt->execute([$nom, $email, $telephone, $idClient]);
        $_SESSION['user_name'] = $nom;

        $ids = [];
        foreach ($blocs as $prefixe => $titre) {
            if ($prefixe == "liv" && $meme) {
                $ids[$prefixe] = $ids["fact"];
            } elseif ($saisie[$prefixe . "_choix"] == "nouvelle") {
                $stmt = $pdo->prepare("INSERT INTO adresse (rue, ville, code_postal, pays, id_client) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$saisie[$prefixe . "_rue"], $saisie[$prefixe . "_ville"], $saisie[$prefixe . "_cp"], $saisie[$prefixe . "_pays"], $idClient]);
                $ids[$prefixe] = $pdo->lastInsertId();
            } else {
                $ids[$prefixe] = $saisie[$prefixe . "_choix"];
            }
        }

        $_SESSION['commande'] = [
            "facturation" => $ids["fact"],
            "livraison" => $ids["liv"]
        ];

        header("Location: paiement.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bleach-commerce commande</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/commande.css">
</head>

<body>
    <?php include 'config/header.php'; ?>

    <section class="pageTitre">
        <h1>Ma commande</h1>
        <div class="trait"></div>
        <p>Étape 1 sur 2 : vos coordonnées et vos adresses.</p>
    </section>

    <section class="commande">
        <form action="commande.php" method="post" class="formulaire commandeFormulaire">
            <?php foreach ($erreurs as $erreur) { ?>
                <p class="message messageErreur"><?= htmlspecialchars($erreur) ?></p>
            <?php } ?>

            <div class="commandeBloc">
                <h2>Vos coordonnées</h2>

                <div class="champ">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>" required>
                </div>

                <div class="champsLigne">
                    <div class="champ">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
                    </div>

                    <div class="champ">
                        <label for="telephone">Téléphone <span class="facultatif">(facultatif)</span></label>
                        <input type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($telephone) ?>">
                    </div>
                </div>
            </div>

            <?php foreach ($blocs as $prefixe => $titre) { ?>
                <div class="commandeBloc">
                    <h2><?= $titre ?></h2>

                    <?php if ($prefixe == "liv") { ?>
                        <label class="commandeCase">
                            <input type="checkbox" name="meme" value="1" <?= $meme ? "checked" : "" ?>>
                            Livrer à la même adresse que la facturation
                        </label>
                        <p class="commandeNote">Si la case est cochée, les champs ci-dessous sont ignorés.</p>
                    <?php } ?>

                    <?php foreach ($adresses as $adresse) { ?>
                        <label class="commandeAdresse">
                            <input type="radio" name="<?= $prefixe ?>_choix" value="<?= $adresse['id_adresse'] ?>" <?= $saisie[$prefixe . "_choix"] == $adresse['id_adresse'] ? "checked" : "" ?>>
                            <?= htmlspecialchars($adresse['rue']) ?>, <?= htmlspecialchars($adresse['code_postal']) ?> <?= htmlspecialchars($adresse['ville']) ?>, <?= htmlspecialchars($adresse['pays']) ?>
                        </label>
                    <?php } ?>

                    <label class="commandeAdresse">
                        <input type="radio" name="<?= $prefixe ?>_choix" value="nouvelle" <?= $saisie[$prefixe . "_choix"] == "nouvelle" ? "checked" : "" ?>>
                        Utiliser une nouvelle adresse
                    </label>

                    <div class="champ">
                        <label for="<?= $prefixe ?>_rue">Rue</label>
                        <input type="text" id="<?= $prefixe ?>_rue" name="<?= $prefixe ?>_rue" value="<?= htmlspecialchars($saisie[$prefixe . '_rue']) ?>">
                    </div>

                    <div class="champsLigne">
                        <div class="champ">
                            <label for="<?= $prefixe ?>_cp">Code postal</label>
                            <input type="text" id="<?= $prefixe ?>_cp" name="<?= $prefixe ?>_cp" value="<?= htmlspecialchars($saisie[$prefixe . '_cp']) ?>">
                        </div>

                        <div class="champ">
                            <label for="<?= $prefixe ?>_ville">Ville</label>
                            <input type="text" id="<?= $prefixe ?>_ville" name="<?= $prefixe ?>_ville" value="<?= htmlspecialchars($saisie[$prefixe . '_ville']) ?>">
                        </div>
                    </div>

                    <div class="champ">
                        <label for="<?= $prefixe ?>_pays">Pays</label>
                        <input type="text" id="<?= $prefixe ?>_pays" name="<?= $prefixe ?>_pays" value="<?= htmlspecialchars($saisie[$prefixe . '_pays']) ?>">
                    </div>
                </div>
            <?php } ?>

            <div class="commandeBoutons">
                <a href="panier.php" class="btn btnNoir">Retour au panier</a>
                <button type="submit" class="btn btnOrange">Continuer vers le paiement</button>
            </div>
        </form>
    </section>

    <?php include 'config/footer.php'; ?>
</body>

</html>
