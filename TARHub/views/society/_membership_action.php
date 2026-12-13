<?php if ($authUser === null): ?>
    <a href="/login?redirect=<?= urlencode('/societies/' . $society->getId()) ?>" class="btn btn-primary btn-pill">Log in to Join Society</a>
<?php elseif ($myMembership === null): ?>
    <form action="/societies/<?= $e($society->getId()) ?>/join" method="POST">
        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
        <button type="submit" class="btn btn-primary btn-pill">Join this Society</button>
    </form>
<?php elseif ($myMembership->isOrganizer()): ?>
    <a href="/manage/<?= $e($society->getId()) ?>" class="btn btn-dark btn-pill">Manage Society Portal</a>
    <a href="/chat/<?= $e($society->getId()) ?>" class="btn btn-outline btn-pill"><?= tarhub_icon('chat', 'icon icon-sm') ?> Group Chat</a>
<?php elseif ($myMembership->getStatus() === 'active'): ?>
    <a href="/chat/<?= $e($society->getId()) ?>" class="btn btn-dark btn-pill"><?= tarhub_icon('chat', 'icon icon-sm') ?> Open Group Chat</a>
    <a href="/claims/my" class="btn btn-outline btn-pill">My Claims</a>
<?php else: ?>
    <span class="badge badge-warning" style="padding:7px 14px;font-size:0.82rem;">Membership: <?= $e($myMembership->getStatus()) ?></span>
<?php endif; ?>
