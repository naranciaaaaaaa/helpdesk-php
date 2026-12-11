<?php

// Page d'accueil : les tickets que l'utilisateur connecté a le droit de voir

require_once __DIR__ . '/../config/bootstrap.php';

$user = $page->requireLogin();

$page->render('tickets/list', [
    'title'   => 'Tickets',
    'tickets' => $tickets->index($user)['tickets'],
]);
