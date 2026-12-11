<?php

// Création d'un ticket : affiche le formulaire (GET) puis enregistre (POST)

require_once __DIR__ . '/../config/bootstrap.php';

$user = $page->requireLogin();

$form = ['title' => '', 'description' => '', 'priority' => 'normal'];
$error = null;

if ($page->isPost()) {
    $page->requirePost();

    $form = [
        'title'       => $page->post('title'),
        'description' => $page->post('description'),
        'priority'    => $page->post('priority'),
    ];

    // L'auteur est l'utilisateur connecté, jamais une valeur envoyée par le navigateur
    $response = $tickets->create($form, $user);

    if ($response['success']) {
        $page->flash('Ticket créé.');
        $page->redirect('ticket.php?id=' . $response['ticket']['id']);
    }

    $error = $response['error'];
}

$page->render('tickets/create', [
    'title' => 'Nouveau ticket',
    'form'  => $form,
    'error' => $error,
], $error === null ? 200 : 422);
