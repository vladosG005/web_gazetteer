<!DOCTYPE html>
<html lang="ru">
 <head>
  <meta charset="UTF-8">
  <title>Веб-справочник по географии</title>
  <link rel="stylesheet" href="style.css">
  <link rel="icon" type="image/png" href="/web_gazetteer_logo.png">
 </head>
 <body>
    <header>
        <div class="header-content">
            <h1><a href="index.html">🌍 NetGazetteer</a></h1>
            <nav>
                <ul>
                    <li><a href="index.html">Главная</a></li>
                    <li><a href="countries_list.php">Страны</a></li>
                </ul>
            </nav>
        </div>
    </header>
    <main>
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

echo "<a href='countries_list.php'>← Назад к списку стран</a>";
echo "<h1>Детали: $label</h1>";
echo "<p><strong>Описание:</strong> $description</p>";
echo "<p><strong>Население:</strong> $population" . ($populationDate ? " (по состоянию на $populationDate)" : "") . "</p>";
echo "<p><strong>Площадь:</strong> $area</p>";
echo "<p><strong>Номинальный ВВП:</strong> $gdp</p>";
echo "<p><strong>Административное деление (регионы, штаты и т.д.):</strong> $administrativeDivisions</p>";
echo "<p><strong>Глава государства:</strong> $headOfState</p>";
echo "<p><strong>Глава правительства:</strong> $headOfGovernment</p>";

?>
</main>

  <footer>
        <div class="footer-content">
            <p>Данные предоставлены из Wikidata.</p>
        </div>
    </footer>
 </body>
</html>