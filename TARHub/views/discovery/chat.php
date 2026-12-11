<?php
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var list<\App\Entity\Auth\Society> $rooms */
/** @var ?\App\Entity\Auth\Society $activeSociety */
/** @var list<\App\Entity\Discovery\ChatMessage> $messages */
/** @var array<string, mixed> $authUser */
require_once dirname(__DIR__) . '/_component/icons.php';
?>
<div class="page-header">
    <div>
        <h1>Society Group Chat</h1>
        <p class="muted" style="margin:0;">Private messaging rooms for your approved societies, Owners, and Co-Organizers.</p>
    </div>
</div>

<?php if ($rooms === []): ?>
    <div class="card" style="text-align:center;padding:56px 24px;">
        <div style="color:var(--brand-teal);margin-bottom:12px;"><?= tarhub_icon('chat', 'icon icon-lg') ?></div>
        <h2>No society chat groups yet</h2>
        <p class="muted" style="margin:0 auto 18px;">Join an approved TAR UMT society (and wait for the Society Owner to approve your request) to unlock its group chat.</p>
        <a href="/societies" class="btn btn-primary btn-pill">Explore societies</a>
    </div>
<?php else: ?>
    <div class="chat-shell">
        <aside class="card" style="padding:12px;display:flex;flex-direction:column;gap:4px;">
            <div style="padding:6px 10px;font-size:0.76rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--ink-muted);">
                Your Approved Groups (<?= count($rooms) ?>)
            </div>
            <?php foreach ($rooms as $r):
                $active = $activeSociety !== null && $r->getId() === $activeSociety->getId();
            ?>
                <a href="/chat/<?= $e($r->getId()) ?>"
                   style="display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:var(--radius-md);font-weight:600;font-size:0.88rem;color:<?= $active ? '#fff' : 'var(--ink)' ?>;background:<?= $active ? 'var(--ink)' : 'transparent' ?>;text-decoration:none;">
                    <span class="avatar-circle" style="width:30px;height:30px;font-size:0.78rem;background:<?= $active ? 'oklch(100% 0 0 / 0.22)' : 'var(--bg-subtle)' ?>;color:<?= $active ? '#fff' : 'var(--ink)' ?>;">
                        <?= $e(strtoupper(substr($r->getName(), 0, 1))) ?>
                    </span>
                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= $e($r->getName()) ?></span>
                </a>
            <?php endforeach; ?>
        </aside>

        <section class="card" style="display:flex;flex-direction:column;padding:0;overflow:hidden;">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border-rule);display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <h2 style="margin:0;font-size:1.15rem;"><?= $e($activeSociety?->getName() ?? '') ?></h2>
                    <span class="muted" style="font-size:0.8rem;">Approved members & organizers only</span>
                </div>
                <span class="badge badge-teal"><?= tarhub_icon('lock', 'icon icon-sm') ?> Protected Room</span>
            </div>

            <div style="flex:1;padding:20px;display:flex;flex-direction:column;gap:12px;overflow-y:auto;max-height:420px;">
                <?php if ($messages === []): ?>
                    <p class="muted" style="margin:auto;">No messages yet. Say hello to your society group!</p>
                <?php else: ?>
                    <?php foreach ($messages as $m):
                        $isMine = (int) $m->getSender()->getId() === (int) $authUser['id'];
                    ?>
                        <div class="chat-bubble <?= $isMine ? 'chat-bubble-mine' : 'chat-bubble-other' ?>">
                            <div style="display:flex;justify-content:space-between;gap:14px;font-size:0.76rem;margin-bottom:3px;">
                                <strong><?= $e($isMine ? 'You' : $m->getSender()->getName()) ?></strong>
                                <span class="muted mono"><?= $e($m->getCreatedAt()->format('d M · H:i')) ?></span>
                            </div>
                            <div><?= $e($m->getBody()) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($activeSociety !== null): ?>
            <form action="/chat/<?= $e($activeSociety->getId()) ?>" method="POST" style="padding:14px 18px;border-top:1px solid var(--border-rule);display:flex;gap:8px;background:var(--bg-subtle);">
                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                <input name="body" class="form-control" required placeholder="Message <?= $e($activeSociety->getName()) ?>...">
                <button type="submit" class="btn btn-primary"><?= tarhub_icon('send', 'icon icon-sm') ?> Send</button>
            </form>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
