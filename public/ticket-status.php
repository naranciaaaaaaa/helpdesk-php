<?php

// Modification du statut d'un ticket

require_once __DIR__ . '/../config/bootstrap.php';

$user = $page->requireLogin();
$page->requirePost();

$id = $page->ticketId($_POST['id'] ?? null);
$response = $tickets->updateStatus($id, $page->post('status'), $user);

if (!$response['success']) {
    $page->error($response['code'], $response['error']);
}

$page->flash('Statut modifié.');
$page->redirect('ticket.php?id=' . $id);
