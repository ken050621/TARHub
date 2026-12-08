<?php

declare(strict_types=1);

if (!defined('TARHUB_ROOT')) {
  http_response_code(403);
  exit('Direct access forbidden.');
}

$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$apiBase = $baseUrl . '/api/v1/module4';
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $e($pageTitle ?? 'Module 4 Events'); ?></title>
  <style>
    :root {
      font-family: Inter, system-ui, sans-serif;
      color: #172033;
      background: #f4f7fb;
    }

    body {
      max-width: 1100px;
      margin: 0 auto;
      padding: 28px 18px 50px;
    }

    h1 {
      margin-bottom: 6px;
    }

    .muted {
      color: #64748b;
    }

    .toolbar,
    .card {
      background: #fff;
      border: 1px solid #dbe3ef;
      border-radius: 14px;
      padding: 18px;
      box-shadow: 0 4px 18px #1720330b;
    }

    .toolbar {
      margin: 22px 0;
    }

    label {
      display: block;
      font-size: .86rem;
      font-weight: 700;
      margin: 8px 0 5px;
    }

    input {
      width: 100%;
      box-sizing: border-box;
      padding: 10px 12px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
    }

    button {
      border: 0;
      border-radius: 8px;
      background: #146c94;
      color: #fff;
      padding: 10px 14px;
      font-weight: 700;
      cursor: pointer;
    }

    button:hover {
      background: #0f5575;
    }

    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 16px;
    }

    .card h2 {
      font-size: 1.15rem;
      margin: 0 0 8px;
    }

    .meta {
      font-size: .9rem;
      line-height: 1.65;
    }

    .card form {
      margin-top: 14px;
      border-top: 1px solid #e2e8f0;
      padding-top: 10px;
    }

    .result {
      white-space: pre-wrap;
      margin-top: 16px;
      padding: 12px;
      border-radius: 8px;
      background: #eff6ff;
      display: none;
    }
    .ticket-result { white-space: normal; background: #ecfdf5; border-color: #a7f3d0; }
    #qrcode { width: 220px; min-height: 220px; margin: 16px auto; padding: 10px; background: #fff; border-radius: 10px; }
    #qrcode img { display: block; margin: auto; }
    .ticket-actions { display: flex; gap: 8px; justify-content: center; }

    .warning {
      background: #fff7ed;
      border-color: #fed7aa;
    }

    .full {
      opacity: .65;
    }
  </style>
</head>

<body>
  <h1>TARHub Events</h1>
  <div class="muted">Ticketing, attendance and soft-skill points · Module 4</div>

  <?php if ($module1User !== null): ?>
    <div class="toolbar" style="background:#ecfdf5;border-color:#a7f3d0">
      <strong>Module 1 session active</strong>
      <div class="muted">Logged in as <?php echo $e($module1User->getDisplayName()); ?>. Module 4 will use your authenticated session.</div>
    </div>
  <?php elseif ($demoEnabled): ?>
    <div class="toolbar warning">
      <strong>Local development mode</strong>
      <div class="muted">Paste the value of <code>module4_demo_token</code> from <code>config/security.local.php</code>. It is only accepted from this local site.</div>
      <label for="demoToken">Local demo token</label>
      <input id="demoToken" type="password" autocomplete="off" placeholder="Paste local token">
    </div>
  <?php endif; ?>

  <div class="grid">
    <?php foreach ($events as $event):
      $capacity = (int) $event['venue_capacity'];
      $registered = (int) $event['registered_count'];
      $isFull = $registered >= $capacity;
    ?>
      <article class="card <?php echo $isFull ? 'full' : ''; ?>">
        <h2><?php echo $e((string) $event['title']); ?></h2>
        <p><?php echo $e((string) $event['description']); ?></p>
        <div class="meta">
          <div><strong>Venue:</strong> <?php echo $e((string) $event['venue_name']); ?></div>
          <div><strong>Starts:</strong> <?php echo $e((string) $event['starts_at']); ?></div>
          <div><strong>Capacity:</strong> <?php echo $registered; ?> / <?php echo $capacity; ?></div>
          <div><strong>Ticket:</strong> RM <?php echo $e((string) $event['ticket_price']); ?> · <strong>Points:</strong> <?php echo (int) $event['points_awarded']; ?></div>
        </div>
        <?php if (!$isFull): ?>
          <form data-registration-form data-event-id="<?php echo (int) $event['id']; ?>">
            <?php if ($module1Student !== null): ?>
              <div class="toolbar" style="margin:10px 0;background:#f0fdf4;border-color:#bbf7d0">
                <strong>Registering as:</strong><br>
                <?php echo $e($module1Student['name']); ?> · <?php echo $e($module1Student['student_id']); ?><br>
                <span class="muted"><?php echo $e($module1Student['email']); ?></span>
              </div>
              <input type="hidden" name="student_id" value="<?php echo $e($module1Student['student_id']); ?>">
              <input type="hidden" name="student_name" value="<?php echo $e($module1Student['name']); ?>">
              <input type="hidden" name="student_email" value="<?php echo $e($module1Student['email']); ?>">
            <?php else: ?>
              <label>Student ID</label><input name="student_id" required placeholder="25WMR00010">
              <label>Name</label><input name="student_name" required placeholder="Demo Student">
              <label>Email</label><input name="student_email" type="email" required placeholder="student@example.com">
            <?php endif; ?>
            <button type="submit">Register and generate ticket</button>
          </form>
        <?php else: ?>
          <p><strong>Registration full</strong></p>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
  <div id="result" class="result"></div>
  <div id="ticket" class="result ticket-result" style="display:none">
    <h2>Digital ticket ready</h2>
    <div id="ticketSummary" class="meta"></div>
    <div id="qrcode" aria-label="Digital ticket QR code"></div>
    <div class="ticket-actions"><button type="button" id="printTicket">Print ticket</button></div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
  <script>
    const apiBase = <?php echo json_encode($apiBase, JSON_UNESCAPED_SLASHES); ?>;
    const result = document.getElementById('result');
    const ticket = document.getElementById('ticket');
    const ticketSummary = document.getElementById('ticketSummary');
    const qrCode = document.getElementById('qrcode');
    document.getElementById('printTicket').addEventListener('click', () => window.print());
    document.querySelectorAll('[data-registration-form]').forEach((form) => {
      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = Object.fromEntries(new FormData(form).entries());
        data.event_id = Number(form.dataset.eventId);
        const token = document.getElementById('demoToken')?.value || '';
        result.style.display = 'block';
        result.textContent = 'Registering...';
        try {
          const response = await fetch(apiBase + '/registrations', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-TARHUB-MODULE4-DEMO-TOKEN': token
            },
            body: JSON.stringify(data)
          });
          const payload = await response.json();
          result.textContent = JSON.stringify(payload, null, 2);
          if (payload.status === 'success' && payload.qr_payload) {
            ticket.style.display = 'block';
            ticketSummary.innerHTML = '<strong>Ticket code:</strong> ' + payload.ticket_code + '<br><strong>Registration ID:</strong> ' + payload.registration_id;
            qrCode.innerHTML = '';
            new QRCode(qrCode, {text: payload.qr_payload, width: 200, height: 200, correctLevel: QRCode.CorrectLevel.M});
            ticket.scrollIntoView({behavior: 'smooth', block: 'center'});
          }
        } catch (error) {
          result.textContent = 'Request failed: ' + error.message;
        }
      });
    });
  </script>
</body>

</html>
