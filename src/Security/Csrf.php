<?php

namespace App\Security;

// Jeton anti-CSRF : un secret placé dans chaque formulaire et gardé dans la session.
// Un autre site peut envoyer un formulaire à notre place, mais il ne connaît pas ce secret.
class Csrf
{
    public function __construct(
        private Session $session
    ) {
    }

    // Retourne le jeton de la session, en le créant la première fois
    public function token(): string
    {
        $token = $this->session->get('csrf_token');

        if ($token === null) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }

        return $token;
    }

    public function isValid(mixed $received): bool
    {
        $expected = $this->session->get('csrf_token');

        // Sans jeton en session, tout est refusé : hash_equals('', '') répondrait « vrai »
        // à un visiteur qui n'a jamais ouvert le formulaire et n'envoie aucun jeton.
        if ($expected === null || !is_string($received)) {
            return false;
        }

        // hash_equals compare sans laisser deviner le jeton par le temps de réponse
        return hash_equals($expected, $received);
    }
}
