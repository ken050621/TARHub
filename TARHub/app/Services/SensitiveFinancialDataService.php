<?php
/**
 * SensitiveFinancialDataService
 *
 * Applies AES-256-GCM encryption and UI masking to Sponsorship banking/liaison
 * fields and ExpenseClaim reimbursement payout accounts, enforcing strict
 * authorization before decryption and never logging plaintext secrets.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Services;

use App\Entities\ExpenseClaim;
use App\Entities\Sponsorship;
use App\Security\AesGcmEncryptionService;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use App\Security\SocietyContextResolver;
use DomainException;
use InvalidArgumentException;
use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class SensitiveFinancialDataService
{
    private AesGcmEncryptionService $crypto;
    private AuthorizationService $auth;
    private SocietyContextResolver $societyResolver;

    public function __construct(
        ?AesGcmEncryptionService $crypto = null,
        ?AuthorizationService $auth = null,
        ?SocietyContextResolver $societyResolver = null
    ) {
        $this->crypto = $crypto ?? new AesGcmEncryptionService();
        $this->auth = $auth ?? new AuthorizationService();
        $this->societyResolver = $societyResolver ?? new SocietyContextResolver();
    }

    /**
     * Encrypt sponsor liaison & bank details into Sponsorship GCM columns while
     * storing masked labels only in plaintext columns for standard views.
     * Supports partial updates (preserving existing encrypted keys) and explicit
     * clearing via `$clearFields` (`liaison_email`, `liaison_phone`, `bank_name`, `bank_account_number`).
     *
     * @param array<int|string, string|bool> $clearFields
     */
    public function protectSponsorship(
        Sponsorship $sponsorship,
        ?string $liaisonEmail,
        ?string $liaisonPhone,
        ?string $bankName,
        ?string $bankAccountNumber,
        ?AuthenticatedUser $actor = null,
        array $clearFields = []
    ): void {
        $societyId = $this->societyResolver->resolveExternalSocietyIdForSponsorship($sponsorship);
        $this->auth->requireCanProtectSponsorship($societyId, $actor);

        $clearMap = $this->normalizeClearFieldMap($clearFields);

        $cleanEmail = $liaisonEmail !== null && trim($liaisonEmail) !== '' ? trim($liaisonEmail) : null;
        $cleanPhone = $liaisonPhone !== null && trim($liaisonPhone) !== '' ? trim($liaisonPhone) : null;
        $cleanBank = $bankName !== null && trim($bankName) !== '' ? trim($bankName) : null;
        $cleanAcct = $bankAccountNumber !== null && trim($bankAccountNumber) !== '' ? trim($bankAccountNumber) : null;

        if (($clearMap['liaison_email'] && $cleanEmail !== null)
            || ($clearMap['liaison_phone'] && $cleanPhone !== null)
            || ($clearMap['bank_name'] && $cleanBank !== null)
            || ($clearMap['bank_account_number'] && $cleanAcct !== null)
        ) {
            throw new InvalidArgumentException('Cannot both update and clear the same sponsorship field in one request.');
        }

        $payload = [];
        if ($sponsorship->isPersisted() && $sponsorship->hasEncryptedPayload()) {
            $payload = $this->decryptSponsorshipSensitiveData($sponsorship, $actor);
        }

        if ($clearMap['liaison_email']) {
            unset($payload['liaison_email']);
            $sponsorship->setLiaisonEmailMasked(null);
        } elseif ($cleanEmail !== null) {
            $payload['liaison_email'] = $cleanEmail;
            $sponsorship->setLiaisonEmailMasked($this->maskEmail($cleanEmail));
        }

        if ($clearMap['liaison_phone']) {
            unset($payload['liaison_phone']);
        } elseif ($cleanPhone !== null) {
            $payload['liaison_phone'] = $cleanPhone;
        }

        if ($clearMap['bank_name']) {
            $sponsorship->setBankName(null);
        } elseif ($cleanBank !== null) {
            $sponsorship->setBankName($cleanBank);
        }

        if ($clearMap['bank_account_number']) {
            unset($payload['bank_account_number']);
            $sponsorship->setBankAccountMasked(null);
        } elseif ($cleanAcct !== null) {
            $payload['bank_account_number'] = $cleanAcct;
            $sponsorship->setBankAccountMasked($this->maskAccountNumber($cleanAcct));
        }

        if ($payload === []) {
            if ($sponsorship->isPersisted()) {
                // All encrypted keys cleared; remove stale ciphertext, IV, and tag cleanly
                $sponsorship->setSensitivePayloadCiphertext(null);
                $sponsorship->setSensitivePayloadIv(null);
                $sponsorship->setSensitivePayloadTag(null);
                return;
            }
            throw new InvalidArgumentException('At least one sensitive sponsorship contact or banking field is required.');
        }

        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $encrypted = $this->crypto->encrypt($json, $this->buildSponsorshipAad($sponsorship));

        $sponsorship->setSensitivePayloadCiphertext($encrypted['ciphertext']);
        $sponsorship->setSensitivePayloadIv($encrypted['iv']);
        $sponsorship->setSensitivePayloadTag($encrypted['tag']);
        $sponsorship->setKeyVersion($encrypted['key_version']);
    }

    /**
     * Authorize actor and decrypt protected sponsorship banking/contact payload.
     *
     * @return array{liaison_email?: string, liaison_phone?: string, bank_account_number?: string}
     */
    public function decryptSponsorshipSensitiveData(Sponsorship $sponsorship, ?AuthenticatedUser $actor = null): array
    {
        $societyId = $this->societyResolver->resolveExternalSocietyIdForSponsorship($sponsorship);
        $this->auth->requireSensitiveFinancialDataAccess($societyId, $actor);

        if (!$sponsorship->hasEncryptedPayload()) {
            return [];
        }

        $plaintext = $this->crypto->decrypt(
            (string) $sponsorship->getSensitivePayloadCiphertext(),
            (string) $sponsorship->getSensitivePayloadIv(),
            (string) $sponsorship->getSensitivePayloadTag(),
            $this->buildSponsorshipAad($sponsorship),
            $sponsorship->getKeyVersion()
        );

        $decoded = json_decode($plaintext, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new RuntimeException('Decrypted sponsorship payload has invalid structure.');
        }

        return $decoded;
    }

    /**
     * Encrypt claimant reimbursement account number and keep only masked digits in normal fields.
     */
    public function protectClaimPayoutAccount(
        ExpenseClaim $claim,
        string $bankName,
        string $accountNumber,
        ?AuthenticatedUser $actor = null
    ): void {
        $societyId = $this->societyResolver->resolveExternalSocietyIdForClaim($claim);
        $this->auth->requireCanProtectClaimPayout($claim, $societyId, $actor);

        if (!$claim->isPendingReview()) {
            throw new DomainException('Payout banking details cannot be altered once a claim is approved or closed.');
        }

        $cleanBank = trim($bankName);
        $cleanAcct = trim($accountNumber);
        if ($cleanBank === '' || $cleanAcct === '') {
            throw new InvalidArgumentException('Payout bank name and account number are required.');
        }

        $claim->setPayoutBankName($cleanBank);
        $claim->setPayoutAccountMasked($this->maskAccountNumber($cleanAcct));

        $encrypted = $this->crypto->encrypt($cleanAcct, $this->buildClaimAad($claim));
        $claim->setPayoutAccountCiphertext($encrypted['ciphertext']);
        $claim->setPayoutAccountIv($encrypted['iv']);
        $claim->setPayoutAccountTag($encrypted['tag']);
        $claim->setKeyVersion($encrypted['key_version']);
    }

    public function decryptClaimPayoutAccount(ExpenseClaim $claim, ?AuthenticatedUser $actor = null): ?string
    {
        $societyId = $this->societyResolver->resolveExternalSocietyIdForClaim($claim);
        $this->auth->requireSensitiveFinancialDataAccess($societyId, $actor);

        if (!$claim->hasEncryptedPayout()) {
            return null;
        }

        return $this->crypto->decrypt(
            (string) $claim->getPayoutAccountCiphertext(),
            (string) $claim->getPayoutAccountIv(),
            (string) $claim->getPayoutAccountTag(),
            $this->buildClaimAad($claim),
            $claim->getKeyVersion()
        );
    }

    public function maskAccountNumber(string $accountNumber): string
    {
        $compact = preg_replace('/[\s\-]+/', '', trim($accountNumber)) ?? '';
        if ($compact === '' || strlen($compact) <= 6) {
            return '****';
        }
        return '**** ' . substr($compact, -4);
    }

    public function maskEmail(string $email): string
    {
        $trimmed = trim($email);
        $atPos = strrpos($trimmed, '@');
        if ($atPos === false || $atPos < 1) {
            return '***';
        }
        $local = substr($trimmed, 0, $atPos);
        $domain = substr($trimmed, $atPos + 1);
        return substr($local, 0, 1) . '***@' . $domain;
    }

    /**
     * @param array<int|string, string|bool> $clearFields
     * @return array{liaison_email: bool, liaison_phone: bool, bank_name: bool, bank_account_number: bool}
     */
    private function normalizeClearFieldMap(array $clearFields): array
    {
        $map = [
            'liaison_email'       => false,
            'liaison_phone'       => false,
            'bank_name'           => false,
            'bank_account_number' => false,
        ];

        foreach ($clearFields as $k => $v) {
            if (is_int($k) && is_string($v) && array_key_exists($v, $map)) {
                $map[$v] = true;
            } elseif (is_string($k) && array_key_exists($k, $map)) {
                $map[$k] = (bool) $v;
            }
        }

        return $map;
    }

    private function buildSponsorshipAad(Sponsorship $sponsorship): string
    {
        $code = $sponsorship->getSponsorCode();
        if ($code === '') {
            throw new InvalidArgumentException('Sponsor code must be set before encrypting or decrypting sensitive payload.');
        }
        return 'sponsorship:' . $code;
    }

    private function buildClaimAad(ExpenseClaim $claim): string
    {
        $code = $claim->getClaimCode();
        if ($code === '') {
            throw new InvalidArgumentException('Claim code must be set before encrypting or decrypting payout account.');
        }
        return 'expense_claim:' . $code;
    }
}
