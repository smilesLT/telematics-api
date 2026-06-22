<?php

namespace App\Service;

class AvlNormalizer
{
    private const MAP = [
        '1'   => 'timestamp',
        '2'   => 'latitude',
        '3'   => 'longitude',
        '4'   => 'altitude',
        '24'  => 'speed',
        '239' => 'ignition',
        '240' => 'movement',
        '21'  => 'gsmSignal',
        '216' => 'totalOdometer',
        '86'  => 'engineTotalFuelUsed',
        '231' => 'vehicleRegistrationNumberPart1',
        '232' => 'vehicleRegistrationNumberPart2',
    ];

    public function normalize(array $io): array
    {
        $result = [];

        foreach ($io as $key => $value) {
            $stringKey = (string) $key;

            if (isset(self::MAP[$stringKey])) {
                $result[self::MAP[$stringKey]] = $value;
            } elseif (in_array($stringKey, self::MAP, true)) {
                $result[$stringKey] = $value;
            }
        }

        return $result;
    }
}
