<?php
/**
 * Manage Society Portal — Treasury & Earnings Wrapper.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $portalCtx
 * @var array<string, mixed> $metrics
 * @var list<array<string, mixed>> $publishedEvents
 * @var array<int, string> $ticketRevenues
 * @var list<\App\Entity\Treasury\EventBudget> $budgets
 * @var array<int, list<\App\Entity\Treasury\BudgetLineItem>> $lineItemsByBudget
 * @var list<\App\Entity\Treasury\Sponsorship> $sponsorships
 * @var list<\App\Entity\Treasury\ExpenseClaim> $claims
 * @var array<int, list<\App\Entity\Treasury\ClaimReceipt>> $receiptsByClaim
 * @var array<int, list<\App\Entity\Treasury\ClaimStatusHistory>> $historyByClaim
 * @var ?\App\Entity\Treasury\ReconciliationSignoff $signoff
 * @var string $tab
 * @var int $selectedEventId
 */
$validTabs = ['overview', 'budgets', 'sponsorships', 'claims', 'reconciliation'];
$activeTab = in_array($tab, $validTabs, true) ? $tab : 'overview';
?>
<div class="portal-shell">
    <?= $view->renderPartial('_component/portal_sidebar', [
        'society'   => $society,
        'portalCtx' => $portalCtx,
        'activeNav' => $activeTab,
        'csrfToken' => $csrf(),
    ]) ?>

    <section class="portal-main">
        <?php if ($activeTab === 'overview'): ?>
            <?= $view->renderPartial('_component/treasury_overview', [
                'society'         => $society,
                'metrics'         => $metrics,
                'publishedEvents' => $publishedEvents,
                'budgets'         => $budgets,
                'sponsorships'    => $sponsorships,
                'claims'          => $claims,
            ]) ?>
        <?php elseif ($activeTab === 'budgets'): ?>
            <?= $view->renderPartial('_component/treasury_budgets', [
                'society'           => $society,
                'metrics'           => $metrics,
                'publishedEvents'   => $publishedEvents,
                'ticketRevenues'    => $ticketRevenues,
                'budgets'           => $budgets,
                'lineItemsByBudget' => $lineItemsByBudget,
            ]) ?>
        <?php elseif ($activeTab === 'sponsorships'): ?>
            <?= $view->renderPartial('_component/treasury_sponsorships', [
                'society'      => $society,
                'portalCtx'    => $portalCtx,
                'sponsorships' => $sponsorships,
            ]) ?>
        <?php elseif ($activeTab === 'claims'): ?>
            <?= $view->renderPartial('_component/treasury_claims_panel', [
                'society'         => $society,
                'portalCtx'       => $portalCtx,
                'metrics'         => $metrics,
                'budgets'         => $budgets,
                'claims'          => $claims,
                'receiptsByClaim' => $receiptsByClaim,
                'historyByClaim'  => $historyByClaim,
            ]) ?>
        <?php else: ?>
            <?= $view->renderPartial('_component/treasury_reconciliation', [
                'society'         => $society,
                'portalCtx'       => $portalCtx,
                'metrics'         => $metrics,
                'budgets'         => $budgets,
                'sponsorships'    => $sponsorships,
                'claims'          => $claims,
                'signoff'         => $signoff,
                'selectedEventId' => $selectedEventId,
            ]) ?>
        <?php endif; ?>
    </section>
</div>
