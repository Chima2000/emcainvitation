<?php

/**
 * Build searchable street lists from OpenStreetMap extracts.
 *
 * Source: https://files.openstreetdata.org/addresses/{ISO}-streets.tsv.gz
 * License: ODbL. Credit OpenStreetMap contributors.
 */

declare(strict_types=1);

use App\Support\WorldLocations;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Http;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

ini_set('memory_limit', '1024M');

$countries = WorldLocations::countries();
$outRoot = dirname(__DIR__).'/public/data/locations/streets';
$tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'emca-streets';

@mkdir($outRoot, 0777, true);
@mkdir($tmp, 0777, true);

$written = 0;
$bytes = 0;
$skipped = 0;

foreach ($countries as $country) {
    $iso2 = strtoupper($country['iso2']);
    $gzPath = $tmp.DIRECTORY_SEPARATOR.$iso2.'.tsv.gz';

    if (! is_file($gzPath) || filesize($gzPath) < 20) {
        $response = Http::timeout(180)
            ->withHeaders(['Accept' => 'application/gzip'])
            ->get('https://files.openstreetdata.org/addresses/'.$iso2.'-streets.tsv.gz');

        if (! $response->successful() || ! str_starts_with($response->body(), "\x1f\x8b")) {
            echo "skip {$iso2}\n";
            $skipped++;

            continue;
        }

        file_put_contents($gzPath, $response->body());
    }

    $handle = gzopen($gzPath, 'rb');

    if ($handle === false) {
        echo "unreadable {$iso2}\n";
        $skipped++;

        continue;
    }

    $header = fgetcsv($handle, 0, "\t", '"', '\\');
    $column = is_array($header) ? array_flip($header) : [];
    $places = [];

    $cell = static function (array $row, array $column, string $name): string {
        if (! isset($column[$name])) {
            return '';
        }

        return trim((string) ($row[$column[$name]] ?? ''));
    };

    while (($row = fgetcsv($handle, 0, "\t", '"', '\\')) !== false) {
        $street = $cell($row, $column, 'street_name');
        $place = $cell($row, $column, 'city');

        if ($place === '') {
            $place = $cell($row, $column, 'suburb');
        }

        if ($place === '') {
            $place = $cell($row, $column, 'province');
        }

        if ($place === '') {
            $place = $cell($row, $column, 'state');
        }

        if ($place === '') {
            $place = $country['name'];
        }

        $fileKey = WorldLocations::placeFileKey($place);

        if ($street === '' || $fileKey === '') {
            continue;
        }

        $places[$fileKey][$street] = true;
    }

    gzclose($handle);

    $countryDir = $outRoot.DIRECTORY_SEPARATOR.$iso2;
    @mkdir($countryDir, 0777, true);

    foreach ($places as $fileKey => $streets) {
        $names = array_keys($streets);
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);
        $payload = gzencode(json_encode($names, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 9);
        $path = $countryDir.DIRECTORY_SEPARATOR.$fileKey.'.json.gz';
        file_put_contents($path, $payload);
        $written++;
        $bytes += strlen($payload);
    }

    echo $iso2.' '.count($places)." places\n";
    unset($places);
}

echo "Wrote {$written} street lists ({$bytes} bytes). Skipped {$skipped} countries.\n";
