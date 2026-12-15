<?php

/**
 * Replace East African country trees with region → district → ward lists.
 *
 * Source: Open Admin Data (CC BY 4.0), https://openadmindata.org/
 * Tanzania is left on the local ward file.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$countriesPath = $root.'/public/data/locations/countries.json';
$outDir = $root.'/public/data/locations/countries';
$aliasPath = $root.'/public/data/locations/country-aliases.json';

/** @var list<string> $codes Region, district, and the deepest local level. Tanzania stays local. */
$codes = ['bi', 'cd', 'dj', 'er', 'et', 'ke', 'rw', 'so', 'ss', 'ug'];

/**
 * @return array<string, mixed>
 */
function loadJson(string $url): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'oad');

    if ($tmp === false) {
        throw new RuntimeException('Could not create a temporary download file.');
    }

    $command = 'curl.exe -fsSL '.escapeshellarg($url).' -o '.escapeshellarg($tmp);
    exec($command, $output, $code);
    $body = is_file($tmp) ? file_get_contents($tmp) : false;
    @unlink($tmp);

    if ($code !== 0 || ! is_string($body) || $body === '') {
        throw new RuntimeException("Download failed for {$url}");
    }

    $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    if (! is_array($payload)) {
        throw new RuntimeException("Invalid JSON from {$url}");
    }

    return $payload;
}

function placeName(array $row): string
{
    $name = trim((string) ($row['name_en'] ?? ''));

    if ($name === '') {
        $name = trim((string) ($row['name_local'] ?? ''));
    }

    $letters = preg_replace('/[^\p{L}]+/u', '', $name) ?? '';

    if ($letters !== '' && mb_strtoupper($letters) === $letters && mb_strtolower($letters) !== $letters) {
        return mb_convert_case(mb_strtolower($name), MB_CASE_TITLE, 'UTF-8');
    }

    return $name;
}

$index = loadJson('https://api.openadmindata.org/api/v1/countries.json');
$ours = json_decode(file_get_contents($countriesPath), true, 512, JSON_THROW_ON_ERROR);
$canonical = [];

foreach ($ours as $country) {
    $canonical[strtoupper((string) $country['iso2'])] = (string) $country['name'];
}

$aliases = [];

foreach ($index['countries'] as $country) {
    $iso = strtoupper((string) ($country['code'] ?? ''));
    $name = $canonical[$iso] ?? trim((string) ($country['name_en'] ?? ''));
    $extra = [];

    foreach (['name_en', 'name_local'] as $key) {
        $candidate = trim((string) ($country[$key] ?? ''));

        if ($candidate !== '' && strcasecmp($candidate, $name) !== 0) {
            $extra[$candidate] = $candidate;
        }
    }

    if ($extra !== []) {
        $aliases[$iso] = array_values($extra);
    }
}

ksort($aliases);
file_put_contents($aliasPath, json_encode($aliases, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT).PHP_EOL);

foreach ($codes as $code) {
    $payload = loadJson('https://api.openadmindata.org/api/v1/countries/'.$code.'.json');
    $levels = array_column($payload['meta']['levels'] ?? [], 'key');
    $regionLevel = $levels[0] ?? null;
    $districtLevel = $levels[1] ?? null;
    $wardLevel = count($levels) > 2 ? $levels[count($levels) - 1] : null;
    $byId = [];

    foreach ($payload['data'] as $level => $rows) {
        foreach ($rows as $row) {
            $byId[$row['id']] = $row + ['_level' => $level];
        }
    }

    $tree = [];

    foreach ($payload['data'][$regionLevel] ?? [] as $row) {
        $region = placeName($row);

        if ($region !== '') {
            $tree[$region] = ['districts' => []];
        }
    }

    foreach ($payload['data'][$districtLevel] ?? [] as $row) {
        $district = placeName($row);
        $parent = $byId[$row['parent_id'] ?? ''] ?? null;
        $region = is_array($parent) ? placeName($parent) : '';

        if ($district === '' || $region === '' || ! isset($tree[$region])) {
            continue;
        }

        $tree[$region]['districts'][$district] = ['wards' => []];
    }

    if ($wardLevel !== null) {
        foreach ($payload['data'][$wardLevel] ?? [] as $row) {
            $ward = placeName($row);
            $cursor = $byId[$row['parent_id'] ?? ''] ?? null;
            $guard = 0;

            while (is_array($cursor) && ($cursor['_level'] ?? '') !== $districtLevel && $guard < 6) {
                $cursor = $byId[$cursor['parent_id'] ?? ''] ?? null;
                $guard++;
            }

            if ($ward === '' || ! is_array($cursor)) {
                continue;
            }

            $district = placeName($cursor);
            $regionRow = $byId[$cursor['parent_id'] ?? ''] ?? null;
            $region = is_array($regionRow) ? placeName($regionRow) : '';

            if ($region === '' || $district === '' || ! isset($tree[$region]['districts'][$district])) {
                continue;
            }

            $tree[$region]['districts'][$district]['wards'][$ward] = $ward;
        }
    }

    ksort($tree, SORT_NATURAL | SORT_FLAG_CASE);
    $regions = 0;
    $districts = 0;
    $wards = 0;

    foreach ($tree as $region => $node) {
        $regions++;
        ksort($tree[$region]['districts'], SORT_NATURAL | SORT_FLAG_CASE);

        foreach ($tree[$region]['districts'] as $district => $bucket) {
            $districts++;
            $names = array_keys($bucket['wards']);
            sort($names, SORT_NATURAL | SORT_FLAG_CASE);
            $tree[$region]['districts'][$district]['wards'] = $names;
            $wards += count($names);
        }
    }

    $iso = strtoupper($code);
    file_put_contents(
        $outDir.'/'.$iso.'.json',
        json_encode($tree, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
    );

    echo "{$iso} regions={$regions} districts={$districts} wards={$wards}\n";
}

echo "Wrote aliases to {$aliasPath}\n";
