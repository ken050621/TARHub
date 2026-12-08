<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Integrations\ActivityPointsClient;
use App\Services\Module4EmailNotificationService;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use Core\BaseController;
use Core\Database;
use InvalidArgumentException;
use PDO;
use RuntimeException;

if (!defined('TARHUB_ROOT')) { http_response_code(403); exit('Direct access forbidden.'); }

/** Module 4 API. Module 1 session is preferred; local demo auth is fail-closed. */
final class Module4Controller extends BaseController
{
    private PDO $pdo;
    private array $security;

    public function __construct(Database $db)
    {
        $this->pdo = $db->getConnection();
        $loaded = require TARHUB_ROOT . '/config/security.php';
        $this->security = is_array($loaded) ? $loaded : [];
    }

    public function events(array $params = []): void
    {
        $rows = $this->pdo->query(
            "SELECT e.*, (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id=e.id AND r.status IN ('pending_payment','confirmed','checked_in')) AS registered_count FROM module4_events e WHERE e.status='approved' ORDER BY e.starts_at"
        )->fetchAll();
        $this->json(['status' => 'success', 'events' => $rows]);
    }

    public function catalogPage(array $params = []): void
    {
        $rows = $this->pdo->query(
            "SELECT e.*, (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id=e.id AND r.status IN ('pending_payment','confirmed','checked_in')) AS registered_count FROM module4_events e WHERE e.status='approved' ORDER BY e.starts_at"
        )->fetchAll();

        $this->render('module4/events', [
            'pageTitle' => 'Module 4 · Events',
            'events' => $rows,
            'demoEnabled' => strtolower((string) ($this->security['app_env'] ?? 'production')) === 'local',
            'module1User' => $this->currentUser(),
            'module1Student' => $this->sessionStudent(),
        ], null);
    }

    public function checkInPage(array $params = []): void
    {
        $this->render('module4/check-in', [
            'pageTitle' => 'Module 4 · Attendance Check-in',
            'demoEnabled' => strtolower((string) ($this->security['app_env'] ?? 'production')) === 'local',
        ], null);
    }

    public function pointsPage(array $params = []): void
    {
        $student = $this->sessionStudent();
        $engagement = $student === null
            ? ['status' => 'E', 'totalPoints' => 0, 'eventsAttended' => 0, 'records' => [], 'source' => 'Login required']
            : (new ActivityPointsClient())->fetchMemberEngagement($student['student_id']);

        $this->render('module4/points', [
            'pageTitle' => 'Module 4 · Activity Points',
            'student' => $student,
            'engagement' => $engagement,
        ], null);
    }

    public function ticketsPage(array $params = []): void
    {
        $student = $this->sessionStudent();
        $tickets = [];
        if ($student !== null) {
            $q = $this->pdo->prepare(
                "SELECT t.ticket_code, r.status, r.registered_at, e.title, e.description, e.venue_name, e.starts_at, e.ends_at FROM event_tickets t JOIN event_registrations r ON r.id=t.registration_id JOIN module4_events e ON e.id=r.event_id WHERE r.student_id=:student AND r.status <> 'cancelled' ORDER BY e.starts_at DESC"
            );
            $q->execute(['student' => $student['student_id']]);
            $tickets = $q->fetchAll();
        }
        $this->render('module4/tickets', [
            'pageTitle' => 'Module 4 · My Tickets',
            'student' => $student,
            'tickets' => $tickets,
            'apiBase' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/') . '/api/v1/module4',
        ], null);
    }

