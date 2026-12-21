<?php
require_once 'lib/reader.php';

$qid = $_GET['country_qid'] ?? '';
if (!preg_match('/^Q\d+$/', $qid)) { http_response_code(400); exit('Неверный QID'); }

$c = getCountry($qid);
if (!$c) { http_response_code(404); exit('Страна не найдена'); }

$pop   = getLatestIndicator($qid, 'P1082');
$area  = getLatestIndicator($qid, 'P2046');
$gdp   = getLatestIndicator($qid, 'P2131');
$head  = getCurrentPerson($qid, 'head_of_state');
$pm    = getCurrentPerson($qid, 'head_of_government');
$hist  = getIndicatorHistory($qid, 'P1082');

function fmtIndicator(?array $ind, string $unit): string {
    if (!$ind || !isset($ind['value'])) return '—';
    $val = number_format((float)$ind['value'], 0, '.', ' ');
    $suffix = match ($unit) {
        'person' => ' чел.',
        'km2'    => ' км²',
        'usd'    => ' $',
        default  => '',
    };
    $result = $val . $suffix;
    if (!empty($ind['year'])) $result .= " <small>({$ind['year']})</small>";
    return $result;
}

function fmtPerson(?array $p): string {
    if (!$p) return '—';
    $name = $p['label_ru'] ?: $p['person_qid'];
    if (!empty($p['start_date'])) {
        $name .= " <small>(с " . substr($p['start_date'], 0, 10) . ")</small>";
    }
    return $name;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($c['label_ru']) ?> — NetGazetteer</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="/web_gazetteer_logo.png">
</head>
<body>
    <header>
        <div class="header-content">
            <h1><a href="index.php">🌍 NetGazetteer</a></h1>
            <nav>
                <ul>
                    <li><a href="index.php">Главная</a></li>
                    <li><a href="countries_list.php">Страны</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <a href="countries_list.php" class="back-link">← К списку стран</a>
        
        <div class="country-details">
            <h1><?= htmlspecialchars($c['label_ru']) ?> <small>(<?= htmlspecialchars($qid) ?>)</small></h1>
            <p><em><?= htmlspecialchars($c['description_ru'] ?? 'Описание отсутствует') ?></em></p>

            <table>
                <tr><th>ISO-код</th><td><?= htmlspecialchars($c['iso_alpha2'] ?? '—') ?></td></tr>
                <tr><th>Население</th><td><?= fmtIndicator($pop, 'person') ?></td></tr>
                <tr><th>Площадь</th><td><?= fmtIndicator($area, 'km2') ?></td></tr>
                <tr><th>Номинальный ВВП</th><td><?= fmtIndicator($gdp, 'usd') ?></td></tr>
                <tr><th>Глава государства</th><td><?= fmtPerson($head) ?></td></tr>
                <tr><th>Глава правительства</th><td><?= fmtPerson($pm) ?></td></tr>
            </table>

            <h2>Динамика населения</h2>
            <?php if (empty($hist)): ?>
                <p>Нет данных.</p>
            <?php else: ?>
                <table>
                    <tr><th>Год</th><th>Население</th></tr>
                    <?php foreach ($hist as $row): ?>
                        <tr>
                            <td><?= (int)$row['year'] ?></td>
                            <td><?= number_format((float)$row['value'], 0, '.', ' ') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="footer-content">
            <p>NetGazetteer. Данные из Wikidata.</p>
        </div>
    </footer>
</body>
</html>