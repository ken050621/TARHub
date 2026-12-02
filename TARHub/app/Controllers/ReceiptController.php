<?php
/**
 * ReceiptController
 *
 * Authenticated, ID-based controller for safe receipt viewing/downloading
 * (`GET /receipts/{id}`). Enforces RBAC + claim ownership checks, handles
 * demo placeholder rows without disk I/O, and never reveals server paths or
 * internal randomized filenames.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Mappers\ClaimReceiptMapper;
use App\Mappers\ExpenseClaimMapper;
use App\Security\AuthenticationException;
use App\Security\AuthorizationException;
use App\Security\AuthorizationService;
use App\Security\SocietyContextResolver;
use App\Services\ReceiptStorageService;
use Core\BaseController;
use Core\Database;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ReceiptController extends BaseController
{
    private ClaimReceiptMapper $receiptMapper;
    private ExpenseClaimMapper $claimMapper;
    private AuthorizationService $auth;
    private ReceiptStorageService $receiptStorage;

    public function __construct(
        Database $db,
        ?AuthorizationService $auth = null,
        ?ReceiptStorageService $receiptStorage = null,
        ?ClaimReceiptMapper $receiptMapper = null,
        ?ExpenseClaimMapper $claimMapper = null,
        ?SocietyContextResolver $societyResolver = null
    ) {
        $this->receiptMapper = $receiptMapper ?? new ClaimReceiptMapper($db);
        $this->claimMapper = $claimMapper ?? new ExpenseClaimMapper($db);
        $this->auth = $auth ?? new AuthorizationService();
        $resolver = $societyResolver ?? SocietyContextResolver::fromDatabase($db);
        $this->receiptStorage = $receiptStorage ?? new ReceiptStorageService($this->receiptMapper, $this->auth, null, $resolver);
    }

    /**
     * Handle authenticated receipt access via GET /receipts/{id}.
     *
     * @param array<string, mixed> $params
     * @param bool $emitBinary Whether to emit raw bytes (disable in CLI tests if only probing response/status).
     */
    public function show(array $params = [], bool $emitBinary = true): void
    {
        try {
            $actor = $this->auth->requireAuthenticated();

            $receiptId = isset($params['id']) && ctype_digit((string) $params['id']) ? (int) $params['id'] : 0;
            if ($receiptId <= 0) {
                $this->json(['status' => 'error', 'message' => 'Invalid receipt identifier.'], 400);
                return;
            }

            /** @var ?\App\Entities\ClaimReceipt $receipt */
            $receipt = $this->receiptMapper->findById($receiptId);
            if ($receipt === null) {
                $this->json(['status' => 'error', 'message' => 'Receipt record not found.'], 404);
                return;
            }

            /** @var ?\App\Entities\ExpenseClaim $claim */
            $claim = $this->claimMapper->findById($receipt->getExpenseClaimId());
            if ($claim === null) {
                $this->json(['status' => 'error', 'message' => 'Associated expense claim not found.'], 404);
                return;
            }

            $resolved = $this->receiptStorage->streamAuthorizedReceipt($receipt, $claim, $actor, $emitBinary);

            if (!$resolved['available']) {
                if ($resolved['reason'] === 'demo_placeholder') {
                    $this->json([
                        'status'            => 'demo_placeholder',
                        'receipt_id'        => $receipt->getId(),
                        'original_filename' => $receipt->getOriginalFilename(),
                        'mime_type'         => $receipt->getMimeType(),
                        'message'           => 'Metadata-only demonstration receipt; no physical file is stored on disk.',
                    ], 200);
                    return;
                }

                $this->json(['status' => 'error', 'message' => 'Receipt file is unavailable.'], 404);
                return;
            }
        } catch (AuthenticationException) {
            $this->json(['status' => 'error', 'message' => 'Authentication is required to access receipts.'], 401);
        } catch (AuthorizationException $e) {
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 403);
        }
    }
}
