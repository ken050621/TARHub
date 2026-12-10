<?php

declare(strict_types=1);

/** Author: TARHub Team */

namespace Tests;

use App\DTO\Request\CreateEventRequestDTO;
use App\DTO\Request\CreateSocietyRequestDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Exception\WebException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProposalInputTest extends TestCase
{
    public function testSocietyProposalKeepsItsLocationAndCanBeResubmittedAfterReview(): void
    {
        $dto = CreateSocietyRequestDTO::fromPost([
            'name' => 'Robotics Society',
            'description' => 'Weekly robotics workshops.',
            'location' => '  TARUMT Penang Branch  ',
        ], 5);
        self::assertSame('TARUMT Penang Branch', $dto->location);

        $owner = new User('Student', 'student@student.tarc.edu.my', '25WMR01', 'unused');
        $society = new Society($owner, $dto->name, 'robotics', $dto->description, $dto->category, 'revision_requested');
        self::assertTrue($society->canEditProposal());
        $society->setStatus('rejected');
        self::assertTrue($society->canEditProposal());
        $society->setStatus('pending_approval');
        self::assertFalse($society->canEditProposal());
    }

    public function testOnlineEventIgnoresCampusVenue(): void
    {
        $dto = CreateEventRequestDTO::fromPost(self::eventForm(), 5, 8);

        self::assertNull($dto->venueId);
        self::assertSame('25.00', $dto->ticketPrice);
        self::assertSame('100.50', $dto->requestedBudget);
    }

    /** @param array<string, string> $overrides */
    #[DataProvider('invalidEventInputs')]
    public function testInvalidEventInputIsRejected(array $overrides): void
    {
        $this->expectException(WebException::class);
        CreateEventRequestDTO::fromPost(array_replace(self::eventForm(), $overrides), 5, 8);
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function invalidEventInputs(): iterable
    {
        yield 'invalid calendar date' => [['start_time' => '2027-02-30T09:00']];
        yield 'negative budget' => [['requested_budget' => '-1.00']];
        yield 'fractional cent' => [['ticket_price' => '10.001']];
        yield 'missing campus venue' => [['mode' => 'on-campus', 'venue_id' => '']];
    }

    /** @return array<string, string> */
    private static function eventForm(): array
    {
        return [
            'title' => 'Robotics Workshop',
            'description' => 'A session for new robotics members.',
            'mode' => 'online',
            'venue_id' => '9',
            'category_id' => '2',
            'start_time' => '2027-02-28T09:00',
            'end_time' => '2027-02-28T11:00',
            'ticket_price' => '25',
            'requested_budget' => '100.50',
        ];
    }
}
