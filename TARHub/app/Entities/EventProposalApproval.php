<?php
declare(strict_types=1);

namespace App\Entities;

use Core\BaseEntity;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class EventProposalApproval extends BaseEntity
{
    private int $eventProposalId = 0;
    private ?EventProposal $eventProposal = null;
    private string $step = '';
    private string $decision = '';
    private int $actorUserId = 0;
    private string $actorRole = '';
    private ?string $remarks = null;
    private string $decidedAt = '';

    public function getEventProposalId(): int { return $this->eventProposalId; }
    public function setEventProposalId(int $value): void { $this->eventProposalId = $value; }
    public function getEventProposal(): ?EventProposal { return $this->eventProposal; }
    public function setEventProposal(?EventProposal $value): void
    {
        $this->eventProposal = $value;
        if ($value?->getId() !== null) {
            $this->eventProposalId = $value->getId();
        }
    }
    public function getStep(): string { return $this->step; }
    public function setStep(string $value): void { $this->step = $value; }
    public function getDecision(): string { return $this->decision; }
    public function setDecision(string $value): void { $this->decision = $value; }
    public function getActorUserId(): int { return $this->actorUserId; }
    public function setActorUserId(int $value): void { $this->actorUserId = $value; }
    public function getActorRole(): string { return $this->actorRole; }
    public function setActorRole(string $value): void { $this->actorRole = $value; }
    public function getRemarks(): ?string { return $this->remarks; }
    public function setRemarks(?string $value): void { $this->remarks = $value; }
    public function getDecidedAt(): string { return $this->decidedAt; }
    public function setDecidedAt(string $value): void { $this->decidedAt = $value; }
}
