<?php

require_once __DIR__ . '/db.php';

function getCountry(string $qid): ?array {
    $db = getDb();
    $row = $db->prepare("SELECT * FROM countries WHERE qid = ?")->execute([$qid]);
    $country = $db->prepare("SELECT * FROM countries WHERE qid = ?");
    $country->execute([$qid]);
    return $country->fetch() ?: null;
}

function getLatestIndicator(string $qid, string $property): ?array {
    $db = getDb();
    $stmt = $db->prepare("
        SELECT value, unit, year, source_url, source_label
        FROM indicators
        WHERE country_qid = ? AND property = ? AND year IS NOT NULL
        ORDER BY year DESC LIMIT 1
    ");
    $stmt->execute([$qid, $property]);
    return $stmt->fetch() ?: null;
}

function getIndicatorHistory(string $qid, string $property): array {
    $db = getDb();
    $stmt = $db->prepare("
        SELECT year, value FROM indicators
        WHERE country_qid = ? AND property = ? AND year IS NOT NULL
        ORDER BY year ASC
    ");
    $stmt->execute([$qid, $property]);
    return $stmt->fetchAll();
}

function getCurrentPerson(string $qid, string $role): ?array {
    $db = getDb();
    $stmt = $db->prepare("
        SELECT * FROM persons
        WHERE country_qid = ? AND role = ? AND end_date IS NULL
        ORDER BY start_date DESC LIMIT 1
    ");
    $stmt->execute([$qid, $role]);
    return $stmt->fetch() ?: null;
}

function listAllCountries(string $orderBy = 'label_ru'): array {
    $allowed = ['label_ru', 'population', 'area'];
    $order = in_array($orderBy, $allowed, true) ? $orderBy : 'label_ru';

    $sql = match ($order) {
        'population' => "
            SELECT c.*, i.value AS population
            FROM countries c
            LEFT JOIN indicators i ON i.country_qid = c.qid 
                AND i.property = 'P1082'
                AND i.id = (
                    SELECT id FROM indicators i2 
                    WHERE i2.country_qid = c.qid AND i2.property = 'P1082'
                    ORDER BY year DESC, id DESC 
                    LIMIT 1
                )
            ORDER BY population DESC NULLS LAST
        ",
        'area' => "
            SELECT c.*, i.value AS area
            FROM countries c
            LEFT JOIN indicators i ON i.country_qid = c.qid 
                AND i.property = 'P2046'
                AND i.id = (
                    SELECT id FROM indicators i2 
                    WHERE i2.country_qid = c.qid AND i2.property = 'P2046'
                    ORDER BY id DESC 
                    LIMIT 1
                )
            ORDER BY area DESC NULLS LAST
        ",
        default => "SELECT * FROM countries ORDER BY label_ru COLLATE NOCASE",
    };
    return getDb()->query($sql)->fetchAll();
}

function getCountriesForComparison(array $qids): array {
    if (empty($qids)) return [];
    
    $db = getDb();
    $placeholders = implode(',', array_fill(0, count($qids), '?'));
    
    // Получаем базовую информацию о странах
    $stmt = $db->prepare("SELECT * FROM countries WHERE qid IN ($placeholders)");
    $stmt->execute($qids);
    $countries = [];
    
    foreach ($stmt->fetchAll() as $c) {
        $qid = $c['qid'];
        $countries[$qid] = [
            'qid' => $qid,
            'label' => $c['label_ru'],
            'iso' => $c['iso_alpha2'],
            'population' => getLatestIndicator($qid, 'P1082'),
            'area' => getLatestIndicator($qid, 'P2046'),
            'gdp' => getLatestIndicator($qid, 'P2131'),
            'pop_history' => getIndicatorHistory($qid, 'P1082'),
        ];
    }
    
    return $countries;
}
