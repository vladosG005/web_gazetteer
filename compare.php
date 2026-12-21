<?php

require_once 'lib/reader.php';

// Принимаем и массив (из формы), и строку (из URL)
$rawQids = $_GET['countries'] ?? '';
if (is_array($rawQids)) {
    $qids = $rawQids;
} else {
    $qids = explode(',', $rawQids);
}
$qids = array_filter(array_map('trim', $qids), fn($q) => preg_match('/^Q\d+$/', $q));
$qids = array_slice(array_unique($qids), 0, 4);

$countries = getCountriesForComparison($qids);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сравнение стран — Веб-Газетир</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <header>
        <div class="header-content">
            <h1><a href="index.php">🌍 Веб-Газетир</a></h1>
            <nav>
                <ul>
                    <li><a href="index.php">Главная</a></li>
                    <li><a href="countries_list.php">Страны</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <h1>Сравнение стран</h1>
        <p><a href="countries_list.php">← Изменить выбор</a></p>

        <!-- Таблица сравнения -->
        <table>
            <thead>
                <tr>
                    <th>Показатель</th>
                    <?php foreach ($countries as $c): ?>
                        <th><?= htmlspecialchars($c['label']) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>ISO-код</td>
                    <?php foreach ($countries as $c): ?>
                        <td><?= htmlspecialchars($c['iso'] ?? '—') ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>Население</td>
                    <?php foreach ($countries as $c): ?>
                        <td>
                            <?= $c['population'] ? number_format($c['population']['value'], 0, '.', ' ') . ' чел.' : '—' ?>
                            <?php if ($c['population'] && !empty($c['population']['year'])): ?>
                                <small>(<?= $c['population']['year'] ?>)</small>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>Площадь</td>
                    <?php foreach ($countries as $c): ?>
                        <td>
                            <?= $c['area'] ? number_format($c['area']['value'], 0, '.', ' ') . ' км²' : '—' ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>Плотность населения</td>
                    <?php foreach ($countries as $c): ?>
                        <td>
                            <?php 
                            if ($c['population'] && $c['area'] && $c['area']['value'] > 0) {
                                $density = $c['population']['value'] / $c['area']['value'];
                                echo number_format($density, 1, '.', ' ') . ' чел/км²';
                            } else {
                                echo '—';
                            }
                            ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td>ВВП (номинальный)</td>
                    <?php foreach ($countries as $c): ?>
                        <td>
                            <?= $c['gdp'] ? '$' . number_format($c['gdp']['value'], 0, '.', ' ') : '—' ?>
                            <?php if ($c['gdp'] && !empty($c['gdp']['year'])): ?>
                                <small>(<?= $c['gdp']['year'] ?>)</small>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            </tbody>
        </table>

        <!-- График: население -->
        <h2>Население</h2>
        <canvas id="popChart"></canvas>

        <!-- График: площадь -->
        <h2>Площадь</h2>
        <canvas id="areaChart"></canvas>

        <!-- График: динамика населения -->
        <?php 
        $allYears = [];
        foreach ($countries as $c) {
            foreach ($c['pop_history'] as $p) {
                $allYears[$p['year']] = true;
            }
        }
        $allYears = array_keys($allYears);
        sort($allYears);
        ?>
        
        <?php if (count($allYears) > 1): ?>
            <h2>Динамика населения</h2>
            <canvas id="historyChart"></canvas>
        <?php endif; ?>

        <!-- Экспорт в CSV -->
<p style="margin-top: 2rem;">
    <?php
    // Если $qids — массив, склеиваем в строку
    $exportQids = is_array($qids) ? implode(',', $qids) : $rawQids;
    ?>
    <a href="compare_export.php?countries=<?= urlencode($exportQids) ?>" class="btn">Скачать CSV</a>
</p>
    </main>

    <footer>
        <div class="footer-content">
            <p>&copy; 2026 Веб-Газетир. Данные из Wikidata.</p>
        </div>
    </footer>

    <?php
// Временная отладка
echo '<pre style="background:#f0f0f0;padding:10px;max-height:400px;overflow:auto;">';
print_r($countries);
echo '</pre>';
?>

    <script>
    const countries = <?= json_encode($countries, JSON_UNESCAPED_UNICODE) ?>;
    console.log('Countries data:', countries); 
    const colors = ['#4eb543', '#2f2682', '#e67e22', '#c0392b'];
    const labels = Object.values(countries).map(c => c.label);

    // График: население (бары)
    new Chart(document.getElementById('popChart'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Население',
                data: Object.values(countries).map(c => c.population?.value || 0),
                backgroundColor: colors
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { 
                    beginAtZero: true,
                    ticks: { callback: v => (v/1e6).toFixed(1) + ' млн' }
                }
            }
        }
    });

    // График: площадь (бары)
    new Chart(document.getElementById('areaChart'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Площадь, км²',
                data: Object.values(countries).map(c => c.area?.value || 0),
                backgroundColor: colors
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { 
                    beginAtZero: true,
                    ticks: { callback: v => (v/1e6).toFixed(2) + ' млн км²' }
                }
            }
        }
    });

    <?php if (count($allYears) > 1): ?>
    // График: динамика населения (линии)
    const historyData = {
        labels: <?= json_encode($allYears) ?>,
        datasets: Object.entries(countries).map(([qid, c], i) => ({
            label: c.label,
            data: <?= json_encode($allYears) ?>.map(year => {
                const point = c.pop_history.find(p => p.year == year);
                return point ? point.value : null;
            }),
            borderColor: colors[i],
            backgroundColor: colors[i] + '22',
            tension: 0.2,
            fill: false
        }))
    };

    new Chart(document.getElementById('historyChart'), {
        type: 'line',
        data: historyData,
        options: {
            responsive: true,
            plugins: {
                tooltip: { mode: 'index', intersect: false }
            },
            scales: {
                y: {
                    ticks: { callback: v => (v/1e6).toFixed(1) + ' млн' }
                }
            }
        }
    });
    <?php endif; ?>
    </script>
</body>
</html>