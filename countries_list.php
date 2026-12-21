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
    <title>Список стран — NetGazetteer</title>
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
        <h1>Список стран</h1>

        <form action="compare.php" method="get">
    <div class="controls">
        <strong>Сортировка:</strong>
        <a href="?sort=label_ru" class="<?= $sort === 'label_ru' ? 'active' : '' ?>">По названию</a>
        <a href="?sort=population" class="<?= $sort === 'population' ? 'active' : '' ?>">По населению</a>
        <a href="?sort=area" class="<?= $sort === 'area' ? 'active' : '' ?>">По площади</a>
    </div>

    <table>
        <thead>
            <tr>
                <th><input type="checkbox" id="selectAll"></th>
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
            <?php foreach ($countries as $c): ?>
                <tr>
                    <td><input type="checkbox" name="countries[]" value="<?= htmlspecialchars($c['qid']) ?>" class="country-checkbox"></td>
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
        </tbody>
    </table>

    <div style="margin-top: 1rem;">
        <button type="submit" class="btn">Сравнить выбранные (2–4 страны)</button>
    </div>
</form>

<script>
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('.country-checkbox').forEach(cb => cb.checked = this.checked);
});
</script>
    </main>

    <footer>
        <div class="footer-content">
            <p>NetGazetteer. Данные из Wikidata.</p>
        </div>
    </footer>
</body>
</html>