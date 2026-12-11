<?php

// Petites fonctions utilisées dans les templates

use App\Entities\TicketStatus;

// Échappe une donnée avant de l'afficher dans une page HTML :
// <script> devient &lt;script&gt; et s'affiche comme du texte, sans être exécuté.
function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function statusLabel(string $status): string
{
    return ucfirst(TicketStatus::from($status)->label());
}

/** @return array<string, string> les priorités possibles et leur libellé */
function priorities(): array
{
    return ['low' => 'Basse', 'normal' => 'Normale', 'high' => 'Haute', 'urgent' => 'Urgente'];
}
