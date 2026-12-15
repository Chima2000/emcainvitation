<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * World admin divisions for profile location fields.
 *
 * Tanzania keeps the richer local ward dataset. Other countries load per-country
 * JSON shaped like Tanzania: region → districts → wards.
 */
class WorldLocations
{
    public const string Manual = '__manual__';

    public const string Tanzania = 'Tanzania';

    /**
     * @var list<array{name: string, iso2: string}>|null
     */
    private static ?array $countries = null;

    /**
     * @var array<string, array<string, array{districts: array<string, array{wards: list<string>}>}>>
     */
    private static array $countryTrees = [];

    /**
     * @var array<string, list<string>>|null
     */
    private static ?array $aliases = null;

    /**
     * @return list<array{name: string, iso2: string}>
     */
    public static function countries(): array
    {
        if (self::$countries !== null) {
            return self::$countries;
        }

        $path = public_path('data/locations/countries.json');

        if (! is_file($path)) {
            throw new RuntimeException('The world countries dataset is missing.');
        }

        $countries = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($countries)) {
            throw new RuntimeException('The world countries dataset is invalid.');
        }

        /** @var list<array{name: string, iso2: string}> $countries */
        self::$countries = $countries;

        return self::$countries;
    }

    /**
     * @return list<string>
     */
    public static function countryNames(): array
    {
        return array_values(array_map(
            static fn (array $country): string => $country['name'],
            self::countries(),
        ));
    }

    public static function iso2ForCountry(string $countryName): ?string
    {
        foreach (self::countries() as $country) {
            if (strcasecmp($country['name'], $countryName) === 0) {
                return strtoupper($country['iso2']);
            }
        }

        return null;
    }

    /**
     * Names a person might type for this country, including the full official form.
     *
     * @return list<string>
     */
    public static function searchLabels(string $countryName): array
    {
        $labels = [$countryName];
        $iso2 = self::iso2ForCountry($countryName);

        if ($iso2 !== null) {
            foreach (self::aliases()[$iso2] ?? [] as $alias) {
                $labels[] = $alias;
            }
        }

        $folded = self::fold($countryName);

        if (! str_contains($folded, 'republic')) {
            $labels[] = 'Republic of '.$countryName;
            $labels[] = 'United Republic of '.$countryName;
        }

        return array_values(array_unique($labels));
    }

    public static function searchText(string $countryName): string
    {
        return implode(' | ', self::searchLabels($countryName));
    }

    /**
     * @return list<string>
     */
    public static function matchingCountryNames(?string $query, int $limit = 250): array
    {
        $names = self::countryNames();
        $needle = self::fold((string) $query);

        if ($needle !== '') {
            $names = array_values(array_filter(
                $names,
                static function (string $name) use ($needle): bool {
                    foreach (self::searchLabels($name) as $label) {
                        if (str_contains(self::fold($label), $needle)) {
                            return true;
                        }
                    }

                    return false;
                },
            ));
        }

        sort($names, SORT_NATURAL | SORT_FLAG_CASE);

        return array_slice($names, 0, max(1, $limit));
    }

    /**
     * @return array<string, array{districts: array<string, array{wards: list<string>}>}>
     */
    public static function treeForCountry(string $countryName): array
    {
        if ($countryName === self::Tanzania) {
            return TanzaniaLocations::data();
        }

        $iso2 = self::iso2ForCountry($countryName);

        if ($iso2 === null) {
            return [];
        }

        if (isset(self::$countryTrees[$iso2])) {
            return self::$countryTrees[$iso2];
        }

        $path = public_path('data/locations/countries/'.$iso2.'.json');

        if (! is_file($path)) {
            self::$countryTrees[$iso2] = [];

            return [];
        }

        $tree = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($tree)) {
            throw new RuntimeException("The location dataset for {$iso2} is invalid.");
        }

        /** @var array<string, array{districts: array<string, array{wards: list<string>}>}> $tree */
        self::$countryTrees[$iso2] = $tree;

        return self::$countryTrees[$iso2];
    }

    public static function hasTree(string $countryName): bool
    {
        return self::treeForCountry($countryName) !== [];
    }

    /**
     * @return list<string>
     */
    public static function regions(string $countryName): array
    {
        return array_keys(self::treeForCountry($countryName));
    }

    /**
     * @return list<string>
     */
    public static function districts(string $countryName, ?string $region): array
    {
        if ($region === null || $region === '' || $region === self::Manual) {
            return [];
        }

        return array_keys(self::treeForCountry($countryName)[$region]['districts'] ?? []);
    }

    /**
     * @return list<string>
     */
    public static function wards(string $countryName, ?string $region, ?string $district): array
    {
        if (
            $region === null || $region === '' || $region === self::Manual
            || $district === null || $district === '' || $district === self::Manual
        ) {
            return [];
        }

        return self::treeForCountry($countryName)[$region]['districts'][$district]['wards'] ?? [];
    }

    /**
     * Stable key for matching a typed place to a street file.
     */
    public static function placeKey(?string $name): string
    {
        $name = mb_strtolower(trim((string) $name));
        $name = preg_replace('/\s+(district|city|county|region|municipality|province)$/u', '', $name) ?? $name;
        $name = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name) ?? $name;
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

        return trim($name);
    }

    public static function placeFileKey(?string $name): string
    {
        $key = str_replace(' ', '-', self::placeKey($name));

        return $key === '-' ? '' : $key;
    }

    /**
     * Street names for the closest matching place: ward, then district, then region.
     *
     * @return list<string>
     */
    public static function streets(string $countryName, ?string $region, ?string $district, ?string $ward): array
    {
        $iso2 = self::iso2ForCountry($countryName);

        if ($iso2 === null) {
            return [];
        }

        foreach ([$ward, $district, $region, $countryName] as $place) {
            $fileKey = self::placeFileKey($place);

            if ($fileKey === '') {
                continue;
            }

            $streets = self::streetNames($iso2, $fileKey);

            if ($streets !== []) {
                return $streets;
            }
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private static function streetNames(string $iso2, string $fileKey): array
    {
        $loose = public_path('data/locations/streets/'.$iso2.'/'.$fileKey.'.json.gz');
        $compressed = null;

        if (is_file($loose)) {
            $compressed = file_get_contents($loose);
        } else {
            $zipPath = public_path('data/locations/streets/'.$iso2.'.zip');

            if (! is_file($zipPath)) {
                return [];
            }

            $zip = new \ZipArchive;

            if ($zip->open($zipPath) !== true) {
                return [];
            }

            $compressed = $zip->getFromName($fileKey.'.json.gz');
            $zip->close();

            if ($compressed === false) {
                return [];
            }
        }

        $streets = json_decode(gzdecode((string) $compressed), true);

        if (! is_array($streets)) {
            return [];
        }

        return array_values(array_filter($streets, 'is_string'));
    }

    /**
     * @param  list<string>  $values
     * @return list<string>
     */
    public static function filterValues(array $values, ?string $query, int $limit = 100): array
    {
        $query = trim((string) $query);

        if ($query !== '') {
            $needle = mb_strtolower($query);
            $values = array_values(array_filter(
                $values,
                static fn (string $value): bool => str_contains(mb_strtolower($value), $needle),
            ));
        }

        sort($values, SORT_NATURAL | SORT_FLAG_CASE);

        return array_slice($values, 0, max(1, $limit));
    }

    /**
     * @return array<string, list<string>>
     */
    private static function aliases(): array
    {
        if (self::$aliases !== null) {
            return self::$aliases;
        }

        $path = public_path('data/locations/country-aliases.json');

        if (! is_file($path)) {
            self::$aliases = [];

            return self::$aliases;
        }

        $aliases = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        self::$aliases = is_array($aliases) ? $aliases : [];

        return self::$aliases;
    }

    private static function fold(string $value): string
    {
        $value = mb_strtolower(trim($value));

        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($value, \Normalizer::FORM_D);

            if (is_string($normalized)) {
                $stripped = preg_replace('/\p{M}/u', '', $normalized);
                $value = is_string($stripped) ? $stripped : $value;
            }
        }

        $folded = preg_replace('/[^a-z0-9]+/u', ' ', $value);

        return trim(is_string($folded) ? $folded : $value);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, array<mixed>|string>
     */
    public static function rules(array $input, bool $required): array
    {
        $hasLocationData = TanzaniaLocations::hasLocationData($input);
        $requireLocation = $required || $hasLocationData;
        $fieldRule = $requireLocation ? 'required' : 'nullable';
        $country = is_string($input['country'] ?? null) ? $input['country'] : null;
        $region = is_string($input['region'] ?? null) ? $input['region'] : null;
        $district = is_string($input['district'] ?? null) ? $input['district'] : null;

        $countryOptions = [...self::countryNames(), self::Manual];
        $regions = $country && $country !== self::Manual
            ? [...self::regions($country), self::Manual]
            : [self::Manual];
        $districts = $country && $country !== self::Manual && $region !== self::Manual
            ? [...self::districts($country, $region), self::Manual]
            : [self::Manual];
        $wards = $country && $country !== self::Manual && $region !== self::Manual && $district !== self::Manual
            ? [...self::wards($country, $region, $district), self::Manual]
            : [self::Manual];

        return [
            'country' => [$fieldRule, 'string', Rule::in($countryOptions)],
            'country_manual' => ['required_if:country,'.self::Manual, 'nullable', 'string', 'max:100'],
            'region' => [$fieldRule, 'string', Rule::in($regions)],
            'region_manual' => ['required_if:region,'.self::Manual, 'nullable', 'string', 'max:120'],
            'district' => [$fieldRule, 'string', Rule::in($districts)],
            'district_manual' => ['required_if:district,'.self::Manual, 'nullable', 'string', 'max:120'],
            'ward' => [$fieldRule, 'string', Rule::in($wards)],
            'ward_manual' => ['required_if:ward,'.self::Manual, 'nullable', 'string', 'max:120'],
            'street' => [$fieldRule, 'string', 'max:180'],
            'address_line' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string|null>
     */
    public static function normalize(array $input): array
    {
        return TanzaniaLocations::normalize($input);
    }
}
