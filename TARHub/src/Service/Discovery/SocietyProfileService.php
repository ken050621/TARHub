<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1/2 - Society Detail Profile & Unified Ratings Service)
 */

namespace App\Service\Discovery;

use App\Core\Clock;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Discovery\Bookmark;
use App\Entity\Discovery\EventReview;
use App\Entity\Discovery\SocietyBookmark;
use App\Entity\Discovery\SocietyPhoto;
use App\Entity\Discovery\SocietyReview;
use App\Entity\Proposal\Event;
use App\Exception\WebException;
use App\Repository\EventRepository;
use App\Repository\SocietyMembershipRepository;
use App\Repository\SocietyRepository;
use App\Security\CoverPhoto;
use App\Service\Auth\SocietyService;
use Doctrine\ORM\EntityManagerInterface;

final readonly class SocietyProfileService
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * @param array{id: int, name: string, email: string, student_id: string, account_role: string}|null $authUser
     * @return array<string, mixed>
     */
    public function buildDetailContext(Society $society, ?array $authUser, string $section): array
    {
        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        $members = $memRepo->findActiveBySociety($society);
        $organizers = array_values(array_filter(
            $members,
            static fn (SocietyMembership $m): bool => $m->isOrganizer()
        ));

        $myMembership = $authUser !== null
            ? $memRepo->findForUserAndSociety($authUser['id'], (int) $society->getId())
            : null;
        $canSeeMembersOnly = $myMembership?->getStatus() === 'active' || ($authUser['account_role'] ?? '') === 'admin';

        /** @var EventRepository $eventRepo */
        $eventRepo = $this->em->getRepository(Event::class);
        $now = Clock::now();
        $upcoming = $eventRepo->findUpcomingVisibleBySociety($society, $now, $canSeeMembersOnly, false);
        $past = $eventRepo->findUpcomingVisibleBySociety($society, $now, $canSeeMembersOnly, true);

        $isSaved = false;
        $savedEventIds = [];
        $myReview = null;
        if ($authUser !== null) {
            $isSaved = $this->em->getRepository(SocietyBookmark::class)->findOneBy([
                'user' => $authUser['id'], 'society' => $society,
            ]) !== null;
            /** @var list<Bookmark> $bms */
            $bms = $this->em->getRepository(Bookmark::class)->findBy(['user' => $authUser['id']]);
            $savedEventIds = array_map(static fn (Bookmark $b): int => (int) $b->getEvent()->getId(), $bms);
            $myReview = $this->em->getRepository(SocietyReview::class)->findOneBy([
                'society' => $society, 'reviewer' => $authUser['id'],
            ]);
        }

        $reviews = $this->loadUnifiedReviews($society, $canSeeMembersOnly);
        $ratingStats = $this->computeRatingStats($reviews);

        return [
            'pageTitle'     => $society->getName() . ' — TARHub',
            'society'       => $society,
            'members'       => $members,
            'organizers'    => $organizers,
            'events'        => $upcoming,
            'pastEvents'    => $past,
            'upcomingCards' => array_map([$this, 'toEventCard'], $upcoming),
            'pastCards'     => array_map([$this, 'toEventCard'], $past),
            'myMembership'  => $myMembership,
            'section'       => $section === 'discussions' ? 'ratings' : $section,
            'reviews'       => $reviews,
            'ratingStats'   => $ratingStats,
            'myReview'      => $myReview,
            'isSaved'       => $isSaved,
            'savedEventIds' => $savedEventIds,
            'photos'        => $this->collectPhotos($society, $upcoming, $past),
        ];
    }

    public function upsertReview(int $userId, int $societyId, int $rating, string $comment): bool
    {
        $society = $this->requireApprovedSociety($societyId);
        $cleanComment = trim($comment);
        if ($rating < 1 || $rating > 5) {
            throw WebException::badRequest('Please select a star rating between 1 and 5.');
        }
        if (mb_strlen($cleanComment) < 5 || mb_strlen($cleanComment) > 1000) {
            throw WebException::badRequest('Review comment must be between 5 and 1000 characters.');
        }

        /** @var SocietyReview|null $existing */
        $existing = $this->em->getRepository(SocietyReview::class)->findOneBy([
            'society' => $society, 'reviewer' => $userId,
        ]);
        if ($existing !== null) {
            $existing->update($rating, $cleanComment);
            $this->em->flush();
            return false;
        }

        /** @var User $user */
        $user = $this->em->getReference(User::class, $userId);
        $this->em->persist(new SocietyReview($society, $user, $rating, $cleanComment));
        $this->em->flush();
        return true;
    }

    public function deleteReview(int $userId, bool $isAdmin, int $societyId, int $reviewId): void
    {
        /** @var SocietyReview|null $review */
        $review = $this->em->find(SocietyReview::class, $reviewId);
        if ($review === null || (int) $review->getSociety()->getId() !== $societyId) {
            throw WebException::notFound('Review not found.');
        }
        if (!$isAdmin && (int) $review->getReviewer()->getId() !== $userId) {
            throw WebException::forbidden('You can only delete your own review.');
        }
        $this->em->remove($review);
        $this->em->flush();
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed>|null $photo
     */
    public function updateApprovedProfile(int $userId, int $societyId, array $post, ?array $photo = null): Society
    {
        $membership = (new SocietyService($this->em))->assertOrganizer($userId, $societyId);
        $society = $membership->getSociety();

        $name = trim((string) ($post['name'] ?? ''));
        $category = trim((string) ($post['category'] ?? ''));
        $location = trim((string) ($post['location'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));

        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            throw WebException::badRequest('Society name must be between 3 and 120 characters.');
        }
        if (mb_strlen($category) < 2 || mb_strlen($category) > 80) {
            throw WebException::badRequest('Category must be between 2 and 80 characters.');
        }
        if ($location === '' || mb_strlen($location) > 180) {
            throw WebException::badRequest('Please enter a valid campus or location (up to 180 characters).');
        }
        if (mb_strlen($description) < 15) {
            throw WebException::badRequest('Description must be at least 15 characters.');
        }

        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        /** @var SocietyRepository $socRepo */
        $socRepo = $this->em->getRepository(Society::class);
        $existing = $slug !== '' ? $socRepo->findBySlug($slug) : null;
        if ($existing !== null && (int) $existing->getId() !== (int) $society->getId()) {
            throw WebException::conflict('Another society already uses this name.');
        }

        $cover = CoverPhoto::store($photo);
        if ($cover !== null) {
            $society->setCoverUrl($cover);
        }
        $society->setName($name);
        if ($slug !== '') {
            $society->setSlug($slug);
        }
        $society->setCategory($category);
        $society->setLocation($location);
        $society->setDescription($description);
        $this->em->flush();
        return $society;
    }

    /**
     * @return list<SocietyPhoto>
     */
    public function getAlbumPhotos(Society $society): array
    {
        /** @var list<SocietyPhoto> $list */
        $list = $this->em->getRepository(SocietyPhoto::class)->findBy(
            ['society' => $society],
            ['createdAt' => 'DESC', 'id' => 'DESC']
        );
        return $list;
    }

    /**
     * @param array<string, mixed>|null $files
     */
    public function uploadAlbumPhotos(int $userId, int $societyId, ?array $files, string $albumTitle, string $caption): int
    {
        $membership = (new SocietyService($this->em))->assertOrganizer($userId, $societyId);
        $batch = $this->normalizeFileBatch($files);
        if ($batch === []) {
            throw WebException::badRequest('Please select, drop, or paste at least one JPEG or PNG photo (up to 2 MB each).');
        }
        if (count($batch) > 12) {
            throw WebException::badRequest('You can upload up to 12 photos at a time.');
        }

        /** @var User $user */
        $user = $this->em->getReference(User::class, $userId);
        $soc = $membership->getSociety();
        $cleanAlbum = mb_substr($albumTitle, 0, 120);
        $cleanCaption = mb_substr($caption, 0, 240);
        $saved = 0;

        foreach ($batch as $single) {
            $url = CoverPhoto::store($single);
            if ($url !== null) {
                $this->em->persist(new SocietyPhoto($soc, $user, $url, $cleanAlbum, $cleanCaption));
                $saved++;
            }
        }
        if ($saved === 0) {
            throw WebException::badRequest('No valid JPEG or PNG photos were uploaded.');
        }
        $this->em->flush();
        return $saved;
    }

    /**
     * @param array<string, mixed>|null $files
     * @return list<array<string, mixed>>
     */
    private function normalizeFileBatch(?array $files): array
    {
        if ($files === null || !isset($files['name'])) return [];
        if (!is_array($files['name'])) {
            return ((int) ($files['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) ? [] : [$files];
        }
        $out = [];
        foreach ($files['name'] as $i => $name) {
            if ((int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $out[] = ['name' => $name, 'type' => $files['type'][$i] ?? '', 'tmp_name' => $files['tmp_name'][$i] ?? '', 'error' => $files['error'][$i] ?? 4, 'size' => $files['size'][$i] ?? 0];
        }
        return $out;
    }

    public function deleteAlbumPhoto(int $userId, int $societyId, int $photoId): void
    {
        (new SocietyService($this->em))->assertOrganizer($userId, $societyId);
        /** @var SocietyPhoto|null $photo */
        $photo = $this->em->find(SocietyPhoto::class, $photoId);
        if ($photo === null || (int) $photo->getSociety()->getId() !== $societyId) {
            throw WebException::notFound('Photo not found.');
        }
        $this->em->remove($photo);
        $this->em->flush();
    }

    private function requireApprovedSociety(int $societyId): Society
    {
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $societyId);
        if ($society === null || $society->getStatus() !== 'approved') {
            throw WebException::notFound('Approved society not found.');
        }
        return $society;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadUnifiedReviews(Society $society, bool $canSeeMembersOnly): array
    {
        $items = [];
        /** @var list<SocietyReview> $socReviews */
        $socReviews = $this->em->getRepository(SocietyReview::class)->findBy(['society' => $society], ['updatedAt' => 'DESC', 'id' => 'DESC']);
        foreach ($socReviews as $r) {
            $items[] = ['id' => (int) $r->getId(), 'source' => 'society', 'reviewerId' => (int) $r->getReviewer()->getId(), 'reviewerName' => $r->getReviewer()->getName(), 'rating' => $r->getRating(), 'comment' => $r->getComment(), 'eventId' => null, 'eventTitle' => null, 'timestamp' => $r->getUpdatedAt()->getTimestamp(), 'dateLabel' => $r->getUpdatedAt()->format('j M Y')];
        }

        $qb = $this->em->createQueryBuilder()->select('r', 'ev', 'u')->from(EventReview::class, 'r')
            ->join('r.event', 'ev')->join('r.reviewer', 'u')
            ->where('ev.society = :society')->andWhere("ev.status = 'published'")->setParameter('society', $society);
        if (!$canSeeMembersOnly) {
            $qb->andWhere("ev.accessPolicy = 'public'");
        }
        /** @var list<EventReview> $evReviews */
        $evReviews = $qb->orderBy('r.createdAt', 'DESC')->getQuery()->getResult();
        foreach ($evReviews as $r) {
            $items[] = ['id' => (int) $r->getId(), 'source' => 'event', 'reviewerId' => (int) $r->getReviewer()->getId(), 'reviewerName' => $r->getReviewer()->getName(), 'rating' => $r->getRating(), 'comment' => $r->getComment(), 'eventId' => (int) $r->getEvent()->getId(), 'eventTitle' => $r->getEvent()->getTitle(), 'timestamp' => $r->getCreatedAt()->getTimestamp(), 'dateLabel' => $r->getCreatedAt()->format('j M Y')];
        }

        usort($items, static fn (array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);
        return $items;
    }

    /**
     * @param list<array<string, mixed>> $reviews
     * @return array{total: int, average: float, breakdown: array<int, int>}
     */
    private function computeRatingStats(array $reviews): array
    {
        $breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $sum = 0;
        foreach ($reviews as $r) {
            $score = (int) $r['rating'];
            if (isset($breakdown[$score])) {
                $breakdown[$score]++;
            }
            $sum += $score;
        }
        $total = count($reviews);
        return [
            'total'     => $total,
            'average'   => $total > 0 ? round($sum / $total, 1) : 0.0,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toEventCard(Event $ev): array
    {
        return [
            'id'           => (int) $ev->getId(),
            'title'        => $ev->getTitle(),
            'category'     => $ev->getCategory()->getName(),
            'mode'         => $ev->getMode(),
            'accessPolicy' => $ev->getAccessPolicy(),
            'startTime'    => $ev->getStartTime()->format('Y-m-d H:i'),
            'societyName'  => $ev->getSociety()->getName(),
            'venueName'    => $ev->getVenueName(),
            'ticketPrice'  => $ev->getTicketPrice(),
            'capacity'     => $ev->getCapacity(),
            'coverUrl'     => $ev->getCoverUrl(),
        ];
    }

    /**
     * @param list<Event> $upcoming
     * @param list<Event> $past
     * @return list<array{url: string, title: string, meta: string}>
     */
    private function collectPhotos(Society $society, array $upcoming, array $past): array
    {
        $photos = [];
        $seen = [];
        foreach ($this->getAlbumPhotos($society) as $p) {
            $url = $p->getImageUrl();
            if (!isset($seen[$url])) {
                $seen[$url] = true;
                $photos[] = [
                    'url'   => $url,
                    'title' => $p->getCaption() !== '' ? $p->getCaption() : $p->getAlbumTitle(),
                    'meta'  => $p->getAlbumTitle() . ' · ' . $p->getCreatedAt()->format('j M Y'),
                ];
            }
        }
        if ($society->getCoverUrl() && !isset($seen[$society->getCoverUrl()])) {
            $url = $society->getCoverUrl();
            $seen[$url] = true;
            $photos[] = ['url' => $url, 'title' => $society->getName(), 'meta' => 'Society Cover'];
        }
        foreach (array_merge($upcoming, $past) as $ev) {
            $url = $ev->getCoverUrl();
            if ($url && !isset($seen[$url])) {
                $seen[$url] = true;
                $photos[] = [
                    'url'   => $url,
                    'title' => $ev->getTitle(),
                    'meta'  => $ev->getStartTime()->format('j M Y'),
                ];
            }
        }
        return $photos;
    }
}
