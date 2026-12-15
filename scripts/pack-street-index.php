<?php

/**
 * Pack per-place street files into one zip per country, then remove the loose files.
 */

declare(strict_types=1);

$root = dirname(__DIR__).'/public/data/locations/streets';
$dirs = glob($root.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [];
$packed = 0;

foreach ($dirs as $dir) {
    $iso2 = basename($dir);
    $files = glob($dir.DIRECTORY_SEPARATOR.'*.json.gz') ?: [];

    if ($files === []) {
        @rmdir($dir);

        continue;
    }

    $zipPath = $root.DIRECTORY_SEPARATOR.$iso2.'.zip';

    if (is_file($zipPath)) {
        unlink($zipPath);
    }

    $zip = new ZipArchive;

    if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
        fwrite(STDERR, "could not open {$iso2}.zip\n");

        continue;
    }

    foreach ($files as $file) {
        $zip->addFile($file, basename($file));
    }

    $zip->close();

    $check = new ZipArchive;

    if ($check->open($zipPath) !== true || $check->numFiles !== count($files)) {
        $count = $check->numFiles;
        $check->close();
        fwrite(STDERR, "{$iso2} zip has {$count} files, expected ".count($files)."\n");

        continue;
    }

    $check->close();

    foreach ($files as $file) {
        unlink($file);
    }

    @rmdir($dir);
    $packed++;
    echo "{$iso2} ".count($files)."\n";
}

echo "Packed {$packed} countries.\n";
