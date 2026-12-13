<?php
/**
 * Society Community Tab 2: Society Events (Unified Impeccable Event Cards + Filter Pills).
 * @var callable(mixed): string $e
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var list<array<string, mixed>> $eventCards
 * @var list<int> $savedEventIds
 */
$cards = $eventCards ?? [];
$savedSet = $savedEventIds ?? [];
$membersOnlyCount = count(array_filter($cards, static fn (array $c): bool => ($c['accessPolicy'] ?? '') === 'members_only'));
$publicCount = count($cards) - $membersOnlyCount;
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Society Calendar · Public &amp; Members-Only</div>
        <h1>Society Events</h1>
        <p>Browse and RSVP to events hosted by <?= $e($society->getName()) ?> — including exclusive members-only sessions.</p>
    </div>
    <div class="portal-actions">
        <a href="/tickets" class="btn btn-outline btn-sm btn-pill">My Tickets &amp; QR</a>
    </div>
</div>

<?php if ($cards === []): ?>
    <div class="card ms-photo-empty" style="padding:48px 24px;">
        <h3 style="margin:0 0 6px;">No published events yet</h3>
        <p class="muted" style="margin:0;">When <?= $e($society->getName()) ?> publishes a new event, it will appear right here.</p>
    </div>
<?php else: ?>
    <div data-comm-events>
        <div class="ms-tabs" style="margin-bottom:18px;" role="tablist" aria-label="Filter community events">
            <button type="button" class="ms-tab active" data-ce-filter="all">All <span class="ms-tab-badge"><?= count($cards) ?></span></button>
            <button type="button" class="ms-tab" data-ce-filter="members_only">Members Only <span class="ms-tab-badge"><?= $membersOnlyCount ?></span></button>
            <button type="button" class="ms-tab" data-ce-filter="public">Public <span class="ms-tab-badge"><?= $publicCount ?></span></button>
        </div>

        <div class="grid-2">
            <?php foreach ($cards as $ev): ?>
                <div data-ce-card data-access="<?= $e($ev['accessPolicy'] ?? 'public') ?>">
                    <?= $view->renderPartial('_component/event_card', [
                        'ev'      => $ev,
                        'isSaved' => in_array((int) $ev['id'], $savedSet, true),
                        'canSave' => true,
                    ]) ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="card ms-photo-empty" data-ce-empty hidden style="margin-top:12px;">
            <p class="muted">No events in this category right now.</p>
        </div>
    </div>
<?php endif; ?>
