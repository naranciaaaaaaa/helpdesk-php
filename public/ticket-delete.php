<?php

// Suppression d'un ticket, réservée à l'administrateur

require_once __DIR__ . '/../config/bootstrap.php';

$user = $page->requireLogin();
$page->requirePost();

$response = $tickets->delete($page->ticketId($_POST['id'] ?? null), $user);

if (!$response['success']) {
    $page->error($response['code'], $response['error']);
}

$page->flash('Ticket supprimé.');
$page->redirect('index.php');
