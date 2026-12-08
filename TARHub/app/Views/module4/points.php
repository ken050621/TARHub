<?php
declare(strict_types=1);

if (!defined('TARHUB_ROOT')) { http_response_code(403); exit('Direct access forbidden.'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $e($pageTitle ?? 'Activity Points'); ?></title>
  <style>
    :root { font-family: Inter, system-ui, sans-serif; color:#172033; background:#f4f7fb; }
    body { max-width:950px; margin:0 auto; padding:28px 18px 50px; }
    .muted { color:#64748b; } .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px; margin:22px 0; }
    .card { background:#fff; border:1px solid #dbe3ef; border-radius:14px; padding:20px; box-shadow:0 4px 18px #1720330b; }
    .value { font-size:2rem; font-weight:800; color:#146c94; } table { width:100%; border-collapse:collapse; background:#fff; border-radius:14px; overflow:hidden; }
    th,td { text-align:left; padding:13px 14px; border-bottom:1px solid #e2e8f0; } th { background:#f8fafc; font-size:.85rem; }
    .notice { padding:14px; border-radius:10px; background:#fff7ed; border:1px solid #fed7aa; }
  </style>
</head>
<body>
  <h1>My Activity Points</h1>
  <?php if ($student !== null): ?>
    <div class="muted"><?php echo $e($student['name']); ?> · <?php echo $e($student['student_id']); ?></div>
  <?php endif; ?>

  <?php if ($student === null): ?>
    <div class="notice">Please log in through Module 1 before viewing your activity points.</div>
  <?php else: ?>
    <div class="grid">
      <div class="card"><div class="muted">Total points</div><div class="value"><?php echo (int) ($engagement['totalPoints'] ?? 0); ?></div></div>
      <div class="card"><div class="muted">Events attended</div><div class="value"><?php echo (int) ($engagement['eventsAttended'] ?? 0); ?></div></div>
      <div class="card"><div class="muted">Data source</div><div><?php echo $e((string) ($engagement['source'] ?? 'Unknown')); ?></div></div>
    </div>

    <h2>Participation history</h2>
    <?php if (empty($engagement['records'])): ?>
      <div class="card muted">No attended events have been recorded yet.</div>
    <?php else: ?>
      <table>
        <thead><tr><th>Event</th><th>Venue</th><th>Attended</th><th>Points</th></tr></thead>
        <tbody>
        <?php foreach ($engagement['records'] as $record): ?>
          <tr>
            <td><?php echo $e((string) ($record['eventTitle'] ?? '')); ?></td>
            <td><?php echo $e((string) ($record['venue'] ?? '')); ?></td>
            <td><?php echo $e((string) ($record['attendedAt'] ?? '')); ?></td>
            <td><strong><?php echo (int) ($record['points'] ?? 0); ?></strong></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  <?php endif; ?>
</body>
</html>
