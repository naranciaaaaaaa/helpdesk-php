<?php

// Détail d'un ticket

require_once __DIR__ . '/../config/bootstrap.php';

$user = $page->requireLogin();

$response = $tickets->show($page->ticketId($_GET['id'] ?? null), $user);

if (!$response['success']) {
    $page->error($response['code'], $response['error']);
}

$page->render('tickets/show', [
    'title'     => 'Ticket n°' . $response['ticket']['id'],
    'ticket'    => $response['ticket'],
    'canManage' => $response['canManage'],
    'canDelete' => $response['canDelete'],
]);
