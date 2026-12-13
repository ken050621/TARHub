<?php
/**
 * Society Community Tab 1: Real-Time Group Chat (SSE + Optimistic Send).
 * Author: TARHub Team (Module 2)
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var array{messages: list<\App\Entity\Discovery\ChatMessage>, hasOlder: bool, beforeId: ?int}|null $messagePage
 * @var string|null $searchTerm
 * @var array<string, mixed> $authUser
 * @var list<\App\Entity\Auth\SocietyMembership> $members
 */
$sid = (int) $society->getId();
$hasSearch = ($searchTerm ?? '') !== '';
?>
<div class="comm-chat-shell" data-comm-chat-root>
    <!-- Unified Compact Room Header -->
    <header class="comm-chat-head">
        <div class="comm-chat-head-left">
            <span class="comm-chat-room-icon" aria-hidden="true">#</span>
            <div class="comm-chat-head-meta">
                <h1><?= $e($society->getName()) ?></h1>
                <div class="comm-chat-subrow">
                    <span class="comm-live-pill" data-chat-live-status data-state="connecting" role="status" aria-live="polite">
                        <i aria-hidden="true"></i>
                        <span data-chat-live-label>Connecting…</span>
                    </span>
                    <span class="comm-head-dot" aria-hidden="true">·</span>
                    <span class="comm-member-count"><?= count($members) ?> <?= count($members) === 1 ? 'member' : 'members' ?></span>
                    <button type="button" class="comm-retry-link" data-chat-retry hidden>Retry</button>
                </div>
            </div>
        </div>

        <div class="comm-chat-head-actions">
            <button type="button" class="comm-icon-toggle <?= $hasSearch ? 'is-open' : '' ?>" data-chat-search-toggle aria-expanded="<?= $hasSearch ? 'true' : 'false' ?>" aria-label="Search messages" title="Search messages">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </button>
        </div>
    </header>

    <!-- Collapsible Search Bar -->
    <form class="comm-chat-search" action="/community/<?= $sid ?>" method="GET" data-chat-search <?= $hasSearch ? '' : 'hidden' ?>>
        <input type="hidden" name="tab" value="chat">
        <div class="comm-chat-search-controls">
            <input id="chat-search" name="q" class="input" type="search" maxlength="100" value="<?= $e($searchTerm ?? '') ?>" placeholder="Search conversation history..." autocomplete="off" aria-label="Search message history">
            <button type="submit" class="btn btn-dark btn-sm btn-pill">Search</button>
            <button type="button" class="btn btn-outline btn-sm btn-pill" data-chat-search-clear <?= !$hasSearch ? 'hidden' : '' ?>>Clear</button>
        </div>
    </form>

    <!-- Message Stream + Jump to Latest Pill -->
    <div class="comm-chat-stage">
        <div class="comm-chat-stream"
             data-chat-messages="/community/<?= $sid ?>/chat/messages"
             data-chat-stream="/community/<?= $sid ?>/chat/stream"
             data-chat-search-term="<?= $e($searchTerm ?? '') ?>">
            <?php
            $messagePage ??= ['messages' => [], 'hasOlder' => false, 'beforeId' => null];
            echo $view->renderPartial('_component/community_chat_page', [
                'messages'   => $messagePage['messages'],
                'hasOlder'   => $messagePage['hasOlder'],
                'beforeId'   => $messagePage['beforeId'],
                'societyId'  => $sid,
                'viewerId'   => (int) $authUser['id'],
                'searchTerm' => $searchTerm ?? null,
            ]);
            ?>
        </div>
        <button type="button" class="comm-jump-latest" data-chat-jump-latest hidden>New messages ↓</button>
    </div>

    <p class="comm-chat-history-status" data-chat-history-status role="status" aria-live="polite" tabindex="-1" hidden></p>

    <!-- Modern Pill Composer -->
    <form action="/community/<?= $sid ?>/chat" method="POST" class="comm-chat-composer" data-chat-send>
        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
        <div class="comm-composer-pill">
            <input name="body" class="comm-composer-input" maxlength="2000" aria-label="Group chat message" required autocomplete="off" placeholder="Message <?= $e($society->getName()) ?>…">
            <button type="submit" class="comm-send-btn" aria-label="Send message">
                <span>Send</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
            </button>
        </div>
        <p class="comm-chat-send-status" data-chat-send-status role="status" aria-live="polite" hidden></p>
    </form>
</div>
