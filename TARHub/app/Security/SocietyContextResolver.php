<?php
/**
 * SocietyContextResolver
 *
 * Shared fail-closed helper resolving a record's owning external society ID
 * (`society_accounts.external_society_id`) from hydrated entity graphs or
 * existing Data Mappers without duplicating lookup logic across services.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Security;

use App\Entities\ExpenseClaim;
use App\Entities\Sponsorship;
use App\Mappers\EventBudgetMapper;
use App\Mappers\SocietyAccountMapper;
use Core\Database;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class SocietyContextResolver
{
    private ?EventBudgetMapper $budgetMapper;
    private ?SocietyAccountMapper $accountMapper;

    public function __construct(
        ?EventBudgetMapper $budgetMapper = null,
        ?SocietyAccountMapper $accountMapper = null
    ) {
        $this->budgetMapper = $budgetMapper;
        $this->accountMapper = $accountMapper;
    }

    public static function fromDatabase(Database $db): self
    {
        return new self(
            new EventBudgetMapper($db),
            new SocietyAccountMapper($db)
        );
    }

    public function resolveExternalSocietyIdForClaim(ExpenseClaim $claim): ?int
    {
        $budget = $claim->getEventBudget();
        if ($budget === null && $this->budgetMapper !== null && $claim->getEventBudgetId() > 0) {
            /** @var ?\App\Entities\EventBudget $loadedBudget */
            $loadedBudget = $this->budgetMapper->findById($claim->getEventBudgetId());
            $budget = $loadedBudget;
        }

        if ($budget === null) {
            return null;
        }

        $account = $budget->getSocietyAccount();
        if ($account === null && $this->accountMapper !== null && $budget->getSocietyAccountId() > 0) {
            /** @var ?\App\Entities\SocietyAccount $loadedAccount */
            $loadedAccount = $this->accountMapper->findById($budget->getSocietyAccountId());
            $account = $loadedAccount;
        }

        if ($account === null || $account->getExternalSocietyId() <= 0) {
            return null;
        }

        return $account->getExternalSocietyId();
    }

    public function resolveExternalSocietyIdForSponsorship(Sponsorship $sponsorship): ?int
    {
        $account = $sponsorship->getSocietyAccount();
        if ($account === null && $this->accountMapper !== null && $sponsorship->getSocietyAccountId() > 0) {
            /** @var ?\App\Entities\SocietyAccount $loadedAccount */
            $loadedAccount = $this->accountMapper->findById($sponsorship->getSocietyAccountId());
            $account = $loadedAccount;
        }

        if ($account === null || $account->getExternalSocietyId() <= 0) {
            return null;
        }

        return $account->getExternalSocietyId();
    }
}
