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
                <span aria-current="page">Check-in desk</span>
            </div>
            <h1 class="scanner-title"><?= $e($event->getTitle()) ?></h1>
            <p class="scanner-subtitle mono">
                <?= $e($event->getStartTime()->format('D, d M Y · H:i')) ?> · <?= $e($event->getVenueName()) ?>
            </p>
        </div>

        <div class="scanner-header-actions">
            <div class="scanner-attendance" aria-live="polite">
                <div class="scanner-attendance-copy">
                    <span class="scanner-kpi-label">Guest arrivals</span>
                    <strong class="mono tabular" data-scan-counter><?= $checkedInCount ?> <span>/ <?= $confirmedCount ?></span></strong>
                </div>
                <div class="scanner-kpi-track">
                    <span data-scan-progress style="width:<?= $pct ?>%;"></span>
                </div>
                <span class="scanner-attendance-note">checked in</span>
            </div>
            <a href="/events/<?= $eid ?>/attendance/export" class="btn btn-outline btn-sm scanner-export" data-no-ajax>
                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none">
                    <path d="M10 2.5v9m0 0 3.2-3.2M10 11.5 6.8 8.3M3.5 12.5v3A1.5 1.5 0 0 0 5 17h10a1.5 1.5 0 0 0 1.5-1.5v-3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Export attendance
            </a>
        </div>
    </div>

    <div class="scanner-grid">
        <section class="scanner-stage-col" aria-label="Optical QR Scanner">
            <div class="card scanner-card">
                <div class="scanner-toolbar">
                    <div class="scanner-toolbar-left">
                        <div class="scanner-camera-heading">
                            <span class="scanner-camera-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none">
                                    <path d="M4 7.5h3l1.5-2h7l1.5 2h3A1.5 1.5 0 0 1 21.5 9v9A1.5 1.5 0 0 1 20 19.5H4A1.5 1.5 0 0 1 2.5 18V9A1.5 1.5 0 0 1 4 7.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                    <circle cx="12" cy="13.5" r="3.5" stroke="currentColor" stroke-width="1.6"/>
                                </svg>
                            </span>
                            <span>
                                <strong>Scan a guest pass</strong>
                                <small>Hold the QR code inside the frame</small>
                            </span>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm scanner-start" data-cam-toggle>
                            <span data-cam-toggle-label>Start Camera</span>
                        </button>
                        <button type="button" class="btn btn-outline btn-sm" data-cam-pause hidden>Pause scanning</button>
                        <select class="scanner-cam-select" aria-label="Select camera device" data-cam-select hidden></select>
                    </div>
                    <div class="scanner-toolbar-right">
                        <button type="button" class="scanner-sound-toggle" data-sound-toggle aria-pressed="true" title="Toggle verification chime">
                            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none">
                                <path d="M3 8v4h3l4 3V5L6 8H3Zm10-.5a4 4 0 0 1 0 5m2-7a7 7 0 0 1 0 9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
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
                            <h2 data-overlay-title>Ready when you are</h2>
                            <p data-overlay-desc>Turn on the camera to scan a guest's signed event pass. Camera access stays on this device.</p>
                            <button type="button" class="btn btn-primary btn-sm" data-cam-start-overlay>Enable Camera &amp; Scan</button>
                        </div>
                    </div>
                </div>

                <div class="scanner-verdict" data-verdict data-tone="neutral" role="status" aria-live="polite">
                    <span class="scanner-verdict-mark" aria-hidden="true">
                        <svg viewBox="0 0 20 20" fill="none">
                            <path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <div class="scanner-verdict-body">
                        <strong data-verdict-title>Waiting for the first scan</strong>
                        <span data-verdict-meta>Start the camera, or use an image or ticket code below.</span>
                    </div>
                    <span class="scanner-verdict-badge" data-verdict-badge>READY</span>
                </div>
            </div>

            <div class="card scanner-fallback-card">
                <div class="scanner-fallback-head">
                    <div>
                        <h2>Camera not available?</h2>
                        <p class="muted">Scan a saved ticket image or enter its code instead.</p>
                    </div>
                    <label class="btn btn-outline btn-sm scanner-file-btn">
                        <svg aria-hidden="true" viewBox="0 0 20 20" fill="none">
                            <path d="M10 13V3m0 0L6.5 6.5M10 3l3.5 3.5M4 11.5v3A1.5 1.5 0 0 0 5.5 16h9a1.5 1.5 0 0 0 1.5-1.5v-3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        Upload ticket image
                        <input type="file" accept="image/*" hidden data-qr-file>
                    </label>
                </div>

                <form action="/events/<?= $eid ?>/scan" method="POST" data-qr-manual-form>
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <div class="scanner-manual-row">
                        <label class="sr-only" for="qr_payload">Signed ticket code</label>
                        <textarea id="qr_payload"
                                  name="qr_payload"
                                  class="form-control mono"
                                  rows="2"
                                  required
                                  data-qr-input
                                  placeholder="Paste or type the signed ticket code"></textarea>
                        <button type="submit" class="btn btn-dark scanner-manual-submit" data-manual-submit>Verify ticket</button>
                    </div>
                </form>
            </div>
        </section>

        <aside class="scanner-log-col" aria-label="Attendance Log">
            <div class="card scanner-log-card">
                <div class="scanner-log-head">
                    <div>
                        <div class="scanner-log-title-row">
                            <h2>Checked-in guests</h2>
                            <span class="scanner-log-count tabular" data-log-count><?= $checkedInCount ?></span>
                        </div>
                        <p class="muted">Latest arrivals appear first</p>
                    </div>
                </div>
                <label class="scanner-search">
                    <svg aria-hidden="true" viewBox="0 0 20 20" fill="none">
                        <circle cx="8.75" cy="8.75" r="5.75" stroke="currentColor" stroke-width="1.5"/>
                        <path d="m13 13 4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                    <input type="search"
                           class="form-control scanner-log-search"
                           placeholder="Find a guest or ticket"
                           aria-label="Filter checked-in attendees"
                           data-log-filter>
                </label>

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
                                <td colspan="3" class="scanner-log-empty">
                                    <span>No arrivals yet</span>
                                    <small>Your guest list will update with every verified scan.</small>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </aside>
    </div>
</div>
