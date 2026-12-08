<?php
declare(strict_types=1);
if (!defined('TARHUB_ROOT')) { http_response_code(403); exit('Direct access forbidden.'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $e($pageTitle ?? 'Participant Management'); ?></title>
  <style>
    :root { font-family:Inter,system-ui,sans-serif; color:#172033; background:#f4f7fb; }
    body { max-width:1100px; margin:0 auto; padding:28px 18px 50px; } .muted { color:#64748b; }
    .card { background:#fff; border:1px solid #dbe3ef; border-radius:14px; padding:20px; margin:16px 0; box-shadow:0 4px 18px #1720330b; }
    label { display:block; font-size:.85rem; font-weight:700; margin-bottom:5px; } select,input { width:100%; box-sizing:border-box; padding:10px; border:1px solid #cbd5e1; border-radius:8px; }
    button { border:0; border-radius:8px; background:#146c94; color:#fff; padding:10px 14px; font-weight:700; cursor:pointer; }
    .filters { display:grid; grid-template-columns:2fr 1fr 1fr auto; gap:12px; align-items:end; } table { width:100%; border-collapse:collapse; } th,td { padding:12px 10px; border-bottom:1px solid #e2e8f0; text-align:left; } th { background:#f8fafc; font-size:.85rem; }
    .badge { display:inline-block; padding:4px 8px; border-radius:999px; background:#e0f2fe; font-size:.78rem; }
    .denied { background:#fff7ed; border-color:#fed7aa; }
    @media(max-width:700px){ .filters{grid-template-columns:1fr;} .table-wrap{overflow:auto;} }
  </style>
</head>
<body>
  <h1>Participant Management</h1>
  <div class="muted">Organizer view · registrations and attendance status</div>

  <?php if (!$authorized): ?>
    <div class="card denied"><strong>Organizer access required.</strong><br><span class="muted">Log in with a Module 1 committee, president, treasurer, or staff advisor account.</span></div>
  <?php else: ?>
    <form class="card filters" method="get">
      <div><label for="event_id">Event</label><select id="event_id" name="event_id" required>
        <option value="">Select an event</option>
        <?php foreach ($events as $event): ?><option value="<?php echo (int) $event['id']; ?>" <?php echo $selectedEventId === (int) $event['id'] ? 'selected' : ''; ?>><?php echo $e((string) $event['title']); ?> · <?php echo $e((string) $event['starts_at']); ?></option><?php endforeach; ?>
      </select></div>
      <div><label for="search">Search</label><input id="search" name="search" value="<?php echo $e($search); ?>" placeholder="ID or name"></div>
      <div><label for="status">Status</label><select id="status" name="status"><option value="">All statuses</option><?php foreach (['pending_payment','confirmed','cancelled','checked_in'] as $option): ?><option value="<?php echo $option; ?>" <?php echo $status === $option ? 'selected' : ''; ?>><?php echo ucwords(str_replace('_',' ',$option)); ?></option><?php endforeach; ?></select></div>
      <button type="submit">Filter</button>
    </form>

    <?php if ($selectedEventId > 0): ?>
      <div class="card" style="background:#fff7ed;border-color:#fed7aa">
        <h2>Update event status</h2>
        <div class="muted">Use this for an approved event that is postponed or cancelled. Registered students will be notified.</div>
        <label for="eventStatus">New status</label>
        <select id="eventStatus"><option value="postponed">Postponed</option><option value="cancelled">Cancelled</option></select>
        <label for="eventReason">Reason</label>
        <input id="eventReason" placeholder="Enter the reason for students">
        <button type="button" id="updateEventStatus">Update event</button>
        <div id="statusResult" class="muted" style="margin-top:8px"></div>
      </div>
      <div class="card"><strong><?php echo count($participants); ?></strong> participant record(s) found.</div>
      <div class="card table-wrap"><table><thead><tr><th>Student</th><th>Email</th><th>Ticket</th><th>Status</th><th>Registered</th><th>Checked in</th></tr></thead><tbody>
        <?php foreach ($participants as $participant): ?><tr><td><?php echo $e((string) $participant['student_name_snapshot']); ?><br><span class="muted"><?php echo $e((string) $participant['student_id']); ?></span></td><td><?php echo $e((string) $participant['student_email_snapshot']); ?></td><td><?php echo $e((string) $participant['ticket_code']); ?></td><td><span class="badge"><?php echo $e((string) $participant['status']); ?></span></td><td><?php echo $e((string) $participant['registered_at']); ?></td><td><?php echo $e((string) ($participant['checked_in_at'] ?? 'Pending')); ?></td></tr><?php endforeach; ?>
        <?php if (empty($participants)): ?><tr><td colspan="6" class="muted">No participants match the selected filters.</td></tr><?php endif; ?></tbody></table></div>
    <?php endif; ?>
  <?php endif; ?>
  <?php if ($authorized && $selectedEventId > 0): ?><script>
    document.getElementById('updateEventStatus').addEventListener('click', async () => {
      const result = document.getElementById('statusResult');
      const reason = document.getElementById('eventReason').value.trim();
      if (!reason) { result.textContent = 'Please enter a reason.'; return; }
      result.textContent = 'Updating...';
      try {
        const response = await fetch(<?php echo json_encode($apiBase, JSON_UNESCAPED_SLASHES); ?> + '/events/<?php echo (int) $selectedEventId; ?>/status', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({status:document.getElementById('eventStatus').value, reason})});
        const payload = await response.json(); result.textContent = payload.message || JSON.stringify(payload);
        if (response.ok && payload.status === 'success') setTimeout(() => window.location.reload(), 900);
      } catch (error) { result.textContent = error.message; }
    });
  </script><?php endif; ?>
</body>
</html>
