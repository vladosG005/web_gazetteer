<?php
require_once 'lib/reader.php';

$rawQids = $_GET['countries'] ?? '';
$qids = array_filter(array_map('trim', explode(',', $rawQids)), fn($q) => preg_match('/^Q\d+$/', $q));
$qids = array_slice(array_unique($qids), 0, 4);

if (count($qids) < 2) {
    http_response_code(400);
    exit('Недостаточно стран для сравнения');
}

$countries = getCountriesForComparison($qids);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="compare_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Показатель', ...array_map(fn($c) => $c['label'], $countries)]);

// ISO
fputcsv($out, ['ISO-код', ...array_map(fn($c) => $c['iso'] ?? '', $countries)]);

// Население
$row = ['Население'];
foreach ($countries as $c) {
    $row[] = $c['population'] ? $c['population']['value'] : '';
}
fputcsv($out, $row);

// Год населения
$row = ['Год (население)'];
foreach ($countries as $c) {
    $row[] = $c['population']['year'] ?? '';
}
fputcsv($out, $row);

// Площадь
$row = ['Площадь, км²'];
foreach ($countries as $c) {
    $row[] = $c['area'] ? $c['area']['value'] : '';
}
fputcsv($out, $row);

// Плотность
$row = ['Плотность, чел/км²'];
foreach ($countries as $c) {
    if ($c['population'] && $c['area'] && $c['area']['value'] > 0) {
        $row[] = round($c['population']['value'] / $c['area']['value'], 2);
    } else {
        $row[] = '';
    }
}
fputcsv($out, $row);

// ВВП
$row = ['ВВП, $'];
foreach ($countries as $c) {
    $row[] = $c['gdp'] ? $c['gdp']['value'] : '';
}
fputcsv($out, $row);

// Год ВВП
$row = ['Год (ВВП)'];
foreach ($countries as $c) {
    $row[] = $c['gdp']['year'] ?? '';
}
fputcsv($out, $row);

fclose($out);
exit;