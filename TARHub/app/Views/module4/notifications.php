<?php
declare(strict_types=1);
if (!defined('TARHUB_ROOT')) { http_response_code(403); exit('Direct access forbidden.'); }
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php echo $e($pageTitle ?? 'Notifications'); ?></title>
<style>:root{font-family:Inter,system-ui,sans-serif;color:#172033;background:#f4f7fb}body{max-width:900px;margin:0 auto;padding:28px 18px 50px}.muted{color:#64748b}.card{background:#fff;border:1px solid #dbe3ef;border-radius:14px;padding:18px;margin:14px 0;box-shadow:0 4px 18px #1720330b}.type{display:inline-block;padding:4px 8px;border-radius:999px;background:#dbeafe;font-size:.78rem}h2{margin:8px 0}</style></head>
<body><h1>Notifications</h1>
<?php if ($student === null): ?><div class="card">Please log in through Module 1 to view your notifications.</div>
<?php elseif (empty($notifications)): ?><div class="card muted">You have no notifications.</div>
<?php else: ?><div class="muted"><?php echo $e($student['name']); ?> · <?php echo $e($student['student_id']); ?></div>
<?php foreach ($notifications as $notification): ?><article class="card"><span class="type"><?php echo $e((string) $notification['notification_type']); ?></span><h2><?php echo $e((string) $notification['subject']); ?></h2><p><?php echo nl2br($e((string) $notification['message'])); ?></p><div class="muted"><?php echo $e((string) ($notification['event_title'] ?? '')); ?> · <?php echo $e((string) $notification['created_at']); ?></div></article><?php endforeach; ?><?php endif; ?>
</body></html>
