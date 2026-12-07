<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

define('TARHUB_ROOT', dirname(__DIR__));
require_once TARHUB_ROOT . '/core/Autoloader.php';
Core\Autoloader::register();

use App\Entities\EventProposal;
use App\Entities\SocietyAccount;
use App\Integrations\FinancialClearanceApiClient;
use App\Integrations\FinancialClearanceApiException;
use App\Security\AuthenticatedUser;
use App\Services\EventApprovalChain;
use App\Services\FinanceApprovalHandler;
use App\Services\SocietyAdvisorApprovalHandler;
use App\Services\StudentAffairsApprovalHandler;

function assertClearanceClient(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectClearanceFailure(callable $callback, string $failureType): void
{
    try {
        $callback();
    } catch (FinancialClearanceApiException $e) {
        assertClearanceClient(
            $e->getFailureType() === $failureType,
            'Expected failure type ' . $failureType . ', received ' . $e->getFailureType() . '.'
        );
        return;
    }
    throw new RuntimeException('Expected Financial Clearance API failure: ' . $failureType);
}

$config = [
    'clearance_api_base_url' => 'https://finance.example.test/root/',
    'clearance_api_token' => 'test-only-token',
    'clearance_api_timeout_seconds' => 3,
];
$payload = [
    'request_id' => 'M2-12-ABCDEF0123456789',
    'request_timestamp' => '2026-12-07 12:00:00',
    'caller_module' => 'module2',
    'external_society_id' => 7,
    'external_event_id' => 12,
    'requested_amount' => '125.00',
];
$transport = static function (string $url, array $headers, string $body, int $timeout) use ($payload): array {
    assertClearanceClient(
        $url === 'https://finance.example.test/root/api/v1/financial-clearance',
        'Client did not call the Module 5 financial-clearance route.'
    );
    assertClearanceClient($timeout === 3, 'Configured request timeout was not used.');
    assertClearanceClient(
        in_array('X-TARHUB-SERVICE-TOKEN: test-only-token', $headers, true),
        'Module 5 service-token header was not sent.'
    );
    assertClearanceClient(
        json_decode($body, true, 512, JSON_THROW_ON_ERROR) === $payload,
        'Financial Clearance request payload did not match the REST contract.'
    );
    return [
        'status' => 200,
        'body' => json_encode([
            'decision_status' => 'approved',
            'response_timestamp' => '2026-12-07 12:00:01',
        ], JSON_THROW_ON_ERROR),
    ];
};
$client = new FinancialClearanceApiClient($config, $transport);
$response = $client->evaluateClearance($payload);
assertClearanceClient($response['decision_status'] === 'approved', 'Valid API approval was not returned.');
assertClearanceClient($response['http_status'] === 200, 'HTTP status was not preserved.');

$declinedClient = new FinancialClearanceApiClient(
    $config,
    static fn (): array => [
        'status' => 409,
        'body' => '{"decision_status":"insufficient_funds","response_timestamp":"2026-12-07 12:00:01"}',
    ]
);
$decline = $declinedClient->evaluateClearance($payload);
assertClearanceClient($decline['decision_status'] === 'insufficient_funds', 'HTTP 409 was not reported as a clearance decline.');

expectClearanceFailure(
    static fn () => (new FinancialClearanceApiClient($config, static fn (): array => ['status' => 200, 'body' => '{']))
        ->evaluateClearance($payload),
    'invalid_json'
);
expectClearanceFailure(
    static fn () => (new FinancialClearanceApiClient($config, static fn (): array => [
        'status' => 503,
        'body' => '{"status":"error","message":"Unavailable"}',
    ]))->evaluateClearance($payload),
    'http_status'
);
expectClearanceFailure(
    static fn () => (new FinancialClearanceApiClient($config, static function (): array {
        throw new RuntimeException('simulated network failure');
    }))->evaluateClearance($payload),
    'network'
);
expectClearanceFailure(
    static fn () => (new FinancialClearanceApiClient([]))->evaluateClearance($payload),
    'configuration'
);

$account = new SocietyAccount();
$account->setId(1);
$account->setExternalSocietyId(7);
$proposal = new EventProposal();
$proposal->setId(12);
$proposal->setProposerUserId(100);
$proposal->setSocietyAccount($account);
$proposal->setRequestedAmount('125.00');
$proposal->setStatus(EventProposal::STAGE_FINANCE);
$financeActor = new AuthenticatedUser(101, AuthenticatedUser::ROLE_TREASURER, 'Treasurer', 7);
$unavailableClient = new FinancialClearanceApiClient(
    $config,
    static fn (): array => [
        'status' => 503,
        'body' => '{"status":"error","message":"Unavailable"}',
    ]
);
$chain = new EventApprovalChain(
    new SocietyAdvisorApprovalHandler(),
    new FinanceApprovalHandler($unavailableClient),
    new StudentAffairsApprovalHandler()
);
$chain->review($proposal, $financeActor, 'approved', null);
assertClearanceClient(
    $proposal->getStatus() === EventProposal::STAGE_FINANCE
        && $proposal->getClearanceDecision() === 'service_unavailable',
    'A failed Module 5 request advanced the proposal or was not recorded as unavailable.'
);

echo "Module 2 Financial Clearance HTTP client checks passed.\n";
