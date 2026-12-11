<?php

// Formulaire de connexion

require_once __DIR__ . '/../config/bootstrap.php';

// Déjà connecté : rien à faire ici
if ($auth->currentUser() !== null) {
    $page->redirect('index.php');
}

$error = null;

if ($page->isPost()) {
    $page->requirePost();
    $response = $auth->login($page->post('email'), $page->post('password'));

    if ($response['success']) {
        $page->redirect('index.php');
    }

    $error = $response['error'];
}

$page->render('auth/login', [
    'title' => 'Connexion',
    'email' => $page->post('email'),
    'error' => $error,
], $error === null ? 200 : 401);
