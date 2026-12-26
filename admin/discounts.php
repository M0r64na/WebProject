<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $fields = ['student_pct', 'senior_pct', 'child_pct', 'group_pct', 'group_min_size'];
    $vals = [];
    foreach ($fields as $f) {
        $vals[$f] = (int) ($_POST[$f] ?? 0);
    }

    $pctInvalid = false;
    foreach (['student_pct', 'senior_pct', 'child_pct', 'group_pct'] as $f) {
        if ($vals[$f] < 0 || $vals[$f] > 100) {
            $pctInvalid = true;
        }
    }

    if ($pctInvalid) {
        set_flash('err', 'Процентите трябва да са между 0 и 100.');
    } elseif ($vals['group_min_size'] < 1) {
        set_flash('err', 'Минималният брой хора за група трябва да е поне 1.');
    } else {
        $stmt = db()->prepare(
            'UPDATE discount_settings
             SET student_pct=?, senior_pct=?, child_pct=?, group_pct=?, group_min_size=?
             WHERE id=1'
        );
        $stmt->execute([
            $vals['student_pct'], $vals['senior_pct'], $vals['child_pct'],
            $vals['group_pct'], $vals['group_min_size'],
        ]);
        set_flash('ok', 'Правилата за отстъпки са запазени.');
    }
    redirect('discounts.php');
}

$d = db()->query('SELECT * FROM discount_settings WHERE id=1')->fetch();

require __DIR__ . '/header.php';
?>

<div class="card">
  <h1>Правила за отстъпки</h1>
  <p class="sub">Промяна на процентите и минималния брой хора за групова отстъпка.</p>
  <?php render_flash(); ?>

  <form method="post" action="discounts.php">
    <?= csrf_field() ?>
    <div class="row">
      <div><label>Студент/Учащ (%)</label>
        <input type="number" name="student_pct" min="0" max="100" value="<?= (int) $d['student_pct'] ?>"></div>
      <div><label>Пенсионер (%)</label>
        <input type="number" name="senior_pct" min="0" max="100" value="<?= (int) $d['senior_pct'] ?>"></div>
      <div><label>Дете (%)</label>
        <input type="number" name="child_pct" min="0" max="100" value="<?= (int) $d['child_pct'] ?>"></div>
    </div>
    <div class="row">
      <div><label>Групова отстъпка (%)</label>
        <input type="number" name="group_pct" min="0" max="100" value="<?= (int) $d['group_pct'] ?>"></div>
      <div><label>Мин. брой хора за група</label>
        <input type="number" name="group_min_size" min="1" value="<?= (int) $d['group_min_size'] ?>"></div>
      <div style="flex:0 0 auto;"><button class="primary" type="submit">Запази</button></div>
    </div>
    <p class="hint">Тези правила се прилагат от калкулатора (Човек 1) и при създаване на резервация (Човек 2).</p>
  </form>
</div>

<?php require __DIR__ . '/footer.php'; ?>
