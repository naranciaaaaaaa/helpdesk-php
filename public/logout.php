<?php

// Déconnexion

require_once __DIR__ . '/../config/bootstrap.php';

$auth->logout();

$page->redirect('login.php');
