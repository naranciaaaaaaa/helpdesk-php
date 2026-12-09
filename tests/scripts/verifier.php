<?php

// Petite aide de test : affiche OK ou ÉCHEC sans dépendre de assert(),
// qui peut être désactivé selon la configuration de PHP.

$GLOBALS['echecs'] = 0;

function verifier(string $id, string $description, bool $condition): void
{
    if ($condition) {
        echo $id . " OK : " . $description . PHP_EOL;
    } else {
        echo $id . " ÉCHEC : " . $description . PHP_EOL;
        $GLOBALS['echecs']++;
    }
}

function bilanDesTests(): void
{
    echo PHP_EOL;
    if ($GLOBALS['echecs'] === 0) {
        echo "Tous les tests sont passés." . PHP_EOL;
    } else {
        echo $GLOBALS['echecs'] . " test(s) en échec." . PHP_EOL;
        exit(1);
    }
}
