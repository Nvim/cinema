<?php

//le script récupère l'id du film (movie) et le numéro de la table des séances associées à ce film (index).
//il instance ensuite un objet Film pour réucpérer le tableau contenant les lignes de la table
require_once __DIR__ . '/logger.php';

if(!isset($_POST["mode"]) || !isset($_POST["index"])){
    app_log('reservation', 'warning', ['result' => 'invalid_request']);
    echo "POST parameters unset";
    exit();
}

//on réserve à partir d'un film
if ($_POST["mode"] == "film"){
    if ($_POST["movie"] < 0 || $_POST["movie"] > 20) {
        echo "POST parameters invalid";
        exit();
    }

    if ($_POST["index"] < 0 || $_POST["index"] > 17) {
        echo "POST parameters invalid";
        exit();
    }

    session_start();
    if (!isset($_SESSION["IdClient"])) {
        app_log('reservation', 'warning', ['result' => 'not_authenticated', 'mode' => 'film']);
        echo "notLogedIn";
        exit();
    }

    include_once "functions.php";
    include_once "bdd_script.php";
    include_once "Film.php";

    $film = new Film($_POST["movie"], $conn);
    $array = $film->getSeances();

    //post[index][0] correspond à IdClient de la index-ieme ligne de la table
    $reservation = reserverSeance($conn, $_SESSION["IdClient"], $array[$_POST["index"]][0]);
    if($reservation == 0){
        echo "sucess";
    }
    else if ($reservation == 1){
        echo "dejareservee";
    }
    else{
        echo "sqlerror";
    }

}
//on réserve à partir d'un cinéma
else if($_POST["mode"] == "cine"){
    if ($_POST["movie"] < 0 || $_POST["movie"] > 20) {
        echo "POST parameters invalid";
        exit();
    }

    if ($_POST["index"] < 0 || $_POST["index"] > 22) {
        echo "POST parameters invalid";
        exit();
    }

    session_start();
    if (!isset($_SESSION["IdClient"])) {
        app_log('reservation', 'warning', ['result' => 'not_authenticated', 'mode' => 'cine']);
        echo "notLogedIn";
        exit();
    }

    include_once "functions.php";
    include_once "bdd_script.php";
    include_once "Cinéma.php";

    $ciné = new Cinéma($_POST["movie"], $conn);
    $array = $ciné->getSeances();

    //post[index][0] correspond à IdClient de la index-ieme ligne de la table
    $reservation = reserverSeance($conn, $_SESSION["IdClient"], $array[$_POST["index"]][0]);
    if($reservation == 0){
        echo "sucess";
    }
    else if ($reservation == 1){
        echo "dejareservee";
    }
    else{
        echo "sqlerror";
    }
}