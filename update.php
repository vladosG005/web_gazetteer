<?php

ini_set('memory_limit', '220M');

require_once __DIR__ . '/lib/db.php';

const USER_AGENT = 'NetGazetteerUpdater/1.0 (https://net-gazetteer.ru/; admin@net-gazetteer.ru)';
const REQUEST_DELAY_US = 300000;
const BATCH_SIZE = 1;

initSchema();
$db = getDb();

$countryQids = fetchCountryList();
logMsg("Найдено " . count($countryQids) . " стран");

$chunks = array_chunk($countryQids, 50);
$updated = 0;
foreach ($countryQids as $i => $qid) {
    $entities = fetchEntitiesBatch([$qid]);
    foreach ($entities as $q => $entity) {
        ingestEntity($db, $q, $entity);
    }
    unset($entities, $entity);
    gc_collect_cycles();
    
    if ($i % 10 === 0) {
        logMsg("Обработано $i/" . count($countryQids) . ", mem: " . round(memory_get_usage(true)/1024/1024) . " MB");
    }
    usleep(300000);
}

$db->exec("INSERT OR REPLACE INTO meta(key, value) VALUES ('last_update', '" . time() . "')");

logMsg("Начинаем разрешение имён глав государств и правительств...");
resolvePersonLabels($db);
logMsg("Разрешение имён завершено.");

logMsg("Готово. Обновлено стран: $updated");

function fetchCountryList(): array {
    $query = '
        SELECT ?country ?countryLabel WHERE {
          ?country wdt:P31 wd:Q6256.
          MINUS { ?country wdt:P31 wd:Q3024240. }
          SERVICE wikibase:label { bd:serviceParam wikibase:language "ru,en". }
        }';
    $url = 'https://query.wikidata.org/sparql?' . http_build_query(['query' => $query, 'format' => 'json']);
    $data = httpGetJson($url, ['Accept: application/sparql-results+json']);
    $qids = [];
    foreach ($data['results']['bindings'] as $b) {
        $qids[] = str_replace('http://www.wikidata.org/entity/', '', $b['country']['value']);
    }
    return array_unique($qids);
}

function fetchEntitiesBatch(array $qids): array {
    $url = 'https://www.wikidata.org/w/api.php?' . http_build_query([
        'action'    => 'wbgetentities',
        'ids'       => implode('|', $qids),
        'languages' => 'ru|en',
        'props'     => 'labels|descriptions|claims',
        'format'    => 'json',
    ]);
    $data = httpGetJson($url);
    return $data['entities'] ?? [];
}

function ingestEntity(PDO $db, string $qid, array $entity): void {
    $labelRu = $entity['labels']['ru']['value'] ?? $entity['labels']['en']['value'] ?? $qid;
    $labelEn = $entity['labels']['en']['value'] ?? null;
    $descRu  = $entity['descriptions']['ru']['value'] ?? null;
    $iso     = firstStringValue($entity['claims']['P297'] ?? []);
    $now     = time();

    $db->beginTransaction();
    try {
        $stmt = $db->prepare("
            INSERT INTO countries(qid, label_ru, label_en, description_ru, iso_alpha2, updated_at)
            VALUES(:qid, :label_ru, :label_en, :desc_ru, :iso, :ts)
            ON CONFLICT(qid) DO UPDATE SET
                label_ru=excluded.label_ru, label_en=excluded.label_en,
                description_ru=excluded.description_ru, iso_alpha2=excluded.iso_alpha2,
                updated_at=excluded.updated_at
        ");
        $stmt->execute([
            'qid' => $qid, 'label_ru' => $labelRu, 'label_en' => $labelEn,
            'desc_ru' => $descRu, 'iso' => $iso, 'ts' => $now,
        ]);

        $db->prepare("DELETE FROM indicators WHERE country_qid = ?")->execute([$qid]);
        $db->prepare("DELETE FROM persons WHERE country_qid = ?")->execute([$qid]);

        foreach (($entity['claims']['P1082'] ?? []) as $claim) {
            insertIndicator($db, $qid, 'P1082', $claim, 'person');
        }

        foreach (($entity['claims']['P2046'] ?? []) as $claim) {
            insertIndicator($db, $qid, 'P2046', $claim, 'km2');
        }

        foreach (($entity['claims']['P2131'] ?? []) as $claim) {
            insertIndicator($db, $qid, 'P2131', $claim, 'usd');
        }

        foreach (($entity['claims']['P35'] ?? []) as $claim) {
            insertPerson($db, $qid, 'head_of_state', $claim);
        }
        foreach (($entity['claims']['P6'] ?? []) as $claim) {
            insertPerson($db, $qid, 'head_of_government', $claim);
        }

        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function insertIndicator(PDO $db, string $qid, string $property, array $claim, string $unit): void {
    $amount = $claim['mainsnak']['datavalue']['value']['amount'] ?? null;
    if ($amount === null) return;
    $year = extractYear($claim['qualifiers']['P585'] ?? []);
    [$srcUrl, $srcLabel] = extractReference($claim['references'] ?? []);

    $db->prepare("
        INSERT INTO indicators(country_qid, property, value, unit, year, source_url, source_label, loaded_at)
        VALUES(:qid, :prop, :val, :unit, :year, :src_url, :src_label, :ts)
    ")->execute([
        'qid' => $qid, 'prop' => $property, 'val' => (float)ltrim($amount, '+'),
        'unit' => $unit, 'year' => $year, 'src_url' => $srcUrl,
        'src_label' => $srcLabel, 'ts' => time(),
    ]);
}

function insertPerson(PDO $db, string $qid, string $role, array $claim): void {
    $personQid = $claim['mainsnak']['datavalue']['value']['id'] ?? null;
    if (!$personQid) return;
    $start = extractDate($claim['qualifiers']['P580'] ?? []);
    $end   = extractDate($claim['qualifiers']['P582'] ?? []);

    $db->prepare("
        INSERT INTO persons(country_qid, role, person_qid, label_ru, start_date, end_date, loaded_at)
        VALUES(:qid, :role, :pqid, :label, :start, :end, :ts)
    ")->execute([
        'qid' => $qid, 'role' => $role, 'pqid' => $personQid,
        'label' => $personQid, 'start' => $start, 'end' => $end, 'ts' => time(),
    ]);
}

function httpGetJson(string $url, array $headers = []): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERAGENT => USER_AGENT,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 429) {
        $retry = 60;
        logMsg("429 Too Many Requests, ждём {$retry}с");
        sleep($retry);
        return httpGetJson($url, $headers);
    }
    if ($code !== 200) {
        throw new RuntimeException("HTTP $code для $url");
    }
    return json_decode($body, true) ?: [];
}

