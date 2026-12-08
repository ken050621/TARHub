<?php
declare(strict_types=1);

if (!defined('TARHUB_ROOT')) { http_response_code(403); exit('Direct access forbidden.'); }
$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$apiBase = $baseUrl . '/api/v1/module4';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $e($pageTitle ?? 'Attendance Check-in'); ?></title>
  <style>
    :root { font-family: Inter, system-ui, sans-serif; color:#172033; background:#f4f7fb; }
    body { max-width:760px; margin:0 auto; padding:28px 18px 50px; }
    .panel { background:#fff; border:1px solid #dbe3ef; border-radius:14px; padding:20px; margin:18px 0; box-shadow:0 4px 18px #1720330b; }
    .muted { color:#64748b; } label { display:block; font-size:.86rem; font-weight:700; margin:10px 0 5px; }
    input { width:100%; box-sizing:border-box; padding:11px 12px; border:1px solid #cbd5e1; border-radius:8px; }
    button { border:0; border-radius:8px; background:#146c94; color:#fff; padding:10px 14px; font-weight:700; cursor:pointer; margin-top:10px; }
    button.secondary { background:#475569; } button.danger { background:#b42318; }
    #reader { max-width:420px; margin:16px auto; } #result { display:none; white-space:pre-wrap; padding:14px; border-radius:8px; margin-top:16px; background:#eff6ff; }
    .warning { background:#fff7ed; border:1px solid #fed7aa; border-radius:10px; padding:12px; }
  </style>
</head>
<body>
  <h1>Attendance Check-in</h1>
  <div class="muted">Scan a student’s digital ticket QR code to record attendance and award activity points.</div>

  <?php if ($demoEnabled): ?>
    <div class="warning panel">
      <strong>Local development mode</strong>
      <div class="muted">Paste the demo token from <code>config/security.local.php</code>.</div>
      <label for="demoToken">Local demo token</label>
      <input id="demoToken" type="password" autocomplete="off">
    </div>
  <?php endif; ?>

  <div class="panel">
    <h2>Scan QR code</h2>
    <div id="reader"></div>
    <button id="startScan">Start camera scanner</button>
    <button id="stopScan" class="secondary" style="display:none">Stop scanner</button>
  </div>

  <div class="panel">
    <h2>Manual fallback</h2>
    <div class="muted">Use this if camera access is unavailable. Paste the QR payload from the student ticket.</div>
    <label for="manualPayload">QR payload</label>
    <input id="manualPayload" autocomplete="off">
    <button id="manualCheckIn">Record attendance</button>
  </div>

  <div id="result" role="status"></div>

  <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
  <script>
    const apiBase = <?php echo json_encode($apiBase, JSON_UNESCAPED_SLASHES); ?>;
    const result = document.getElementById('result');
    const scanner = new Html5Qrcode('reader');
    let scanning = false;

    function showResult(payload, ok) {
      result.style.display = 'block';
      result.style.background = ok ? '#ecfdf5' : '#fef2f2';
      result.textContent = JSON.stringify(payload, null, 2);
    }

    async function checkIn(payload) {
      const token = document.getElementById('demoToken')?.value || '';
      const response = await fetch(apiBase + '/check-in', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-TARHUB-MODULE4-DEMO-TOKEN': token},
        body: JSON.stringify({qr_payload: payload})
      });
      const data = await response.json();
      showResult(data, response.ok && data.status === 'success');
      return data;
    }

    async function stopScanner() {
      if (!scanning) return;
      await scanner.stop();
      scanning = false;
      document.getElementById('startScan').style.display = 'inline-block';
      document.getElementById('stopScan').style.display = 'none';
    }

    document.getElementById('startScan').addEventListener('click', async () => {
      try {
        await scanner.start({facingMode: 'environment'}, {fps: 10, qrbox: {width: 250, height: 250}}, async (decodedText) => {
          await stopScanner();
          await checkIn(decodedText);
        }, () => {});
        scanning = true;
        document.getElementById('startScan').style.display = 'none';
        document.getElementById('stopScan').style.display = 'inline-block';
      } catch (error) { showResult({status:'error', message:'Camera could not start: ' + error.message}, false); }
    });
    document.getElementById('stopScan').addEventListener('click', stopScanner);
    document.getElementById('manualCheckIn').addEventListener('click', async () => {
      const payload = document.getElementById('manualPayload').value.trim();
      if (!payload) { showResult({status:'error', message:'Enter or scan a QR payload first.'}, false); return; }
      try { await checkIn(payload); } catch (error) { showResult({status:'error', message:error.message}, false); }
    });
  </script>
</body>
</html>
