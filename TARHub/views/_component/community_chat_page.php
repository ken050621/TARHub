<?php
/** @var callable(mixed): string $e */
/** @var \App\Core\View $view */
/** @var list<\App\Entity\Discovery\ChatMessage> $messages */
/** @var bool $hasOlder */
/** @var int|null $beforeId */
/** @var int $societyId */
/** @var int $viewerId */
/** @var string|null $searchTerm */
$searchTerm ??= null;
?>
<div data-chat-page>
    <?php if ($hasOlder && $beforeId !== null): ?>
        <button
            type="button"
            class="btn btn-outline btn-sm"
            data-chat-load-older="/community/<?= $societyId ?>/chat/messages?<?= $e(http_build_query(array_filter([
                'before_id' => $beforeId,
                'q' => $searchTerm,
            ], static fn (mixed $value): bool => $value !== null))) ?>"
        >Load older messages</button>
    <?php endif; ?>
    <div data-chat-history>
        <?php if ($messages === []): ?>
            <div class="comm-chat-empty" data-chat-empty>
                <?php if ($searchTerm !== null): ?>
                    <strong>No matching messages</strong>
                    <p class="muted" style="margin:4px 0 0;font-size:0.86rem;">Try a different search term.</p>
                <?php else: ?>
                    <strong>Start the conversation</strong>
                    <p class="muted" style="margin:4px 0 0;font-size:0.86rem;">No messages yet. Say hello to the group.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?= $view->renderPartial('_component/community_chat_messages', [
                'messages' => $messages,
                'viewerId' => $viewerId,
            ]) ?>
        <?php endif; ?>
    </div>
</div>
