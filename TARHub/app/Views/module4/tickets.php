<?php
declare(strict_types=1);
if (!defined('TARHUB_ROOT')) { http_response_code(403); exit('Direct access forbidden.'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $e($pageTitle ?? 'My Tickets'); ?></title>
  <style>
    :root { font-family: Inter, system-ui, sans-serif; color:#172033; background:#f4f7fb; }
    body { max-width:950px; margin:0 auto; padding:28px 18px 50px; } .muted { color:#64748b; }
    .card { background:#fff; border:1px solid #dbe3ef; border-radius:14px; padding:20px; margin:16px 0; box-shadow:0 4px 18px #1720330b; }
    .ticket { display:grid; grid-template-columns:1fr auto; gap:16px; align-items:center; }
    .badge { display:inline-block; padding:4px 9px; border-radius:999px; background:#dbeafe; font-size:.8rem; }
    button { border:0; border-radius:8px; background:#146c94; color:#fff; padding:10px 14px; font-weight:700; cursor:pointer; }
    #qrModal { display:none; position:fixed; inset:0; background:#17203399; padding:20px; }
    #qrBox { max-width:360px; margin:8vh auto; background:#fff; border-radius:14px; padding:22px; text-align:center; }
    #qrcode { margin:16px auto; width:220px; min-height:220px; } #result { white-space:pre-wrap; color:#b42318; }
  </style>
</head>
<body>
  <h1>My Tickets</h1>
  <?php if ($student === null): ?>
    <div class="card">Please log in through Module 1 to view your tickets.</div>
  <?php elseif (empty($tickets)): ?>
    <div class="card muted">You have no registered event tickets yet.</div>
  <?php else: ?>
    <div class="muted"><?php echo $e($student['name']); ?> · <?php echo $e($student['student_id']); ?></div>
    <?php foreach ($tickets as $ticket): ?>
      <article class="card ticket">
        <div>
          <h2><?php echo $e((string) $ticket['title']); ?></h2>
          <div class="muted"><?php echo $e((string) $ticket['venue_name']); ?></div>
          <div><?php echo $e((string) $ticket['starts_at']); ?></div>
          <p><strong>Ticket:</strong> <?php echo $e((string) $ticket['ticket_code']); ?> <span class="badge"><?php echo $e((string) $ticket['status']); ?></span></p>
        </div>
        <button type="button" data-ticket-code="<?php echo $e((string) $ticket['ticket_code']); ?>">Show QR</button>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
  <div id="qrModal"><div id="qrBox"><h2>Digital Ticket QR</h2><div id="qrcode"></div><div id="result"></div><button type="button" id="closeModal">Close</button></div></div>
  <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
  <script>
    const apiBase = <?php echo json_encode($apiBase, JSON_UNESCAPED_SLASHES); ?>;
    const modal = document.getElementById('qrModal'); const qr = document.getElementById('qrcode'); const result = document.getElementById('result');
    document.querySelectorAll('[data-ticket-code]').forEach((button) => button.addEventListener('click', async () => {
      result.textContent = 'Loading...'; modal.style.display = 'block'; qr.innerHTML = '';
      try {
        const response = await fetch(apiBase + '/tickets/' + encodeURIComponent(button.dataset.ticketCode) + '/refresh', {method:'POST', headers:{'Content-Type':'application/json'}});
        const payload = await response.json();
        if (!response.ok || payload.status !== 'success') throw new Error(payload.message || 'Unable to load ticket QR.');
        result.textContent = ''; new QRCode(qr, {text:payload.qr_payload, width:200, height:200, correctLevel:QRCode.CorrectLevel.M});
      } catch (error) { result.textContent = error.message; }
    }));
    document.getElementById('closeModal').addEventListener('click', () => { modal.style.display = 'none'; qr.innerHTML = ''; });
  </script>
</body>
</html>