    public function refreshTicket(array $params = []): void
    {
        $this->executeProtected(function () use ($params): void {
            $actor = $this->requireActor([AuthenticatedUser::ROLE_STUDENT, AuthenticatedUser::ROLE_MEMBER, AuthenticatedUser::ROLE_COMMITTEE, AuthenticatedUser::ROLE_PRESIDENT, AuthenticatedUser::ROLE_TREASURER]);
            if ($actor['source'] !== 'module1' || $actor['student_id'] === '') {
                throw new \App\Security\AuthenticationException('A Module 1 student session is required to view a ticket QR code.');
            }
            $ticketCode = trim((string) ($params['ticketCode'] ?? ''));
            if ($ticketCode === '') throw new InvalidArgumentException('Invalid ticket code.');
            $this->pdo->beginTransaction();
            try {
                $q = $this->pdo->prepare(
                    "SELECT t.id, r.status FROM event_tickets t JOIN event_registrations r ON r.id=t.registration_id WHERE t.ticket_code=:code AND r.student_id=:student FOR UPDATE"
                );
                $q->execute(['code' => $ticketCode, 'student' => $actor['student_id']]);
                $ticket = $q->fetch();
                if (!$ticket) throw new RuntimeException('Ticket was not found for the logged-in student.');
                if ($ticket['status'] === 'cancelled') throw new RuntimeException('Cancelled tickets cannot be displayed.');
                $rawToken = bin2hex(random_bytes(32));
                $update = $this->pdo->prepare('UPDATE event_tickets SET qr_token_hash=:hash WHERE id=:id');
                $update->execute(['hash' => hash('sha256', $rawToken), 'id' => $ticket['id']]);
                $this->pdo->commit();
                $this->json(['status' => 'success', 'ticket_code' => $ticketCode, 'qr_payload' => $rawToken]);
            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) $this->pdo->rollBack();
                throw $e;
            }
        });
    }

    public function participantsPage(array $params = []): void
    {
        $user = $this->currentUser();
        $allowed = [AuthenticatedUser::ROLE_COMMITTEE, AuthenticatedUser::ROLE_PRESIDENT, AuthenticatedUser::ROLE_TREASURER, AuthenticatedUser::ROLE_STAFF_ADVISOR];
        $authorized = $user !== null && $user->hasRole(...$allowed);
        $events = [];
        $participants = [];
        $selectedEventId = (int) ($_GET['event_id'] ?? 0);
        $status = trim((string) ($_GET['status'] ?? ''));
        $search = trim((string) ($_GET['search'] ?? ''));

        if ($authorized) {
            $events = $this->pdo->query('SELECT id, title, starts_at, venue_name FROM module4_events ORDER BY starts_at DESC')->fetchAll();
            if ($selectedEventId > 0) {
                $sql = "SELECT r.student_id, r.student_name_snapshot, r.student_email_snapshot, r.status, r.registered_at, t.ticket_code, a.checked_in_at FROM event_registrations r JOIN event_tickets t ON t.registration_id=r.id LEFT JOIN attendance_records a ON a.registration_id=r.id WHERE r.event_id=:event";
                $bind = ['event' => $selectedEventId];
                if (in_array($status, ['pending_payment', 'confirmed', 'cancelled', 'checked_in'], true)) {
                    $sql .= ' AND r.status=:status'; $bind['status'] = $status;
                }
                if ($search !== '') {
                    $sql .= ' AND (r.student_id LIKE :search OR r.student_name_snapshot LIKE :search)'; $bind['search'] = '%' . $search . '%';
                }
                $sql .= ' ORDER BY r.registered_at DESC';
                $q = $this->pdo->prepare($sql); $q->execute($bind); $participants = $q->fetchAll();
            }
        }

        $this->render('module4/participants', [
            'pageTitle' => 'Module 4 · Participant Management',
            'authorized' => $authorized,
            'user' => $user,
            'events' => $events,
            'participants' => $participants,
            'selectedEventId' => $selectedEventId,
            'status' => $status,
            'search' => $search,
            'apiBase' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/') . '/api/v1/module4',
        ], null);
    }

    public function notificationsPage(array $params = []): void
    {
        $student = $this->sessionStudent();
        $notifications = [];
        if ($student !== null) {
            $q = $this->pdo->prepare('SELECT n.*, e.title AS event_title FROM module4_notifications n LEFT JOIN module4_events e ON e.id=n.event_id WHERE n.student_id=:student ORDER BY n.created_at DESC');
            $q->execute(['student' => $student['student_id']]);
            $notifications = $q->fetchAll();
        }
        $this->render('module4/notifications', [
            'pageTitle' => 'Module 4 · Notifications',
            'student' => $student,
            'notifications' => $notifications,
        ], null);
    }

    public function refundsPage(array $params = []): void
    {
        $user = $this->currentUser();
        $allowed = [AuthenticatedUser::ROLE_TREASURER, AuthenticatedUser::ROLE_PRESIDENT, AuthenticatedUser::ROLE_STAFF_ADVISOR];
        $authorized = $user !== null && $user->hasRole(...$allowed);
        $refunds = [];
        if ($authorized) {
            $refunds = $this->pdo->query(
                'SELECT r.*, e.title AS event_title FROM event_refunds r JOIN module4_events e ON e.id=r.event_id ORDER BY FIELD(r.status,\'pending\',\'failed\',\'issued\',\'not_required\'), r.created_at DESC'
            )->fetchAll();
        }
        $this->render('module4/refunds', [
            'pageTitle' => 'Module 4 · Refunds', 'authorized' => $authorized,
            'refunds' => $refunds, 'apiBase' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/') . '/api/v1/module4',
        ], null);
    }

    public function updateRefundStatus(array $params = []): void
    {
        $this->executeProtected(function () use ($params): void {
            $this->requireActor([AuthenticatedUser::ROLE_TREASURER, AuthenticatedUser::ROLE_PRESIDENT, AuthenticatedUser::ROLE_STAFF_ADVISOR]);
            $refundId = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);
            $input = $this->getRequestData(); $status = strtolower(trim((string) ($input['status'] ?? ''))); $remarks = trim((string) ($input['remarks'] ?? ''));
            if (!$refundId || !in_array($status, ['issued', 'failed'], true)) throw new InvalidArgumentException('A valid refund ID and status are required.');
            if (strlen($remarks) > 255) throw new InvalidArgumentException('Refund remarks cannot exceed 255 characters.');
            $this->pdo->beginTransaction();
            try {
                $q = $this->pdo->prepare('SELECT r.*, e.title, er.student_email_snapshot FROM event_refunds r JOIN module4_events e ON e.id=r.event_id JOIN event_registrations er ON er.id=r.registration_id WHERE r.id=:id FOR UPDATE');
                $q->execute(['id'=>$refundId]); $refund = $q->fetch();
                if (!$refund) throw new RuntimeException('Refund record was not found.');
                if ($refund['status'] !== 'pending' && $refund['status'] !== 'failed') throw new RuntimeException('This refund has already been finalized.');
                $this->pdo->prepare('UPDATE event_refunds SET status=:status, reason=:reason, processed_at=NOW() WHERE id=:id')->execute(['status'=>$status,'reason'=>$remarks !== '' ? $remarks : $refund['reason'],'id'=>$refundId]);
                if ($status === 'issued') {
                    $this->pdo->prepare('INSERT INTO module4_notifications (student_id,event_id,notification_type,subject,message,sent_at) VALUES (:student,:event,\'refund_issued\',:subject,:message,NOW())')->execute([
                        'student'=>$refund['student_id'], 'event'=>$refund['event_id'], 'subject'=>'Refund issued: ' . $refund['title'], 'message'=>'Your refund of RM ' . number_format((float)$refund['amount'], 2) . ' has been issued.',
                    ]);
                    (new Module4EmailNotificationService($this->pdo, $this->security))->deliver((int)$this->pdo->lastInsertId(), (string)$refund['student_email_snapshot'], 'Refund issued: ' . $refund['title'], 'Your refund of RM ' . number_format((float)$refund['amount'], 2) . ' has been issued.');
                }
                $this->pdo->commit();
                $this->json(['status'=>'success','refund_id'=>(int)$refundId,'refund_status'=>$status,'message'=>'Refund status updated.']);
            } catch (\Throwable $e) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
        });
    }

    public function updateEventStatus(array $params = []): void
    {
        $this->executeProtected(function () use ($params): void {
            $this->requireActor([AuthenticatedUser::ROLE_COMMITTEE, AuthenticatedUser::ROLE_PRESIDENT, AuthenticatedUser::ROLE_TREASURER, AuthenticatedUser::ROLE_STAFF_ADVISOR]);
            $eventId = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);
            $input = $this->getRequestData();
            $status = strtolower(trim((string) ($input['status'] ?? '')));
            $reason = trim((string) ($input['reason'] ?? ''));
            if (!$eventId || !in_array($status, ['postponed', 'cancelled'], true) || $reason === '') {
                throw new InvalidArgumentException('A valid event ID, status, and reason are required.');
            }
            if (strlen($reason) > 255) throw new InvalidArgumentException('The reason cannot exceed 255 characters.');

            $this->pdo->beginTransaction();
            try {
                $q = $this->pdo->prepare('SELECT * FROM module4_events WHERE id=:id FOR UPDATE');
                $q->execute(['id' => $eventId]); $event = $q->fetch();
                if (!$event) throw new RuntimeException('Event was not found.');
                if ($event['status'] === 'cancelled') throw new RuntimeException('This event is already cancelled.');
                $this->pdo->prepare('UPDATE module4_events SET status=:status WHERE id=:id')->execute(['status'=>$status,'id'=>$eventId]);

                $q = $this->pdo->prepare("SELECT r.id, r.student_id, r.student_email_snapshot, r.status FROM event_registrations r WHERE r.event_id=:event AND r.status IN ('pending_payment','confirmed','checked_in') FOR UPDATE");
                $q->execute(['event'=>$eventId]); $registrations = $q->fetchAll();
                $notificationType = $status === 'cancelled' ? 'event_cancelled' : 'event_postponed';
                $subject = $status === 'cancelled' ? 'Event cancelled: ' . $event['title'] : 'Event postponed: ' . $event['title'];
                $message = $reason;
                $notify = $this->pdo->prepare('INSERT INTO module4_notifications (student_id,event_id,notification_type,subject,message) VALUES (:student,:event,:type,:subject,:message)');
                $cancel = $this->pdo->prepare("UPDATE event_registrations SET status='cancelled', cancelled_at=NOW(), cancellation_reason=:reason WHERE id=:id");
                $refund = $this->pdo->prepare("INSERT INTO event_refunds (registration_id,event_id,student_id,amount,status,reason) VALUES (:registration,:event,:student,:amount,:status,:reason) ON DUPLICATE KEY UPDATE reason=VALUES(reason)");
                foreach ($registrations as $registration) {
                    $notify->execute(['student'=>$registration['student_id'],'event'=>$eventId,'type'=>$notificationType,'subject'=>$subject,'message'=>$message]);
                    (new Module4EmailNotificationService($this->pdo, $this->security))->deliver((int)$this->pdo->lastInsertId(), (string)$registration['student_email_snapshot'], $subject, $message);
                    if ($status === 'cancelled') {
                        $cancel->execute(['reason'=>$reason,'id'=>$registration['id']]);
                        $refund->execute([
                            'registration'=>$registration['id'], 'event'=>$eventId, 'student'=>$registration['student_id'],
                            'amount'=>(float)$event['ticket_price'], 'status'=>(float)$event['ticket_price'] > 0 ? 'pending' : 'not_required', 'reason'=>$reason,
                        ]);
                    }
                }
                $this->pdo->commit();
                $this->json(['status'=>'success','event_id'=>(int)$eventId,'event_status'=>$status,'affected_registrations'=>count($registrations),'message'=>'Event status updated and participants notified.']);
            } catch (\Throwable $e) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
        });
    }

    public function register(array $params = []): void
    {
        $this->executeProtected(function (): void {
            $actor = $this->requireActor([AuthenticatedUser::ROLE_STUDENT, AuthenticatedUser::ROLE_MEMBER, AuthenticatedUser::ROLE_COMMITTEE, AuthenticatedUser::ROLE_PRESIDENT, AuthenticatedUser::ROLE_TREASURER]);
            $data = $this->getRequestData();
            if ($actor['source'] === 'module1' && $actor['student_id'] !== '') {
                $data['student_id'] = $actor['student_id'];
                $data['student_name'] = $actor['name'];
                $data['student_email'] = $actor['email'];
            }
            $eventId = filter_var($data['event_id'] ?? null, FILTER_VALIDATE_INT);
            $studentId = trim((string) ($data['student_id'] ?? ''));
            $name = trim((string) ($data['student_name'] ?? $actor['name']));
            $email = trim((string) ($data['student_email'] ?? ''));
            if (!$eventId || $studentId === '' || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('event_id, student_id, student_name and valid student_email are required.');
            }

            $this->pdo->beginTransaction();
            try {
                $q = $this->pdo->prepare("SELECT * FROM module4_events WHERE id=:id AND status='approved' FOR UPDATE");
                $q->execute(['id' => $eventId]); $event = $q->fetch();
                if (!$event) throw new RuntimeException('Approved event was not found.');
                $now = new \DateTimeImmutable();
                if ($now < new \DateTimeImmutable($event['registration_open_at']) || $now > new \DateTimeImmutable($event['registration_close_at'])) throw new RuntimeException('Registration is closed.');
                $q = $this->pdo->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id=:id AND status IN ('pending_payment','confirmed','checked_in')");
                $q->execute(['id' => $eventId]);
                if ((int) $q->fetchColumn() >= (int) $event['venue_capacity']) throw new RuntimeException('Event capacity has been reached.');
                $status = (float) $event['ticket_price'] > 0 ? 'pending_payment' : 'confirmed';
                $q = $this->pdo->prepare('INSERT INTO event_registrations (event_id,student_id,student_name_snapshot,student_email_snapshot,status) VALUES (:event,:student,:name,:email,:status)');
                $q->execute(['event'=>$eventId,'student'=>$studentId,'name'=>$name,'email'=>$email,'status'=>$status]);
                $registrationId = (int) $this->pdo->lastInsertId();
                $rawToken = bin2hex(random_bytes(32));
                $ticketCode = 'TKT-' . date('Y') . '-' . str_pad((string) $registrationId, 6, '0', STR_PAD_LEFT);
                $q = $this->pdo->prepare('INSERT INTO event_tickets (registration_id,ticket_code,qr_token_hash,emailed_at) VALUES (:registration,:code,:hash,NOW())');
                $q->execute(['registration'=>$registrationId,'code'=>$ticketCode,'hash'=>hash('sha256',$rawToken)]);
                $notification = $this->pdo->prepare("INSERT INTO module4_notifications (student_id,event_id,notification_type,subject,message) VALUES (:student,:event,'ticket_issued',:subject,:message)");
                $notification->execute(['student'=>$studentId,'event'=>$eventId,'subject'=>'Digital ticket: ' . $event['title'],'message'=>'Your digital ticket is ready. Ticket code: ' . $ticketCode]);
                (new Module4EmailNotificationService($this->pdo, $this->security))->deliver((int)$this->pdo->lastInsertId(), $email, 'Your TARHub digital ticket', 'Your ticket for ' . $event['title'] . ' is ready. Ticket code: ' . $ticketCode . '.');
                $this->pdo->commit();
                $this->json(['status'=>'success','registration_id'=>$registrationId,'registration_status'=>$status,'ticket_code'=>$ticketCode,'qr_payload'=>$rawToken], 201);
            } catch (\Throwable $e) {
                if ($this->pdo->inTransaction()) $this->pdo->rollBack();
                if ($e instanceof \PDOException && (string)$e->getCode() === '23000') throw new RuntimeException('This student is already registered for the event.');
                throw $e;
            }
        });
    }

    public function checkIn(array $params = []): void
    {
        $this->executeProtected(function (): void {
            $actor = $this->requireActor([AuthenticatedUser::ROLE_COMMITTEE, AuthenticatedUser::ROLE_PRESIDENT, AuthenticatedUser::ROLE_TREASURER]);
            $data = $this->getRequestData(); $token = trim((string) ($data['qr_payload'] ?? ''));
            if ($token === '') throw new InvalidArgumentException('qr_payload is required.');
            $this->pdo->beginTransaction();
            try {
                $q = $this->pdo->prepare("SELECT t.*,r.student_id,r.status,r.event_id,e.points_awarded FROM event_tickets t JOIN event_registrations r ON r.id=t.registration_id JOIN module4_events e ON e.id=r.event_id WHERE t.qr_token_hash=:hash FOR UPDATE");
                $q->execute(['hash'=>hash('sha256',$token)]); $row = $q->fetch();
                if (!$row) throw new RuntimeException('Invalid ticket QR code.');
                if ($row['status'] === 'checked_in') throw new RuntimeException('This ticket has already been checked in.');
                if ($row['status'] !== 'confirmed') throw new RuntimeException('Only confirmed tickets can be checked in.');
                $q = $this->pdo->prepare("INSERT INTO attendance_records (registration_id,checked_in_by_user_id,check_in_method) VALUES (:registration,:actor,'qr_scan')");
                $q->execute(['registration'=>$row['registration_id'],'actor'=>$actor['id']]);
                $this->pdo->prepare("UPDATE event_registrations SET status='checked_in' WHERE id=:id")->execute(['id'=>$row['registration_id']]);
                $q = $this->pdo->prepare("INSERT INTO activity_points (student_id,registration_id,event_id,points,reason) VALUES (:student,:registration,:event,:points,:reason)");
                $q->execute(['student'=>$row['student_id'],'registration'=>$row['registration_id'],'event'=>$row['event_id'],'points'=>$row['points_awarded'],'reason'=>'Attended event #' . $row['event_id']]);
                $this->pdo->commit();
                $this->json(['status'=>'success','message'=>'Attendance recorded.','registration_id'=>(int)$row['registration_id'],'points'=>(int)$row['points_awarded']]);
            } catch (\Throwable $e) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
        });
    }

    public function points(array $params = []): void
    {
        $studentId = trim((string) ($params['studentId'] ?? $_GET['student_id'] ?? ''));
        if ($studentId === '') { $this->json(['status'=>'error','message'=>'student_id is required.'], 422); return; }
        $q = $this->pdo->prepare('SELECT student_id,COALESCE(SUM(points),0) total_points,COUNT(*) attended_events FROM activity_points WHERE student_id=:student GROUP BY student_id');
        $q->execute(['student'=>$studentId]);
        $this->json(['status'=>'success','summary'=>$q->fetch() ?: ['student_id'=>$studentId,'total_points'=>0,'attended_events'=>0]]);
    }

    /** Module 1 consumption endpoint for student activity history. */
    public function activityPoints(array $params = []): void
    {
        $this->executeProtected(function () use ($params): void {
            $expected = trim((string) ($this->security['activity_points_api_token'] ?? ''));
            $provided = trim((string) ($_SERVER['HTTP_X_TARHUB_SERVICE_TOKEN'] ?? ''));
            $localFallback = strtolower((string) ($this->security['app_env'] ?? 'production')) === 'local'
                && $this->isLoopback()
                && $expected !== ''
                && $provided !== ''
                && hash_equals($expected, $provided)
                && hash_equals($expected, trim((string) ($this->security['module4_demo_token'] ?? '')));
            if ($expected === '' || (!$localFallback && ($provided === '' || !hash_equals($expected, $provided)))) {
                $this->json(['status' => 'error', 'message' => 'Missing or invalid Activity Points service token.'], 401);
                return;
            }

            $studentId = trim((string) ($params['studentId'] ?? ''));
            if ($studentId === '' || strlen($studentId) > 30) {
                $this->json(['status' => 'error', 'message' => 'Invalid student identifier.'], 422);
                return;
            }

            $summary = $this->pdo->prepare(
                'SELECT student_id, COALESCE(SUM(points), 0) AS total_points, COUNT(*) AS attended_events FROM activity_points WHERE student_id=:student GROUP BY student_id'
            );
            $summary->execute(['student' => $studentId]);
            $history = $this->pdo->prepare(
                'SELECT p.points, p.reason, p.awarded_at, e.external_event_id, e.title, e.venue_name, e.starts_at FROM activity_points p JOIN module4_events e ON e.id=p.event_id WHERE p.student_id=:student ORDER BY p.awarded_at DESC'
            );
            $history->execute(['student' => $studentId]);
            $this->json([
                'status' => 'success',
                'student_id' => $studentId,
                'summary' => $summary->fetch() ?: ['student_id' => $studentId, 'total_points' => 0, 'attended_events' => 0],
                'participation_history' => $history->fetchAll(),
            ]);
        });
    }

    /** Local adapter for Module 2's Approved Event API during same-app development. */
    public function syncApprovedEvents(array $params = []): void
    {
        $this->executeProtected(function (): void {
            if (!$this->serviceTokenValid('event_api_token')) {
                $this->json(['status' => 'error', 'message' => 'Missing or invalid event service token.'], 401);
                return;
            }

            $proposals = $this->pdo->query(
                "SELECT id, request_id, proposer_user_id, proposer_name, title, description, event_date, venue, expected_attendance FROM event_proposals WHERE status='approved' ORDER BY id"
            )->fetchAll();
            $upsert = $this->pdo->prepare(
                "INSERT INTO module4_events (external_event_id, request_id, title, description, venue_name, venue_capacity, starts_at, ends_at, organizer_user_id, organizer_name, registration_open_at, registration_close_at, ticket_price, points_awarded, status) VALUES (:external_id,:request_id,:title,:description,:venue,:capacity,:starts_at,:ends_at,:organizer_id,:organizer_name,:open_at,:close_at,0,5,'approved') ON DUPLICATE KEY UPDATE request_id=VALUES(request_id), title=VALUES(title), description=VALUES(description), venue_name=VALUES(venue_name), venue_capacity=VALUES(venue_capacity), starts_at=VALUES(starts_at), ends_at=VALUES(ends_at), organizer_user_id=VALUES(organizer_user_id), organizer_name=VALUES(organizer_name), registration_open_at=VALUES(registration_open_at), registration_close_at=VALUES(registration_close_at), status='approved'"
            );
            $synced = [];
            foreach ($proposals as $proposal) {
                $eventDate = (string) $proposal['event_date'];
                $upsert->execute([
                    'external_id' => (int) $proposal['id'], 'request_id' => $proposal['request_id'],
                    'title' => $proposal['title'], 'description' => $proposal['description'],
                    'venue' => $proposal['venue'], 'capacity' => (int) $proposal['expected_attendance'],
                    'starts_at' => $eventDate . ' 09:00:00', 'ends_at' => $eventDate . ' 17:00:00',
                    'organizer_id' => (int) $proposal['proposer_user_id'], 'organizer_name' => $proposal['proposer_name'],
                    'open_at' => date('Y-m-d H:i:s', strtotime($eventDate . ' -30 days 09:00:00')),
                    'close_at' => date('Y-m-d H:i:s', strtotime($eventDate . ' -1 day 23:59:59')),
                ]);
                $synced[] = ['external_event_id' => (int) $proposal['id'], 'request_id' => $proposal['request_id'], 'title' => $proposal['title']];
            }
            $this->json(['status' => 'success', 'synced_count' => count($synced), 'events' => $synced]);
        });
    }

    private function requireActor(array $roles): array
    {
        $auth = new AuthorizationService();
        $user = $auth->getIdentityProvider()->getCurrentUser();
        if ($user !== null) {
            if (!$user->hasRole(...$roles)) throw new \App\Security\AuthorizationException('Your Module 1 role is not allowed to perform this action.');
            $session = $_SESSION['tarhub_auth'] ?? [];
            return [
                'id' => $user->getUserId(),
                'name' => $user->getDisplayName(),
                'email' => trim((string) ($session['email'] ?? '')),
                'student_id' => trim((string) ($session['student_id'] ?? '')),
                'source' => 'module1',
            ];
        }
        if (strtolower((string)($this->security['app_env'] ?? 'production')) !== 'local' || !$this->isLoopback() || trim((string)($this->security['module4_demo_token'] ?? '')) === '') {
            throw new \App\Security\AuthenticationException('Module 1 authentication is required. Local demo fallback is disabled.');
        }
        // Keep the token in a header so reading JSON request bodies remains safe.
        $provided = trim((string)($_SERVER['HTTP_X_TARHUB_MODULE4_DEMO_TOKEN'] ?? ''));
        if (!hash_equals((string)$this->security['module4_demo_token'], $provided)) throw new \App\Security\AuthenticationException('Missing or invalid local Module 4 demo token.');
        return ['id'=>(int)($this->security['module4_demo_user_id'] ?? 900001),'name'=>'Local Module 4 Demo User','source'=>'demo'];
    }

    private function isLoopback(): bool
    {
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR']) || !empty($_SERVER['HTTP_FORWARDED'])) return false;
        return PHP_SAPI === 'cli' || in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1','::1'], true);
    }

    private function sessionStudent(): ?array
    {
        $this->startSecureSession();
        $session = $_SESSION['tarhub_auth'] ?? null;
        if (!is_array($session) || trim((string) ($session['student_id'] ?? '')) === '') return null;
        return [
            'student_id' => trim((string) $session['student_id']),
            'name' => trim((string) ($session['name'] ?? '')),
            'email' => trim((string) ($session['email'] ?? '')),
        ];
    }

    private function serviceTokenValid(string $configKey): bool
    {
        $expected = trim((string) ($this->security[$configKey] ?? ''));
        $provided = trim((string) ($_SERVER['HTTP_X_TARHUB_SERVICE_TOKEN'] ?? ''));
        if ($expected !== '' && $provided !== '' && hash_equals($expected, $provided)) return true;
        return strtolower((string) ($this->security['app_env'] ?? 'production')) === 'local'
            && $this->isLoopback()
            && $provided !== ''
            && trim((string) ($this->security['module4_demo_token'] ?? '')) !== ''
            && hash_equals((string) $this->security['module4_demo_token'], $provided);
    }
}
