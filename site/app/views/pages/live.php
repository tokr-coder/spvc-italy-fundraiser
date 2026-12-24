<?php
$participateUrl = url('/mosaic');
$participateLabel = preg_replace('#^https?://#', '', $participateUrl) ?: $participateUrl;
$smokeSrc = asset('img/live-smoke.png');
?>
<div class="live-shell" id="live-root" data-poll="<?= (int) $poll ?>">
  <div class="live-stage">
    <div class="live-flag" id="live-flag" style="--cols: <?= (int) $state['cols'] ?>; --rows: <?= (int) $state['rows'] ?>;">
      <div class="live-mosaic" id="live-mosaic" style="grid-template-columns: repeat(<?= (int) $state['cols'] ?>, 1fr);"></div>
      <div class="live-flag-glow" aria-hidden="true"></div>
      <div class="live-smoke" aria-hidden="true">
        <img class="live-smoke-puff puff-left-a" src="<?= e($smokeSrc) ?>" alt="">
        <img class="live-smoke-puff puff-left-b" src="<?= e($smokeSrc) ?>" alt="">
        <img class="live-smoke-puff puff-left-c" src="<?= e($smokeSrc) ?>" alt="">
        <img class="live-smoke-puff puff-left-d" src="<?= e($smokeSrc) ?>" alt="">
        <img class="live-smoke-puff puff-right-a" src="<?= e($smokeSrc) ?>" alt="">
        <img class="live-smoke-puff puff-right-b" src="<?= e($smokeSrc) ?>" alt="">
        <img class="live-smoke-puff puff-right-c" src="<?= e($smokeSrc) ?>" alt="">
        <img class="live-smoke-puff puff-right-d" src="<?= e($smokeSrc) ?>" alt="">
      </div>
    </div>
    <div class="live-breaking" id="live-breaking" hidden>
      <p class="live-breaking-title" id="live-breaking-title">A NEW TILE HAS ARRIVED</p>
    </div>
    <div class="live-spotlight" id="live-spotlight" hidden>
      <div class="live-spotlight-card" role="status" aria-live="polite">
        <p class="live-spotlight-kicker">New tile</p>
        <div class="live-spotlight-frame">
          <img class="live-spotlight-image" id="live-spotlight-image" alt="">
          <span class="live-sparkles" aria-hidden="true"></span>
        </div>
        <p class="live-spotlight-name" id="live-spotlight-name"></p>
      </div>
    </div>
    <div class="live-idle" id="live-idle" hidden>
      <p class="live-idle-message" id="live-idle-message"><?= e((string) ($state['idle_message'] ?? 'Buy a Tile')) ?></p>
      <div class="live-thermo" id="live-thermo">
        <div class="live-thermo-meter">
          <div class="live-thermo-tube" role="progressbar" aria-valuemin="0" aria-valuemax="100" id="live-thermo-bar">
            <span id="live-thermo-fill"></span>
          </div>
          <div class="live-thermo-bulb" aria-hidden="true"></div>
        </div>
        <div class="live-thermo-copy">
          <p class="live-thermo-kicker">Raised</p>
          <p class="live-thermo-raised" id="live-thermo-raised"></p>
          <p class="live-thermo-goal" id="live-thermo-goal"></p>
          <p class="live-thermo-kicker live-thermo-kicker-remaining">Still needed</p>
          <p class="live-thermo-remaining" id="live-thermo-remaining"></p>
        </div>
      </div>
    </div>
  </div>
  <aside class="live-sidebar" id="live-sidebar">
    <div class="live-join-slot" id="live-join-slot">
      <div class="live-join" id="live-join">
        <img class="live-qr" src="/mosaic/qr" alt="QR code to sponsor a mosaic tile" width="128" height="128">
        <div class="live-join-copy">
          <strong>Add your tile</strong>
          <a href="<?= e($participateUrl) ?>"><?= e($participateLabel) ?></a>
        </div>
      </div>
    </div>
  </aside>
</div>
<script>window.LIVE_STATE = <?= json_encode($state, JSON_UNESCAPED_SLASHES) ?>;</script>
