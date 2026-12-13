<?php
/**
 * Society Profile Events Grid — reuses unified event_card.php component.
 * @var callable(mixed): string $e
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var list<\App\Entity\Proposal\Event> $listing
 * @var list<int> $savedEventIds
 * @var array<string, mixed>|null $authUser
 * @var ?\App\Entity\Auth\SocietyMembership $myMembership
 * @var string|null $emptyMsg
 * @var int|null $gridCols
 */
$cols = (int) ($gridCols ?? 3);
$isOrganizer = $myMembership !== null && $myMembership->isOrganizer();
?>
<?php if ($listing === []): ?>
    <div class="soc-empty-box">
        <p class="muted"><?= $e($emptyMsg ?? 'No events scheduled yet.') ?></p>
        <?php if ($isOrganizer): ?>
            <a href="/manage/<?= (int) $society->getId() ?>/events" class="btn btn-outline btn-sm btn-pill">+ Create Event</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="<?= $cols === 2 ? 'grid-2' : 'grid-3' ?>" style="margin-bottom:24px;">
        <?php foreach ($listing as $item):
            $evCard = [
                'id'           => (int) $item->getId(),
                'title'        => $item->getTitle(),
                'startTime'    => $item->getStartTime()->format('Y-m-d H:i:s'),
                'venueName'    => $item->getVenueName(),
                'mode'         => $item->getMode(),
                'accessPolicy' => $item->getAccessPolicy(),
                'ticketPrice'  => $item->getTicketPrice(),
                'capacity'     => $item->getCapacity(),
                'category'     => $item->getCategory()->getName(),
                'societyName'  => $society->getName(),
                'coverUrl'     => $item->getCoverUrl(),
            ];
            echo $view->renderPartial('_component/event_card', [
                'ev'      => $evCard,
                'isSaved' => in_array((int) $item->getId(), $savedEventIds, true),
                'canSave' => $authUser !== null,
            ]);
        endforeach; ?>
    </div>
<?php endif; ?>
