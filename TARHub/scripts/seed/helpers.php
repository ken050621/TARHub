<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Idempotent Fresh-Device Demo Seeder Helpers)
 */

use App\Core\Clock;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyApprovalLog;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Discovery\Category;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\Venue;
use App\Security\AesGcmCipher;
use Doctrine\ORM\EntityManagerInterface;

/** @param list<string> $interestTags */
function seedFindOrCreateUser(
    EntityManagerInterface $em,
    string $name,
    string $email,
    string $studentId,
    string $passwordHash,
    string $role = 'user',
    array $interestTags = [],
): User {
    $existing = $em->getRepository(User::class)->findOneBy(['email' => $email]);
    if ($existing instanceof User) {
        return $existing;
    }

    $user = new User($name, $email, $studentId, $passwordHash, $role);
    if ($interestTags !== []) {
        $user->setInterestTags($interestTags);
    }
    $em->persist($user);
    return $user;
}

function seedFindOrCreateCategory(EntityManagerInterface $em, string $name, string $slug): Category
{
    $repo = $em->getRepository(Category::class);
    $existing = $repo->findOneBy(['slug' => $slug]) ?? $repo->findOneBy(['name' => $name]);
    if ($existing instanceof Category) {
        return $existing;
    }

    $cat = new Category($name, $slug);
    $em->persist($cat);
    return $cat;
}

function seedFindOrCreateVenue(EntityManagerInterface $em, string $name, string $building, int $capacity, string $location): Venue
{
    $existing = $em->getRepository(Venue::class)->findOneBy(['name' => $name]);
    if ($existing instanceof Venue) {
        return $existing;
    }

    $venue = new Venue($name, $building, $capacity, $location);
    $em->persist($venue);
    return $venue;
}

function seedFindOrCreateSociety(
    EntityManagerInterface $em,
    User $owner,
    string $name,
    string $slug,
    string $description,
    string $category,
    string $status,
    User $admin,
): Society {
    $existing = $em->getRepository(Society::class)->findOneBy(['slug' => $slug]);
    if ($existing instanceof Society) {
        return $existing;
    }

    $soc = new Society($owner, $name, $slug, $description, $category, $status);
    $em->persist($soc);
    if ($status === 'approved') {
        $em->persist(new SocietyApprovalLog($soc, $admin, 'approved', 'Sample approved student society for TARHub demo.'));
    }
    return $soc;
}

function seedEnsureMembership(
    EntityManagerInterface $em,
    User $user,
    Society $society,
    string $memberRole,
    string $status,
): void {
    $existing = $em->getRepository(SocietyMembership::class)->findOneBy([
        'user'    => $user,
        'society' => $society,
    ]);
    if ($existing instanceof SocietyMembership) {
        return;
    }

    $em->persist(new SocietyMembership($user, $society, $memberRole, $status));
}

function seedFindOrCreateEvent(
    EntityManagerInterface $em,
    Society $society,
    ?Venue $venue,
    Category $category,
    User $creator,
    string $title,
    string $description,
    string $mode,
    string $accessPolicy,
    DateTimeImmutable $start,
    DateTimeImmutable $end,
    int $capacity,
    string $ticketPrice,
    string $requestedBudget,
    string $status,
    ?string $earlyBirdPrice = null,
    ?DateTimeImmutable $earlyBirdUntil = null,
    bool $featured = false,
): Event {
    $existing = $em->getRepository(Event::class)->findOneBy([
        'society' => $society,
        'title'   => $title,
    ]);
    if ($existing instanceof Event) {
        return $existing;
    }

    $event = new Event(
        $society,
        $venue,
        $category,
        $creator,
        $title,
        $description,
        $mode,
        $accessPolicy,
        $start,
        $end,
        $capacity,
        $ticketPrice,
        $requestedBudget,
    );
    $event->setStatus($status);
    if ($earlyBirdPrice !== null && $earlyBirdUntil !== null) {
        $event->setEarlyBird($earlyBirdPrice, $earlyBirdUntil);
    }
    if ($featured) {
        $event->setFeatured(true);
    }
    $em->persist($event);
    return $event;
}

/**
 * Generates a real temporary PDF/JPEG/PNG file compatible with FileUploadGuard.
 *
 * @return array{name: string, type: string, tmp_name: string, error: int, size: int}
 */
function seedCreateSampleReceiptUpload(string $format, string $filename, string $label): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'tarhub_demo_rec_');
    if ($tmp === false) {
        throw new RuntimeException('Unable to allocate temporary sample receipt file.');
    }

    $bytes = match ($format) {
        'pdf'   => seedBuildMinimalPdf($label),
        'jpg'   => seedBuildGdImageBytes('jpg', $label),
        'png'   => seedBuildGdImageBytes('png', $label),
        default => throw new InvalidArgumentException("Unsupported receipt format: {$format}"),
    };
    file_put_contents($tmp, $bytes);

    $mime = match ($format) {
        'pdf'   => 'application/pdf',
        'jpg'   => 'image/jpeg',
        'png'   => 'image/png',
        default => 'application/octet-stream',
    };

    return [
        'name'     => $filename,
        'type'     => $mime,
        'tmp_name' => $tmp,
        'error'    => UPLOAD_ERR_OK,
        'size'     => strlen($bytes),
    ];
}

function seedBuildMinimalPdf(string $label): string
{
    $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $label);
    $stream = "BT /F1 13 Tf 48 730 Td ({$safe}) Tj 0 -22 Td (Sample receipt for TARHub Module 5 testing only.) Tj ET";
    $objs = [
        "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
        "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
        "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
        "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream\nendobj\n",
        "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objs as $obj) {
        $offsets[] = strlen($pdf);
        $pdf .= $obj;
    }
    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    for ($i = 1; $i <= count($objs); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";
    return $pdf;
}

function seedBuildGdImageBytes(string $format, string $label): string
{
    if (!function_exists('imagecreatetruecolor')) {
        throw new RuntimeException('GD extension is required to render sample JPG/PNG receipts.');
    }
    $img = imagecreatetruecolor(460, 200);
    $bg = imagecolorallocate($img, 248, 250, 252);
    $border = imagecolorallocate($img, 203, 213, 225);
    $ink = imagecolorallocate($img, 30, 41, 59);
    $accent = imagecolorallocate($img, 219, 39, 119);
    imagefilledrectangle($img, 0, 0, 459, 199, $bg);
    imagerectangle($img, 8, 8, 451, 191, $border);
    imagestring($img, 4, 24, 28, 'TARHub [SAMPLE] TAX RECEIPT', $accent);
    imagestring($img, 3, 24, 68, substr($label, 0, 52), $ink);
    imagestring($img, 2, 24, 108, 'Generated for Module 5 receipt verification', $ink);
    imagestring($img, 2, 24, 136, 'Timestamp: ' . Clock::now()->format('Y-m-d H:i:s'), $ink);

    ob_start();
    if ($format === 'jpg') {
        imagejpeg($img, null, 88);
    } else {
        imagepng($img);
    }
    $raw = (string) ob_get_clean();
    imagedestroy($img);
    return $raw;
}
