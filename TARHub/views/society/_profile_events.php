<?php
/**
 * Society Events Tab: Filter Pills (All / Upcoming / Past) + Live Search + Unified Event Cards.
 * @var callable(mixed): string $e
 * @var \App\Core\View $view
 * @var list<array<string, mixed>> $upcomingCards
 * @var list<array<string, mixed>> $pastCards
 * @var list<int> $savedEventIds
 * @var array<string, mixed>|null $authUser
 * @var string $eventsFilter
 */
$canSaveEvents = $authUser !== null;
$initFilter = in_array($eventsFilter ?? 'all', ['all', 'upcoming', 'past'], true) ? $eventsFilter : 'all';
$totalEv = count($upcomingCards) + count($pastCards);
?>
<section class="soc-tab-panel" data-soc-events data-init-filter="<?= $e($initFilter) ?>">
    <div class="soc-toolbar">
        <div class="soc-filter-pills" role="tablist" aria-label="Filter society events">
            <button type="button" class="soc-pill <?= $initFilter === 'all' ? 'active' : '' ?>" data-ev-filter="all">All <span><?= $totalEv ?></span></button>
            <button type="button" class="soc-pill <?= $initFilter === 'upcoming' ? 'active' : '' ?>" data-ev-filter="upcoming">Upcoming <span><?= count($upcomingCards) ?></span></button>
            <button type="button" class="soc-pill <?= $initFilter === 'past' ? 'active' : '' ?>" data-ev-filter="past">Past <span><?= count($pastCards) ?></span></button>
        </div>
        <label class="soc-search-wrap">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" class="soc-search" placeholder="Search society events..." data-ev-search aria-label="Search events">
        </label>
    </div>

    <?php if ($totalEv === 0): ?>
        <div class="soc-empty-box">
            <p class="muted">This society hasn't published any events yet.</p>
        </div>
    <?php else: ?>
        <div data-ev-group="upcoming" <?= $initFilter === 'past' ? 'hidden' : '' ?>>
            <h2 class="soc-group-title">Upcoming events <span class="soc-count-chip"><?= count($upcomingCards) ?></span></h2>
            <?php if ($upcomingCards === []): ?>
                <div class="soc-empty-box" style="margin-bottom:24px;"><p class="muted">No upcoming events right now.</p></div>
            <?php else: ?>
                <div class="grid-3" style="margin-bottom:28px;">
                    <?php foreach ($upcomingCards as $ev): ?>
                        <div data-ev-item data-bucket="upcoming" data-search="<?= $e(strtolower($ev['title'] . ' ' . $ev['venueName'] . ' ' . $ev['category'])) ?>">
                            <?= $view->renderPartial('_component/event_card', [
                                'ev'      => $ev,
                                'isSaved' => in_array((int) $ev['id'], $savedEventIds, true),
                                'canSave' => $canSaveEvents,
                            ]) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div data-ev-group="past" <?= $initFilter === 'upcoming' ? 'hidden' : '' ?>>
            <h2 class="soc-group-title">Past events <span class="soc-count-chip"><?= count($pastCards) ?></span></h2>
            <?php if ($pastCards === []): ?>
                <div class="soc-empty-box"><p class="muted">No past events yet.</p></div>
            <?php else: ?>
                <div class="grid-3">
                    <?php foreach ($pastCards as $ev): ?>
                        <div data-ev-item data-bucket="past" data-search="<?= $e(strtolower($ev['title'] . ' ' . $ev['venueName'] . ' ' . $ev['category'])) ?>">
                            <?= $view->renderPartial('_component/event_card', [
                                'ev'      => $ev,
                                'isSaved' => in_array((int) $ev['id'], $savedEventIds, true),
                                'canSave' => $canSaveEvents,
                            ]) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="soc-empty-box" data-ev-empty hidden>
            <p class="muted">No events match your search.</p>
        </div>
    <?php endif; ?>
</section>
