<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$result = null; // ['inserted'=>int, 'errors'=>string[]]

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $file = $_FILES['datafile'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        set_flash('err', 'Изберете валиден файл за импорт.');
        redirect('import.php');
    }

    $name = $file['name'] ?? '';
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $raw = file_get_contents($file['tmp_name']);

    if ($raw === false || $raw === '') {
        set_flash('err', 'Файлът е празен или не може да се прочете.');
        redirect('import.php');
    }

    // Парсване според разширението -> масив от редове [from,to,time,price,capacity]
    $rows = [];
    $errors = [];

    if ($ext === 'json') {
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            set_flash('err', 'Невалиден JSON формат.');
            redirect('import.php');
        }
        foreach ($data as $i => $r) {
            $rows[] = [
                'from'     => $r['from'] ?? '',
                'to'       => $r['to'] ?? '',
                'time'     => $r['time'] ?? '',
                'price'    => $r['price'] ?? '',
                'capacity' => $r['capacity'] ?? '',
                'line'     => $i + 1,
            ];
        }
    } elseif ($ext === 'csv') {
        $lines = preg_split('/\r\n|\r|\n/', trim($raw));
        $header = null;
        foreach ($lines as $i => $line) {
            if ($line === '') {
                continue;
            }
            $cols = str_getcsv($line);
            // Първият ред е заглавие, ако започва с "from"
            if ($header === null && strtolower(trim($cols[0])) === 'from') {
                $header = true;
                continue;
            }
            $rows[] = [
                'from'     => $cols[0] ?? '',
                'to'       => $cols[1] ?? '',
                'time'     => $cols[2] ?? '',
                'price'    => $cols[3] ?? '',
                'capacity' => $cols[4] ?? '',
                'line'     => $i + 1,
            ];
        }
    } else {
        set_flash('err', 'Поддържат се само .csv и .json файлове.');
        redirect('import.php');
    }

    // Валидиране + вмъкване в транзакция
    $stmt = db()->prepare(
        'INSERT INTO routes (from_city, to_city, depart_time, price, capacity)
         VALUES (?, ?, ?, ?, ?)'
    );
    $inserted = 0;

    db()->beginTransaction();
    try {
        foreach ($rows as $r) {
            $from = trim((string) $r['from']);
            $to   = trim((string) $r['to']);
            $time = trim((string) $r['time']) ?: '00:00';
            $price = (float) $r['price'];
            $cap   = (int) $r['capacity'];

            if ($from === '' || $to === '') {
                $errors[] = "Ред {$r['line']}: липсва начална или крайна точка — пропуснат.";
                continue;
            }
            if ($price < 0 || $cap < 0) {
                $errors[] = "Ред {$r['line']}: отрицателна цена или капацитет — пропуснат.";
                continue;
            }
            if (!preg_match('/^\d{1,2}:\d{2}$/', $time)) {
                $errors[] = "Ред {$r['line']}: невалиден час „{$time}“ — пропуснат.";
                continue;
            }
            $stmt->execute([$from, $to, $time, $price, $cap]);
            $inserted++;
        }
        db()->commit();
    } catch (PDOException $e) {
        db()->rollBack();
        set_flash('err', 'Грешка при импорт — нищо не е записано.');
        redirect('import.php');
    }

    $_SESSION['import_result'] = ['inserted' => $inserted, 'errors' => $errors];
    set_flash('ok', "Импортирани {$inserted} маршрута" . ($errors ? ' (с пропуснати редове)' : '') . '.');
    redirect('import.php');
}

$result = $_SESSION['import_result'] ?? null;
unset($_SESSION['import_result']);

require __DIR__ . '/header.php';
?>

<div class="card">
  <h1>Импорт на реални маршрути</h1>
  <p class="sub">Зареждане на отсечки от CSV / JSON файл. Долу е примерният формат.</p>
  <?php render_flash(); ?>

  <form method="post" action="import.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>Избери файл (CSV или JSON)</label>
    <input type="file" name="datafile" accept=".csv,.json" required>
    <div style="margin-top:14px;"><button class="primary" type="submit">Импортирай</button></div>
  </form>

  <?php if ($result && $result['errors']): ?>
    <div class="msg err" style="margin-top:16px;">
      <strong>Пропуснати редове:</strong>
      <ul style="margin:6px 0 0;padding-left:18px;">
        <?php foreach ($result['errors'] as $e): ?>
          <li><?= h($e) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <h2 style="margin-top:22px;">Примерен CSV формат</h2>
  <pre style="background:#0e2430;color:#cfe6ef;padding:14px;border-radius:8px;font-size:12px;overflow:auto;">from,to,time,price,capacity
София,Пловдив,07:00,39.00,58
София,Варна,09:30,52.00,6
София,Бургас,13:52,45.00,0</pre>

  <h2>Примерен JSON формат</h2>
  <pre style="background:#0e2430;color:#cfe6ef;padding:14px;border-radius:8px;font-size:12px;overflow:auto;">[
  { "from": "София", "to": "Пловдив", "time": "07:00", "price": 39.00, "capacity": 58 },
  { "from": "София", "to": "Варна",   "time": "09:30", "price": 52.00, "capacity": 6 }
]</pre>
  <p class="hint">Импортираните маршрути се добавят към съществуващите (виж таб „Маршрути“).</p>
</div>

<?php require __DIR__ . '/footer.php'; ?>
