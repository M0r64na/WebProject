<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    $map = ['confirm' => 'Потвърдена', 'cancel' => 'Анулирана'];
    if (isset($map[$action]) && $id > 0) {
        $stmt = db()->prepare('UPDATE reservations SET status=? WHERE id=?');
        $stmt->execute([$map[$action], $id]);
        set_flash('ok', 'Статусът на резервацията е обновен.');
    }
    redirect('reservations.php');
}

$rows = db()->query(
    "SELECT r.id, r.code, r.status, r.total,
            CONCAT(rt.from_city, ' → ', rt.to_city) AS route,
            (SELECT COUNT(*) FROM reservation_passengers p WHERE p.reservation_id = r.id) AS pax
     FROM reservations r
     JOIN routes rt ON rt.id = r.route_id
     ORDER BY r.created_at DESC"
)->fetchAll();

function status_pill(string $s): string
{
    $cls = ['Потвърдена' => 'confirmed', 'Чакаща' => 'pending', 'Анулирана' => 'cancelled'][$s] ?? 'pending';
    return '<span class="status-pill ' . $cls . '">' . h($s) . '</span>';
}

require __DIR__ . '/header.php';
?>

<div class="card">
  <h1>Направени резервации</h1>
  <p class="sub">Списък, потвърждаване или анулиране.</p>
  <?php render_flash(); ?>

  <table>
    <thead><tr><th>Код</th><th>Отсечка</th><th>Пътници</th><th>Сума</th><th>Статус</th><th></th></tr></thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="6" class="hint">Няма резервации.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= h($r['code']) ?></strong></td>
          <td><?= h($r['route']) ?></td>
          <td><?= (int) $r['pax'] ?></td>
          <td><?= lv((float) $r['total']) ?></td>
          <td><?= status_pill($r['status']) ?></td>
          <td class="actions">
            <?php if ($r['status'] === 'Чакаща'): ?>
              <form class="inline" method="post" action="reservations.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="confirm">
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="ghost" type="submit">Потвърди</button>
              </form>
            <?php endif; ?>
            <?php if ($r['status'] !== 'Анулирана'): ?>
              <form class="inline" method="post" action="reservations.php"
                    onsubmit="return confirm('Анулиране на резервация <?= h($r['code']) ?>?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="ghost danger" type="submit">Анулирай</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/footer.php'; ?>
