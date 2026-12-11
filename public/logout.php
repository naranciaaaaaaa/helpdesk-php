<?php

// Déconnexion. En POST avec jeton, pour qu'un autre site ne puisse pas déconnecter l'utilisateur.

require_once __DIR__ . '/../config/bootstrap.php';

$page->requirePost();

$auth->logout();

$page->redirect('login.php');
