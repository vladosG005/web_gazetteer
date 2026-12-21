<?php

require_once __DIR__ . '/lib/reader.php';

$sort = $_GET['sort'] ?? 'label_ru';
$countries = listAllCountries($sort);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Список стран</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="/web_gazetteer_logo.png">
</head>
<body>
    <header>
        <h1>🌍 Список стран</h1>
    </header>

    <div class="controls">
        <strong>Сортировка:</strong>
        <a href="?sort=label_ru" class="<?= $sort === 'label_ru' ? 'active' : '' ?>">По названию</a>
        <a href="?sort=population" class="<?= $sort === 'population' ? 'active' : '' ?>">По населению</a>
        <a href="?sort=area" class="<?= $sort === 'area' ? 'active' : '' ?>">По площади</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Название</th>
                <th>ISO</th>
                <?php if ($sort === 'population'): ?>
                    <th>Население</th>
                <?php elseif ($sort === 'area'): ?>
                    <th>Площадь, км²</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($countries)): ?>
                <tr><td colspan="3">Нет данных. Запустите update.php</td></tr>
            <?php else: ?>
                <?php foreach ($countries as $c): ?>
                    <tr>
                        <td>
                            <a href="country_details.php?country_qid=<?= htmlspecialchars($c['qid']) ?>">
                                <?= htmlspecialchars($c['label_ru']) ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($c['iso_alpha2'] ?? '—') ?></td>
                        <?php if ($sort === 'population'): ?>
                            <td><?= isset($c['population']) ? number_format($c['population'], 0, '.', ' ') : '—' ?></td>
                        <?php elseif ($sort === 'area'): ?>
                            <td><?= isset($c['area']) ? number_format($c['area'], 0, '.', ' ') : '—' ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <footer>
        <p>Всего стран: <?= count($countries) ?></p>
    </footer>
</body>
</html>
