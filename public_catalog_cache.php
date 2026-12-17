<?php

require_once __DIR__ . '/backend_config.php';
require_once __DIR__ . '/care_category_matching.php';

function rawCatalogCachePath(): string
{
    return __DIR__ . '/cache/catalog-raw-' . hash('sha256', EVERSHOP_GRAPHQL_URL) . '.json';
}

function categoryCatalogCachePath(string $slug): string
{
    $climate = canonicalClimateCollection($slug);
    $magic = canonicalSeeTheMagicCollection($slug);
    $slug = canonicalCareCategory($slug) ?? $climate ?? $magic ?? $slug;
    $version = $climate ? 'v20' : ($magic ? 'v16' : NIVIS_CATEGORY_CACHE_VERSION);
    return __DIR__ . '/cache/category-products-' . $version . '-' . $slug . '.json';
}

function outputCategoryCatalogSnapshot(string $category): void
{
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($category)), '-');
    if ($slug === '' || strlen($slug) > 150) {
        return;
    }

    $snapshot = readPublicCatalogJson(categoryCatalogCachePath($slug));
    if (!empty($snapshot['products']) && is_array($snapshot['products'])) {
        echo '<script type="application/json" id="categoryCatalogSnapshot">',
            json_encode($snapshot, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE), '</script>';
    }
}

function readPublicCatalogJson(string $path): ?array
{
    $raw = @file_get_contents($path);
    $data = $raw === false ? null : json_decode($raw, true);
    return is_array($data) ? $data : null;
}

function writePublicCatalogJson(string $path, array $data): void
{
    $json = json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        return;
    }

    $temporary = @tempnam(dirname($path), 'catalog-');
    if ($temporary === false) {
        return;
    }

    try {
        if (@file_put_contents($temporary, $json) === strlen($json)) {
            @rename($temporary, $path);
        }
    } finally {
        if (is_file($temporary)) {
            @unlink($temporary);
        }
    }
}

function cachedPublicCatalog(string $path, int $ttl, callable $fetch, bool $forceRefresh = false): ?array
{
    $snapshot = readPublicCatalogJson($path);
    if (!$forceRefresh && ($snapshot['expires'] ?? 0) > time() && isset($snapshot['result'])) {
        return $snapshot['result'];
    }

    // Keep the last complete snapshot readable while one process refreshes it.
    $lock = @fopen($path . '.lock', 'c');
    if ($lock === false) {
        return $fetch() ?? ($forceRefresh ? null : ($snapshot['result'] ?? null));
    }

    try {
        $saved = $snapshot['result'] ?? null;
        $mode = !$forceRefresh && $saved !== null ? LOCK_EX | LOCK_NB : LOCK_EX;
        if (!flock($lock, $mode)) {
            return $saved;
        }

        $snapshot = readPublicCatalogJson($path);
        if (!$forceRefresh && ($snapshot['expires'] ?? 0) > time() && isset($snapshot['result'])) {
            return $snapshot['result'];
        }

        $result = $fetch();
        if ($result === null) {
            return $forceRefresh ? null : ($snapshot['result'] ?? $saved);
        }

        writePublicCatalogJson($path, ['expires' => time() + $ttl, 'result' => $result]);
        return $result;
    } finally {
        fclose($lock);
    }
}
