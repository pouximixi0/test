<?php
function verifierLuhn($numero)
{
    $somme = 0;
    $double = false;

    for ($i = strlen($numero) - 1; $i >= 0; $i--) {
        $chiffre = (int) $numero[$i];

        if ($double) {
            $chiffre = $chiffre * 2;
            if ($chiffre > 9) {
                $chiffre = $chiffre - 9;
            }
        }

        $somme = $somme + $chiffre;
        $double = !$double;
    }

    if ($somme % 10 == 0) {
        return true;
    }
    return false;
}

function typeCarte($numero)
{
    $longueur = strlen($numero);

    if (substr($numero, 0, 1) == "4") {
        if ($longueur == 13 || $longueur == 16 || $longueur == 19) {
            return "Visa";
        }
    }

    if ($longueur == 16) {
        $deux = (int) substr($numero, 0, 2);
        $quatre = (int) substr($numero, 0, 4);
        if ($deux >= 51 && $deux <= 55) {
            return "Mastercard";
        }
        if ($quatre >= 2221 && $quatre <= 2720) {
            return "Mastercard";
        }
    }

    if ($longueur == 15) {
        $deux = substr($numero, 0, 2);
        if ($deux == "34" || $deux == "37") {
            return "American Express";
        }
    }

    return "";
}

function verifierExpiration($mmaa)
{
    if (!preg_match("/^[0-9]{2}\/[0-9]{2}$/", $mmaa)) {
        return false;
    }

    $mois = (int) substr($mmaa, 0, 2);
    $annee = 2000 + (int) substr($mmaa, 3, 2);

    if ($mois < 1 || $mois > 12) {
        return false;
    }

    $anneeCourante = (int) date("Y");
    $moisCourant = (int) date("n");

    if ($annee < $anneeCourante) {
        return false;
    }
    if ($annee == $anneeCourante && $mois < $moisCourant) {
        return false;
    }
    return true;
}