function extractYear(array $qualifiers): ?int {
    if (empty($qualifiers)) return null;
    $t = $qualifiers[0]['datavalue']['value']['time'] ?? null;
    return $t ? (int)substr($t, 1, 4) : null;
}

function extractDate(array $qualifiers): ?string {
    if (empty($qualifiers)) return null;
    $t = $qualifiers[0]['datavalue']['value']['time'] ?? null;
    return $t ? substr($t, 1, 10) : null;
}

function extractReference(array $refs): array {
    foreach ($refs as $ref) {
        foreach (($ref['snaks']['P854'] ?? []) as $snak) {
            $url = $snak['datavalue']['value'] ?? null;
            if ($url) return [$url, null];
        }
    }
    return [null, null];
}

function firstStringValue(array $claims): ?string {
    foreach ($claims as $c) {
        $v = $c['mainsnak']['datavalue']['value'] ?? null;
        if (is_string($v)) return $v;
    }
    return null;
}

function logMsg(string $msg): void {
    $line = date('Y-m-d H:i:s') . " $msg\n";
    file_put_contents(__DIR__ . '/data/update.log', $line, FILE_APPEND);
    echo $line;
}

function resolvePersonLabels(PDO $db): void {
    $stmt = $db->query("
        SELECT DISTINCT person_qid 
        FROM persons 
        WHERE person_qid IS NOT NULL 
          AND (label_ru IS NULL OR label_ru = '' OR label_ru = person_qid)
    ");
    $qids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    logMsg("Неразрешённых персон: " . count($qids));

    if (empty($qids)) return;

    $chunks = array_chunk($qids, 5);
    $resolved = 0;

    foreach ($chunks as $chunk) {
        try {
            $entities = fetchEntitiesBatch($chunk);
        } catch (Throwable $e) {
            logMsg("Ошибка при запросе персон: " . $e->getMessage());
            continue;
        }

        foreach ($entities as $qid => $entity) {
            $labelRu = $entity['labels']['ru']['value'] 
                    ?? $entity['labels']['en']['value'] 
                    ?? null;
            if (!$labelRu) continue;

            $db->prepare("
                UPDATE persons 
                SET label_ru = ? 
                WHERE person_qid = ? 
                  AND (label_ru IS NULL OR label_ru = '' OR label_ru = person_qid)
            ")->execute([$labelRu, $qid]);
            $resolved++;
        }

        unset($entities, $entity);
        gc_collect_cycles();

        usleep(REQUEST_DELAY_US);
    }

    logMsg("Разрешено имён персон: $resolved");
}
