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
