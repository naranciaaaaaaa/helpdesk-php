<h1 class="h3 mb-3">Tickets</h1>

<?php if ($tickets === []): ?>
    <p>Aucun ticket pour le moment.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Titre</th>
                    <th>Statut</th>
                    <th>Priorité</th>
                    <th>Demandeur</th>
                    <th>Technicien</th>
                    <th>Créé le</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $ticket): ?>
                    <tr>
                        <td><?= e($ticket['id']) ?></td>
                        <td><?= e($ticket['title']) ?></td>
                        <td><?= e(statusLabel($ticket['status'])) ?></td>
                        <td><?= e(priorities()[$ticket['priority']]) ?></td>
                        <td><?= e($ticket['requester']) ?></td>
                        <td><?= e($ticket['technician'] ?? 'Non affecté') ?></td>
                        <td><?= e($ticket['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
