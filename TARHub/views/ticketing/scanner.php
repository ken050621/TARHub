<?php
/**
 * Author: TARHub Team (Module 4 — Door Check-In Camera QR Scanner)
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Proposal\Event $event
 * @var list<\App\Entity\Ticketing\AttendanceLog> $logs
 * @var int $confirmedCount
 * @var int $checkedInCount
 */
$eid = (int) $event->getId();
$sid = (int) $event->getSociety()->getId();
$pct = $confirmedCount > 0 ? min(100, (int) round(($checkedInCount / $confirmedCount) * 100)) : 0;
?>
<div class="scanner-shell"
     data-qr-scanner
     data-scan-url="/events/<?= $eid ?>/scan"
     data-csrf="<?= $e($csrf()) ?>"
     data-checked-count="<?= $checkedInCount ?>"
     data-confirmed-count="<?= $confirmedCount ?>">

    <div class="scanner-header">
        <div>
            <div class="scanner-breadcrumb">
                <a href="/manage/<?= $sid ?>/events">Manage Events</a>
                <span aria-hidden="true">/</span>
                <a href="/events/<?= $eid ?>">Event Details</a>
                <span aria-hidden="true">/</span>
                <span>Door Scanner</span>
            </div>
            <h1 class="scanner-title"><?= $e($event->getTitle()) ?></h1>
            <p class="scanner-subtitle mono">
                <?= $e($event->getStartTime()->format('D, d M Y · H:i')) ?> · <?= $e($event->getVenueName()) ?>
            </p>
        </div>

        <div class="scanner-header-actions">
            <div class="scanner-kpi-pill" aria-live="polite">
                <div>
                    <span class="scanner-kpi-label">Checked In</span>
                    <strong class="mono tabular" data-scan-counter><?= $checkedInCount ?> / <?= $confirmedCount ?></strong>
                </div>
                <div class="scanner-kpi-track">
                    <span data-scan-progress style="width:<?= $pct ?>%;"></span>
                </div>
            </div>
            <a href="/events/<?= $eid ?>/attendance/export" class="btn btn-outline btn-sm" data-no-ajax>Export CSV</a>
        </div>
    </div>

    <div class="scanner-grid">
        <section class="scanner-stage-col" aria-label="Optical QR Scanner">
            <div class="card scanner-card">
                <div class="scanner-toolbar">
                    <div class="scanner-toolbar-left">
                        <button type="button" class="btn btn-primary btn-sm" data-cam-toggle>
                            <span data-cam-toggle-label>Start Camera</span>
                        </button>
                        <button type="button" class="btn btn-outline btn-sm" data-cam-pause hidden>Pause</button>
                        <select class="scanner-cam-select" aria-label="Select camera device" data-cam-select hidden></select>
                    </div>
                    <div class="scanner-toolbar-right">
                        <button type="button" class="btn btn-outline btn-sm" data-sound-toggle aria-pressed="true" title="Toggle verification chime">
                            Sound: On
                        </button>
                    </div>
                </div>

                <div class="scanner-viewport" data-cam-stage data-state="idle">
                    <video class="scanner-video" playsinline muted autoplay data-cam-video></video>
                    <canvas class="scanner-canvas" hidden data-cam-canvas></canvas>

                    <div class="scanner-reticle" aria-hidden="true">
                        <span class="reticle-corner tl"></span>
                        <span class="reticle-corner tr"></span>
                        <span class="reticle-corner bl"></span>
                        <span class="reticle-corner br"></span>
                        <span class="reticle-sweep"></span>
                    </div>

                    <div class="scanner-status-chip" data-cam-chip>
                        <span class="scanner-dot"></span>
                        <span data-cam-chip-text>Camera Idle</span>
                    </div>

                    <div class="scanner-overlay" data-cam-overlay>
                        <div class="scanner-overlay-inner">
                            <div class="scanner-overlay-icon" aria-hidden="true">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                    <circle cx="12" cy="13" r="4"/>
                                </svg>
                            </div>
                            <h2 data-overlay-title>Camera Permission Required</h2>
                            <p data-overlay-desc>Allow camera access to verify HMAC-SHA256 attendee passes at the door in real time.</p>
                            <button type="button" class="btn btn-primary btn-sm" data-cam-start-overlay>Enable Camera &amp; Scan</button>
                        </div>
                    </div>
                </div>

                <div class="scanner-verdict" data-verdict data-tone="neutral" role="status" aria-live="polite">
                    <div class="scanner-verdict-badge" data-verdict-badge>READY</div>
                    <div class="scanner-verdict-body">
                        <strong data-verdict-title>Awaiting QR ticket scan</strong>
                        <span data-verdict-meta>Point the camera at an attendee's digital pass, or upload/paste a token below.</span>
                    </div>
                </div>
            </div>

            <div class="card scanner-fallback-card">
                <div class="scanner-fallback-head">
                    <div>
                        <h3>Manual Token &amp; Image Fallback</h3>
                        <p class="muted">Use if the attendee's screen is cracked or no webcam is attached.</p>
                    </div>
                    <label class="btn btn-outline btn-sm scanner-file-btn">
                        Scan Image File
                        <input type="file" accept="image/*" hidden data-qr-file>
                    </label>
                </div>

                <form action="/events/<?= $eid ?>/scan" method="POST" data-qr-manual-form>
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <div class="scanner-manual-row">
                        <textarea id="qr_payload"
                                  name="qr_payload"
                                  class="form-control mono"
                                  rows="2"
                                  required
                                  data-qr-input
                                  placeholder="Paste signed HMAC-SHA256 QR payload..."></textarea>
                        <button type="submit" class="btn btn-dark" data-manual-submit>Verify &amp; Check In</button>
                    </div>
                </form>
            </div>
        </section>

        <aside class="scanner-log-col" aria-label="Attendance Log">
            <div class="card scanner-log-card">
                <div class="scanner-log-head">
                    <div>
                        <h2>Attendance Log (<span class="tabular" data-log-count><?= $checkedInCount ?></span>)</h2>
                        <p class="muted">Atomic replay-protected check-ins</p>
                    </div>
                    <input type="search"
                           class="form-control scanner-log-search"
                           placeholder="Filter name, ID, #ticket..."
                           aria-label="Filter checked-in attendees"
                           data-log-filter>
                </div>

                <div class="table-wrap scanner-log-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Ticket</th>
                                <th>Attendee</th>
                                <th style="text-align:right;">Checked In</th>
                            </tr>
                        </thead>
                        <tbody data-log-tbody>
                        <?php foreach ($logs as $l):
                            $u = $l->getTicket()->getRegistration()->getUser();
                            $tid = (int) $l->getTicket()->getId();
                            $searchStr = strtolower($u->getName() . ' ' . $u->getStudentId() . ' #' . $tid);
                        ?>
                            <tr data-log-row data-search="<?= $e($searchStr) ?>">
                                <td class="mono">#<?= $tid ?></td>
                                <td>
                                    <strong><?= $e($u->getName()) ?></strong>
                                    <div class="muted mono" style="font-size:0.74rem;"><?= $e($u->getStudentId()) ?></div>
                                </td>
                                <td class="mono tabular" style="text-align:right;font-size:0.78rem;">
                                    <?= $e($l->getCheckedInAt()->format('H:i:s')) ?>
                                    <div class="muted" style="font-size:0.7rem;"><?= $e($l->getCheckedInAt()->format('d M')) ?></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($logs === []): ?>
                            <tr data-log-empty>
                                <td colspan="3" class="scanner-log-empty">No attendees checked in yet. Ready for first scan.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </aside>
    </div>
</div>
