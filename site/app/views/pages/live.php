<?php
$participateUrl = url('/mosaic');
$participateLabel = preg_replace('#^https?://#', '', $participateUrl) ?: $participateUrl;
?>
<div class="live-shell" id="live-root" data-poll="<?= (int) $poll ?>">
  <div class="live-top">
    <strong>Italian Flag Mosaic</strong>
    <span id="live-progress"><?= (int) $state['approved'] ?> / <?= (int) $state['total'] ?> tiles · <?= e(money((int) $state['raised_cents'])) ?></span>
  </div>
  <div class="live-stage">
    <div class="live-mosaic" id="live-mosaic" style="--cols: <?= (int) $state['cols'] ?>; --rows: <?= (int) $state['rows'] ?>; grid-template-columns: repeat(<?= (int) $state['cols'] ?>, 1fr);"></div>
    <div class="live-spotlight" id="live-spotlight" hidden>
      <div class="live-spotlight-card" role="status" aria-live="polite">
        <p class="live-spotlight-kicker">New tile</p>
        <img class="live-spotlight-image" id="live-spotlight-image" alt="">
        <p class="live-spotlight-name" id="live-spotlight-name"></p>
      </div>
    </div>
    <div class="live-idle" id="live-idle" hidden>
      <p class="live-idle-message" id="live-idle-message"><?= e((string) ($state['idle_message'] ?? 'Buy a Tile')) ?></p>
      <div class="live-thermo" id="live-thermo">
        <div class="live-thermo-tube" role="progressbar" aria-valuemin="0" aria-valuemax="100" id="live-thermo-bar">
          <span id="live-thermo-fill"></span>
        </div>
        <div class="live-thermo-copy">
          <p class="live-thermo-raised" id="live-thermo-raised"></p>
          <p class="live-thermo-remaining" id="live-thermo-remaining"></p>
        </div>
      </div>
    </div>
  </div>
  <div class="live-bottom">
    <div class="live-announce" id="live-announce"></div>
    <div class="live-join-slot" id="live-join-slot">
      <div class="live-join" id="live-join">
        <img class="live-qr" src="/mosaic/qr" alt="QR code to sponsor a mosaic tile" width="92" height="92">
        <div>
          <strong>Add your tile</strong>
          <a href="<?= e($participateUrl) ?>"><?= e($participateLabel) ?></a>
        </div>
      </div>
    </div>
  </div>
</div>
<script>window.LIVE_STATE = <?= json_encode($state, JSON_UNESCAPED_SLASHES) ?>;</script>
