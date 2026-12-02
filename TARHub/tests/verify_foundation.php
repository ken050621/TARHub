<?php
/**
 * TARHub CLI Verification Script for Stage 3/4 MVC, PDO & Data Mapper ORM
 *
 * Strictly CLI-only (HTTP access returns 403). Performs read checks across all
 * 10 tables, relationship hydration checks, and a rolled-back transaction test
 * so no permanent test records remain in MySQL.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

define('TARHUB_ROOT', dirname(__DIR__));

require_once TARHUB_ROOT . '/core/Autoloader.php';
Core\Autoloader::register();

use App\Entities\BudgetLineItem;
use App\Mappers\BudgetLineItemMapper;
use App\Mappers\ClaimReceiptMapper;
use App\Mappers\ClaimStatusHistoryMapper;
use App\Mappers\ClearanceApiLogMapper;
use App\Mappers\EventBudgetMapper;
use App\Mappers\ExpenseClaimMapper;
use App\Mappers\ReconciliationSignoffMapper;
use App\Mappers\SocietyAccountMapper;
use App\Mappers\SponsorshipMapper;
use App\Mappers\TreasuryTransactionMapper;
use Core\Database;
use Core\Money;

$config = require TARHUB_ROOT . '/config/database.php';
$db = new Database($config);
$pdo = $db->getConnection();

echo "1. PDO Connection & Server Version: " . $pdo->query('SELECT VERSION()')->fetchColumn() . PHP_EOL;
echo "2. Selected Database: " . $pdo->query('SELECT DATABASE()')->fetchColumn() . PHP_EOL;

$accountMapper = new SocietyAccountMapper($db);
$budgetMapper  = new EventBudgetMapper($db);
$lineMapper    = new BudgetLineItemMapper($db);
$sponsorMapper = new SponsorshipMapper($db);
$claimMapper   = new ExpenseClaimMapper($db);
$receiptMapper = new ClaimReceiptMapper($db);
$historyMapper = new ClaimStatusHistoryMapper($db);
$txMapper      = new TreasuryTransactionMapper($db);
$signoffMapper = new ReconciliationSignoffMapper($db);
$apiLogMapper  = new ClearanceApiLogMapper($db);

echo "3. Querying all 10 tables via Mappers:" . PHP_EOL;
$counts = [
    'society_accounts'      => count($accountMapper->findAll()),
    'event_budgets'         => count($budgetMapper->findAll()),
    'budget_line_items'     => count($lineMapper->findAll()),
    'sponsorships'          => count($sponsorMapper->findAll()),
    'expense_claims'        => count($claimMapper->findAll()),
    'claim_receipts'        => count($receiptMapper->findAll()),
    'claim_status_history'  => count($historyMapper->findAll()),
    'treasury_transactions' => count($txMapper->findAll()),
    'reconciliation_signoffs' => count($signoffMapper->findAll()),
    'clearance_api_logs'    => count($apiLogMapper->findAll()),
];
foreach ($counts as $tbl => $cnt) {
    echo "   - {$tbl}: {$cnt} rows" . PHP_EOL;
}

/** @var ?\App\Entities\SocietyAccount $account */
$account = $accountMapper->findById(1);
assert($account !== null, 'SocietyAccount id=1 should exist');
$balance = $accountMapper->calculateCurrentBalance($account);
echo "4. SocietyAccount retrieved via BaseMapper::findById(1): {$account->getSocietyCode()} | Balance = " . Money::formatMyr($balance) . PHP_EOL;
assert($balance === '19565.00', 'Expected recalculated balance 19565.00');

$accountMapper->loadEventBudgets($account, $budgetMapper);
$budgets = $account->getEventBudgets() ?? [];
echo "5. EventBudgetMapper loaded " . count($budgets) . " budgets for SocietyAccount:" . PHP_EOL;
foreach ($budgets as $b) {
    $budgetMapper->loadLineItems($b, $lineMapper);
    $committed = $budgetMapper->calculateCommittedSpend($b);
    echo "   - {$b->getBudgetCode()} | lines=" . count($b->getLineItems() ?? []) . " | committed=" . Money::formatMyr($committed) . PHP_EOL;
}

$claims = $claimMapper->findAll();
echo "6. ExpenseClaimMapper retrieved " . count($claims) . " claims and mapped statuses + relationships:" . PHP_EOL;
foreach ($claims as $c) {
    $claimMapper->loadRelationships($c, $budgetMapper, $lineMapper, $receiptMapper, $historyMapper);
    $rcpts = $c->getReceipts() ?? [];
    $physAvail = isset($rcpts[0]) && $rcpts[0]->isPhysicalFileAvailable() ? 'YES' : 'NO (demo placeholder)';
    echo "   - {$c->getClaimCode()} | status={$c->getStatus()} | event={$c->getEventBudget()?->getBudgetCode()} | category={$c->getBudgetLineItem()?->getCategoryName()} | physicalFile={$physAvail} | historyEntries=" . count($c->getStatusHistory() ?? []) . PHP_EOL;
}

// 7. Verify TreasuryTransaction object references
$txs = $txMapper->findBySocietyAccountId(1);
$claimTx = null;
foreach ($txs as $t) {
    if ($t->getExpenseClaimId() !== null) {
        $txMapper->loadRelationships($t, $accountMapper, $budgetMapper, $sponsorMapper, $claimMapper);
        $claimTx = $t;
        break;
    }
}
assert($claimTx !== null && $claimTx->getExpenseClaim()?->getClaimCode() === 'CLM-2026-034', 'Expected CLM-2026-034 linked to reimbursement transaction');
echo "7. Relationship check: TreasuryTransaction linked to ExpenseClaim " . $claimTx->getExpenseClaim()?->getClaimCode() . PHP_EOL;

// 8. Transaction insert + update + rollback test (zero permanent rows left)
$db->beginTransaction();
$tempLine = new BudgetLineItem();
$tempLine->setEventBudgetId(1);
$tempLine->setCategoryName('Temporary Rollback Test Category');
$tempLine->setAllocatedAmount('123.45');
$tempLine->setSortOrder(99);
$tempId = $lineMapper->insert($tempLine);
assert($tempId > 0, 'Temporary insert failed');
$tempLine->setAllocatedAmount('200.00');
$lineMapper->update($tempLine);
$lineMapper->clearIdentityMap();
/** @var ?BudgetLineItem $reloaded */
$reloaded = $lineMapper->findById($tempId);
assert($reloaded !== null && $reloaded->getAllocatedAmount() === '200.00', 'Reloaded updated entity mismatch');
$db->rollBack();
$lineMapper->clearIdentityMap();
assert($lineMapper->findById($tempId) === null, 'Rolled-back entity should not exist');
echo "8. Transaction insert + update + rollback test: PASS (0 permanent test records retained)" . PHP_EOL;
