<?php use App\Entities\TicketStatus; ?>
<p><a href="index.php">Retour aux tickets</a></p>

<div class="card">
    <div class="card-body">
        <h1 class="h4">n°<?= e($ticket['id']) ?> : <?= e($ticket['title']) ?></h1>
        <p><?= nl2br(e($ticket['description'])) ?></p>

        <dl class="row mb-0">
            <dt class="col-sm-3">Statut</dt>
            <dd class="col-sm-9"><?= e(statusLabel($ticket['status'])) ?></dd>
            <dt class="col-sm-3">Priorité</dt>
            <dd class="col-sm-9"><?= e(priorities()[$ticket['priority']]) ?></dd>
            <dt class="col-sm-3">Demandeur</dt>
            <dd class="col-sm-9"><?= e($ticket['requester']) ?></dd>
            <dt class="col-sm-3">Technicien</dt>
            <dd class="col-sm-9"><?= e($ticket['technician'] ?? 'Non affecté') ?></dd>
            <dt class="col-sm-3">Créé le</dt>
            <dd class="col-sm-9"><?= e($ticket['created_at']) ?></dd>
        </dl>
    </div>

    <?php if (($canManage && $ticket['status'] !== TicketStatus::CLOSED->value) || $canDelete): ?>
        <div class="card-footer d-flex flex-wrap gap-3">
            <?php if ($canManage && $ticket['status'] !== TicketStatus::CLOSED->value): ?>
                <form method="post" action="ticket-status.php" class="d-flex gap-2">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= e($ticket['id']) ?>">
                    <select class="form-select" name="status" aria-label="Nouveau statut">
                        <?php foreach (TicketStatus::cases() as $status): ?>
                            <option value="<?= e($status->value) ?>" <?= $status->value === $ticket['status'] ? 'selected' : '' ?>><?= e(statusLabel($status->value)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary text-nowrap">Changer le statut</button>
                </form>
            <?php endif; ?>

            <?php if ($canDelete): ?>
                <form method="post" action="ticket-delete.php" onsubmit="return confirm('Supprimer ce ticket ?')">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= e($ticket['id']) ?>">
                    <button class="btn btn-outline-danger">Supprimer</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
