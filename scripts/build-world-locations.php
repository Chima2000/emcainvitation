<?php

/**
 * Build public/data/locations datasets from CSC JSON dumps in storage/app.
 *
 * Prefers countries+states+cities.json when present; otherwise countries + states.
 */

declare(strict_types=1);

$base = dirname(__DIR__);
$storage = $base.'/storage/app';
$outDir = $base.'/public/data/locations';
$countriesDir = $outDir.'/countries';

@mkdir($countriesDir, 0777, true);

$nestedPath = $storage.'/csc-countries-states-cities.json';
$countriesPath = $storage.'/csc-countries.json';
$statesPath = $storage.'/csc-states.json';
$countiesPath = $storage.'/csc-counties.json';

/**
 * @return array{name: string, iso2: string, tree: array<string, array{districts: array<string, array{wards: list<string>}>}>}
 */
function emptyCountry(string $name, string $iso2): array
{
    return [
        'name' => $name,
        'iso2' => strtoupper($iso2),
        'tree' => [],
    ];
}

/** @var array<string, array{name: string, iso2: string, tree: array<string, array{districts: array<string, array{wards: list<string>}>}>}> $byIso */
$byIso = [];

$nested = null;

if (is_file($nestedPath) && filesize($nestedPath) > 1_000_000) {
    try {
        $nested = json_decode(file_get_contents($nestedPath), true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        echo "Nested cities dump is incomplete; falling back to countries + states.\n";
        $nested = null;
    }
}

if (is_array($nested)) {
    echo "Loading nested countries+states+cities…\n";

    foreach ($nested as $country) {
        $iso2 = strtoupper((string) ($country['iso2'] ?? ''));
        $name = trim((string) ($country['name'] ?? ''));

        if ($iso2 === '' || $name === '') {
            continue;
        }

        $tree = [];

        foreach ($country['states'] ?? [] as $state) {
            $region = trim((string) ($state['name'] ?? ''));

            if ($region === '') {
                continue;
            }

            $districts = [];

            foreach ($state['cities'] ?? [] as $city) {
                $district = trim((string) ($city['name'] ?? ''));

                if ($district === '') {
                    continue;
                }

                $districts[$district] = ['wards' => []];
            }

            ksort($districts, SORT_NATURAL | SORT_FLAG_CASE);
            $tree[$region] = ['districts' => $districts];
        }

        ksort($tree, SORT_NATURAL | SORT_FLAG_CASE);
        $byIso[$iso2] = [
            'name' => $name,
            'iso2' => $iso2,
            'tree' => $tree,
        ];
    }
} else {
    echo "Loading countries + states (+ counties if present)…\n";
    $countries = json_decode(file_get_contents($countriesPath), true, 512, JSON_THROW_ON_ERROR);
    $states = json_decode(file_get_contents($statesPath), true, 512, JSON_THROW_ON_ERROR);
    $counties = is_file($countiesPath) && filesize($countiesPath) > 1000
        ? json_decode(file_get_contents($countiesPath), true, 512, JSON_THROW_ON_ERROR)
        : [];

    foreach ($countries as $country) {
        $iso2 = strtoupper((string) ($country['iso2'] ?? ''));
        $name = trim((string) ($country['name'] ?? ''));

        if ($iso2 === '' || $name === '') {
            continue;
        }

        $byIso[$iso2] = emptyCountry($name, $iso2);
    }

    /** @var array<int, array{iso2: string, region: string}> $stateIndex */
    $stateIndex = [];

    foreach ($states as $state) {
        $iso2 = strtoupper((string) ($state['country_code'] ?? ''));
        $region = trim((string) ($state['name'] ?? ''));
        $stateId = (int) ($state['id'] ?? 0);

        if ($iso2 === '' || $region === '' || ! isset($byIso[$iso2])) {
            continue;
        }

        $byIso[$iso2]['tree'][$region] ??= ['districts' => []];
        $stateIndex[$stateId] = ['iso2' => $iso2, 'region' => $region];
    }

    foreach ($counties as $county) {
        $stateId = (int) ($county['state_id'] ?? 0);
        $district = trim((string) ($county['name'] ?? ''));

        if ($district === '' || ! isset($stateIndex[$stateId])) {
            continue;
        }

        $iso2 = $stateIndex[$stateId]['iso2'];
        $region = $stateIndex[$stateId]['region'];
        $byIso[$iso2]['tree'][$region]['districts'][$district] = ['wards' => []];
    }

    foreach ($byIso as $iso2 => $payload) {
        ksort($byIso[$iso2]['tree'], SORT_NATURAL | SORT_FLAG_CASE);

        foreach ($byIso[$iso2]['tree'] as $region => $node) {
            ksort($byIso[$iso2]['tree'][$region]['districts'], SORT_NATURAL | SORT_FLAG_CASE);
        }
    }
}

$countryList = [];

foreach ($byIso as $payload) {
    $countryList[] = [
        'name' => $payload['name'],
        'iso2' => $payload['iso2'],
    ];
}

usort($countryList, static fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

file_put_contents(
    $outDir.'/countries.json',
    json_encode($countryList, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
);

$written = 0;

foreach ($byIso as $iso2 => $payload) {
    if ($iso2 === 'TZ') {
        // Tanzania keeps the richer local ward dataset.
        continue;
    }

    if ($payload['tree'] === []) {
        continue;
    }

    file_put_contents(
        $countriesDir.'/'.$iso2.'.json',
        json_encode($payload['tree'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
    );
    $written++;
}

file_put_contents(
    $outDir.'/LICENSE.txt',
    "Location data derived from https://github.com/dr5hn/countries-states-cities-database\n"
    ."License: ODbL (see upstream repository).\n"
    ."Tanzania region/district/ward lists remain in public/data/tanzania-locations.json.\n",
);

echo 'Wrote '.count($countryList).' countries and '.$written." country trees to {$outDir}\n";
