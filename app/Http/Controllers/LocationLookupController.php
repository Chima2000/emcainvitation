<?php

namespace App\Http\Controllers;

use App\Support\WorldLocations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationLookupController extends Controller
{
    public function countries(Request $request): JsonResponse
    {
        $names = WorldLocations::matchingCountryNames(
            $request->query('q'),
            (int) $request->integer('limit', 250),
        );

        return response()->json([
            'items' => array_map(
                static fn (string $name): array => [
                    'name' => $name,
                    'iso2' => WorldLocations::iso2ForCountry($name),
                    'has_tree' => WorldLocations::hasTree($name),
                ],
                $names,
            ),
        ]);
    }

    public function regions(Request $request): JsonResponse
    {
        $country = (string) $request->query('country', '');

        return response()->json([
            'items' => WorldLocations::filterValues(
                WorldLocations::regions($country),
                $request->query('q'),
                (int) $request->integer('limit', 200),
            ),
        ]);
    }

    public function districts(Request $request): JsonResponse
    {
        $country = (string) $request->query('country', '');
        $region = (string) $request->query('region', '');

        return response()->json([
            'items' => WorldLocations::filterValues(
                WorldLocations::districts($country, $region),
                $request->query('q'),
                (int) $request->integer('limit', 200),
            ),
        ]);
    }

    public function wards(Request $request): JsonResponse
    {
        $country = (string) $request->query('country', '');
        $region = (string) $request->query('region', '');
        $district = (string) $request->query('district', '');

        return response()->json([
            'items' => WorldLocations::filterValues(
                WorldLocations::wards($country, $region, $district),
                $request->query('q'),
                (int) $request->integer('limit', 200),
            ),
        ]);
    }

    public function streets(Request $request): JsonResponse
    {
        $country = (string) $request->query('country', '');
        $region = (string) $request->query('region', '');
        $district = (string) $request->query('district', '');
        $ward = (string) $request->query('ward', '');

        return response()->json([
            'items' => WorldLocations::filterValues(
                WorldLocations::streets($country, $region, $district, $ward),
                $request->query('q'),
                (int) $request->integer('limit', 40),
            ),
        ]);
    }
}
