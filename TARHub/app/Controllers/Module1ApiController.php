<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */

/**
 * Description of Module1ApiController
 *
 * @author Loh Sin Yung
 */
declare(strict_types=1);

namespace app\Controllers;

use App\Services\CommitteeService;
use Core\BaseController;
use Core\Database;
use Throwable;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class Module1ApiController extends BaseController {

    private CommitteeService $committeeService;

    public function __construct(Database $db) {
        $this->committeeService = new CommitteeService($db);
    }

    /**
     * Endpoint: /api/v1/committee/verify
     * Request Parameters: requestID (Mandatory), userId (Mandatory), societyId (Mandatory), requiredRole (Optional), timeStamp (Mandatory)
     * Response Parameters: status (S/F/E), isAuthorized, committeeRole, societyStatus, permissions, timeStamp
     */
    public function verifyCommitteeMember(): void {
        try {
            $input = array_merge($_GET, $this->getRequestData());

            $requestId = trim((string) ($input['requestID'] ?? ''));
            $reqTime = trim((string) ($input['timeStamp'] ?? ''));
            $userId = (int) ($input['userId'] ?? 0);
            $societyId = (int) ($input['societyId'] ?? 0);
            $requiredRole = isset($input['requiredRole']) ? trim((string) $input['requiredRole']) : null;

            if ($requestId === '' || $reqTime === '' || $userId <= 0 || $societyId <= 0) {
                $this->json([
                    'status' => 'E',
                    'message' => 'Missing mandatory IFA parameters: requestID, userId, societyId, and timeStamp are required.',
                    'timeStamp' => date('Y-m-d H:i:s'),
                        ], 400);
                return;
            }

            $result = $this->committeeService->verifyCommitteeAuthority($userId, $societyId, $requiredRole);

            $this->json([
                'status' => $result['isAuthorized'] ? 'S' : 'F',
                'requestID' => $requestId,
                'userId' => $userId,
                'societyId' => $societyId,
                'isAuthorized' => $result['isAuthorized'],
                'committeeRole' => $result['committeeRole'],
                'societyStatus' => $result['societyStatus'],
                'permissions' => $result['permissions'],
                'timeStamp' => date('Y-m-d H:i:s'),
                    ], 200);
        } catch (Throwable $e) {
            $this->json([
                'status' => 'E',
                'message' => 'Internal error processing verification request.',
                'timeStamp' => date('Y-m-d H:i:s'),
                    ], 500);
        }
    }
}
