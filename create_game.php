<?php
require_once __DIR__ . '/models/Game.php';

if ($_POST) {
    $game = new Game();
    $game->name = htmlspecialchars($_POST['game_name']);
    $game->holes = intval($_POST['holes']);

    if ($game_id = $game->create()) {
        header("Location: game.php?id=" . $game_id);
        exit();
    } else {
        $error = "Errore nella creazione della partita";
    }
}

if (isset($error)) {
    echo "<script>alert('$error'); window.history.back();</script>";
}
?>