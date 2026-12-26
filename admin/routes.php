<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;

// --- POST действия ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $from = trim((string) ($_POST['from_city'] ?? ''));
        $to   = trim((string) ($_POST['to_city'] ?? ''));
        $time = trim((string) ($_POST['depart_time'] ?? ''));
        $price = (float) ($_POST['price'] ?? 0);
        $cap   = (int) ($_POST['capacity'] ?? 0);

        if ($from === '' || $to === '') {
            set_flash('err', 'Въведете начална и крайна точка.');
        } elseif ($price < 0 || $cap < 0) {
            set_flash('err', 'Цена и капацитет не могат да са отрицателни.');
        } elseif ($action === 'add') {
            $stmt = db()->prepare(
                'INSERT INTO routes (from_city, to_city, depart_time, price, capacity)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$from, $to, $time ?: '00:00', $price, $cap]);
            set_flash('ok', 'Маршрутът е добавен.');
        } else {
            $stmt = db()->prepare(
                'UPDATE routes SET from_city=?, to_city=?, depart_time=?, price=?, capacity=?
                 WHERE id=?'
            );
            $stmt->execute([$from, $to, $time ?: '00:00', $price, $cap, (int) $_POST['id']]);
            set_flash('ok', 'Маршрутът е обновен.');
        }
    } elseif ($action === 'delete') {
        try {
            $stmt = db()->prepare('DELETE FROM routes WHERE id=?');
            $stmt->execute([(int) $_POST['id']]);
            set_flash('ok', 'Маршрутът е изтрит.');
        } catch (PDOException $e) {
            // ON DELETE RESTRICT => маршрутът има резервации
            set_flash('err', 'Маршрутът не може да се изтрие — има свързани резервации.');
        }
    }
    redirect('routes.php');
}

$routes = db()->query('SELECT * FROM routes ORDER BY from_city, to_city, depart_time')->fetchAll();

$editRoute = null;
if ($editId) {
    foreach ($routes as $r) {
        if ((int) $r['id'] === $editId) {
            $editRoute = $r;
            break;
        }
    }
}

require __DIR__ . '/header.php';
?>

<div class="card">
  <h1>Управление на отсечки / маршрути</h1>
  <p class="sub">Добавяне, редакция на цени и капацитет, изтриване.</p>
  <?php render_flash(); ?>

  <form method="post" action="routes.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editRoute ? 'update' : 'add' ?>">
    <?php if ($editRoute): ?>
      <input type="hidden" name="id" value="<?= (int) $editRoute['id'] ?>">
    <?php endif; ?>
    <div class="row">
      <div><label>От</label>
        <input name="from_city" placeholder="София" value="<?= h($editRoute['from_city'] ?? '') ?>"></div>
      <div><label>До</label>
        <input name="to_city" placeholder="Пловдив" value="<?= h($editRoute['to_city'] ?? '') ?>"></div>
      <div><label>Час</label>
        <input name="depart_time" type="time" value="<?= h(substr($editRoute['depart_time'] ?? '07:00', 0, 5)) ?>"></div>
      <div><label>Цена (лв.)</label>
        <input name="price" type="number" step="0.01" min="0" placeholder="39.00" value="<?= h($editRoute['price'] ?? '') ?>"></div>
      <div><label>Капацитет</label>
        <input name="capacity" type="number" min="0" placeholder="58" value="<?= h($editRoute['capacity'] ?? '') ?>"></div>
      <div style="flex:0 0 auto;">
        <button class="primary" type="submit"><?= $editRoute ? 'Запази' : 'Добави' ?></button>
        <?php if ($editRoute): ?><a class="btn-ghost" href="routes.php">Отказ</a><?php endif; ?>
      </div>
    </div>
  </form>

  <table>
    <thead><tr><th>От</th><th>До</th><th>Час</th><th>Цена</th><th>Капацитет</th><th></th></tr></thead>
    <tbody>
      <?php if (!$routes): ?>
        <tr><td colspan="6" class="hint">Няма заредени маршрути.</td></tr>
      <?php endif; ?>
      <?php foreach ($routes as $r): ?>
        <tr>
          <td><?= h($r['from_city']) ?></td>
          <td><?= h($r['to_city']) ?></td>
          <td><?= h(substr($r['depart_time'], 0, 5)) ?></td>
          <td><?= lv((float) $r['price']) ?></td>
          <td><?= (int) $r['capacity'] ?></td>
          <td class="actions">
            <a class="btn-ghost" href="routes.php?edit=<?= (int) $r['id'] ?>">Редактирай</a>
            <form class="inline" method="post" action="routes.php"
                  onsubmit="return confirm('Изтриване на маршрута?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="ghost danger" type="submit">Изтрий</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/footer.php'; ?>
