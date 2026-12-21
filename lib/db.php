<?php

function getDb(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dir = __DIR__ . '/../data';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $pdo = new PDO('sqlite:' . $dir . '/countries.db');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA journal_mode=WAL');
        $pdo->exec('PRAGMA foreign_keys=ON');
    }
    return $pdo;
}

function initSchema(): void {
    $db = getDb();
    $db->exec("
        CREATE TABLE IF NOT EXISTS countries (
            qid TEXT PRIMARY KEY,
            label_ru TEXT NOT NULL,
            label_en TEXT,
            description_ru TEXT,
            iso_alpha2 TEXT,
            continent TEXT,
            updated_at INTEGER NOT NULL
        );

        CREATE TABLE IF NOT EXISTS indicators (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            country_qid TEXT NOT NULL,
            property TEXT NOT NULL,           -- 'P1082', 'P2046', 'P2131'
            value REAL,
            unit TEXT,                        -- 'person', 'km2', 'usd'
            year INTEGER,                     -- год измерения
            source_url TEXT,                  -- ссылка на источник
            source_label TEXT,                -- название источника
            loaded_at INTEGER NOT NULL,
            FOREIGN KEY(country_qid) REFERENCES countries(qid)
        );
        CREATE INDEX IF NOT EXISTS idx_indicators_country ON indicators(country_qid, property);

        CREATE TABLE IF NOT EXISTS persons (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            country_qid TEXT NOT NULL,
            role TEXT NOT NULL,               -- 'head_of_state', 'head_of_government'
            person_qid TEXT NOT NULL,
            label_ru TEXT,
            start_date TEXT,
            end_date TEXT,                    -- NULL = действующий
            loaded_at INTEGER NOT NULL,
            FOREIGN KEY(country_qid) REFERENCES countries(qid)
        );
        CREATE INDEX IF NOT EXISTS idx_persons_current ON persons(country_qid, role, end_date);

        CREATE TABLE IF NOT EXISTS meta (
            key TEXT PRIMARY KEY,
            value TEXT
        );
    ");
}
