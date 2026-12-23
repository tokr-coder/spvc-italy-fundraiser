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
  </div>
  <div class="live-bottom">
    <div class="live-announce" id="live-announce"></div>
    <div class="live-join">
      <img class="live-qr" src="/mosaic/qr" alt="QR code to sponsor a mosaic tile" width="92" height="92">
      <div>
        <strong>Add your tile</strong>
        <a href="<?= e($participateUrl) ?>"><?= e($participateLabel) ?></a>
      </div>
    </div>
  </div>
</div>
<script>window.LIVE_STATE = <?= json_encode($state, JSON_UNESCAPED_SLASHES) ?>;</script>
