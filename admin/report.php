<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/report_lib.php';

$f = report_filters($_GET);
$data = report_data($f);
$max = $data['by_route'][0]['tickets'] ?? 0;

$categories = ['Всички', 'Стандартен', 'Студент/Учащ', 'Пенсионер', 'Дете'];

// Query string за линковете за експорт (запазва активните филтри)
$qs = http_build_query($f);

require __DIR__ . '/header.php';
?>

<div class="card">
  <h1>Справка за продажбите</h1>
  <p class="sub">Кои отсечки/билети са се купували най-много. Броят се само потвърдени резервации.</p>

  <form method="get" action="report.php">
    <div class="row" style="margin-bottom:12px;">
      <div><label>От дата</label><input type="date" name="from" value="<?= h($f['from']) ?>"></div>
      <div><label>До дата</label><input type="date" name="to" value="<?= h($f['to']) ?>"></div>
      <div><label>Категория</label>
        <select name="category">
          <?php foreach ($categories as $c): ?>
            <option <?= $f['category'] === $c ? 'selected' : '' ?>><?= h($c) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="flex:0 0 auto;"><button class="primary" type="submit">Приложи филтри</button></div>
    </div>
  </form>

  <div class="stat-row">
    <div class="stat"><div class="num"><?= $data['tickets'] ?></div><div class="lbl">Продадени билета</div></div>
    <div class="stat"><div class="num"><?= lv($data['revenue']) ?></div><div class="lbl">Общ приход</div></div>
    <div class="stat"><div class="num"><?= h($data['top_route']) ?></div><div class="lbl">Най-търсена отсечка</div></div>
  </div>

  <h2 style="margin-top:20px;">Най-продавани отсечки</h2>
  <?php if (!$data['by_route']): ?>
    <p class="hint">Няма данни за избрания период.</p>
  <?php endif; ?>
  <?php foreach ($data['by_route'] as $row): ?>
    <div style="display:flex;align-items:center;gap:12px;margin:8px 0;">
      <div style="width:160px;font-size:14px;"><?= h($row['route']) ?></div>
      <div class="bar-track">
        <div class="bar" style="width:<?= $max > 0 ? ($row['tickets'] / $max * 100) : 0 ?>%;"></div>
      </div>
      <div style="width:40px;text-align:right;font-weight:700;"><?= (int) $row['tickets'] ?></div>
    </div>
  <?php endforeach; ?>

  <div style="margin-top:20px;">
    <a class="btn-primary" href="export.php?format=csv&amp;<?= h($qs) ?>">⬇ Експорт CSV</a>
    <a class="btn-ghost" href="export.php?format=json&amp;<?= h($qs) ?>" style="padding:11px 16px;">⬇ Експорт JSON</a>
  </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
