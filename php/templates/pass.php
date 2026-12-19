<?php if (!$pass): ?>
<section class="page-hero"><h1>Entry Pass Not Found</h1><p>This pass is invalid or has not been approved. Contact Kahuta Knights if you believe this is an error.</p></section>
<?php else: ?>
<section class="page-hero"><h1>Tournament Entry Pass</h1><p>Show this pass at the registration desk for check-in and weigh-in.</p></section>
<section class="section pass-section">
  <div class="entry-pass-card">
    <div class="entry-pass-details">
      <p class="pass-eyebrow">KAHUTA KNIGHTS · APPROVED ENTRY</p>
      <h2><?= h($pass['Event Title'] ?? 'Tournament') ?></h2>
      <p><strong>Athlete:</strong> <?= h($pass['Full Name'] ?? '') ?></p>
      <p><strong>Team / Club:</strong> <?= h($pass['Team Name'] ?? 'Not provided') ?></p>
      <p><strong>Registration status:</strong> Approved</p>
      <?php if (!empty($pass['Checked In'])): ?><p><strong>Checked in:</strong> <?= h($pass['Checked In']) ?></p><?php endif; ?>
      <?php if (!empty($pass['Weigh-in Weight'])): ?><p><strong>Recorded weigh-in:</strong> <?= h($pass['Weigh-in Weight']) ?> kg</p><?php endif; ?>
      <button class="btn btn-ghost" type="button" onclick="window.print()">Print pass</button>
    </div>
    <div class="entry-pass-qr-wrap">
      <div id="entry-pass-qr" class="entry-pass-qr" aria-label="QR code for this entry pass"></div>
      <p>Keep this pass link private.</p>
    </div>
  </div>
  <?php if (isAdmin()): ?><p class="pass-admin-action"><a class="btn btn-primary" href="/admin/check-in?token=<?= rawurlencode((string)$pass['Pass ID']) ?>">Open check-in and weigh-in</a></p><?php endif; ?>
</section>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" referrerpolicy="no-referrer"></script>
<script>
  if (window.QRCode) {
    new QRCode(document.getElementById('entry-pass-qr'), {
      text: <?= json_encode($pass_url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
      width: 192,
      height: 192,
      colorDark: '#111111',
      colorLight: '#ffffff',
      correctLevel: QRCode.CorrectLevel.M
    });
  } else {
    document.getElementById('entry-pass-qr').textContent = 'QR code could not be loaded. Use the private pass link.';
  }
</script>
<?php endif; ?>
