<?php

namespace App\Support;

/** Names of the game that are not in the database */
class GameData
{
    /** FBI */
    private const SECRET_FACTION = 11;

    /** @var array<string, array<mixed>> */
    private static array $files = [];

    /** Name of a vehicle by the number of its model */
    public static function vehicleName(int $model): string
    {
        return self::file('vehicles')['names'][$model] ?? "модель {$model}";
    }

    /** Class of a vehicle by the number of its model */
    public static function vehicleType(int $model): string
    {
        return self::file('vehicles')['types'][$model] ?? '-';
    }

    /** HTML colour without "#" by the number of the colour in the game */
    public static function vehicleColor(int $color): string
    {
        return self::file('vehicles')['colors'][$color] ?? '000000';
    }

    /** Name of a faction. For the administrators and the player: also a secret one. */
    public static function faction(int $faction): string
    {
        return self::file('factions')[$faction] ?? '-';
    }

    /** The sites do not tell others who works for the FBI */
    public static function publicFaction(int $faction): string
    {
        return $faction === self::SECRET_FACTION ? '-' : self::faction($faction);
    }

    /** Name of a rank inside of a faction */
    public static function rank(int $faction, int $rank): string
    {
        $ranks = self::file('ranks')[$faction] ?? [];

        return $ranks[$rank] ?? $ranks[1] ?? '-';
    }

    /** The rank as other players see it */
    public static function publicRank(int $faction, int $rank): string
    {
        return $faction === self::SECRET_FACTION ? '-' : self::rank($faction, $rank);
    }

    /** Name of a job */
    public static function job(int $job): string
    {
        return self::file('jobs')[$job] ?? '-';
    }

    /** @return array<int, array{0: int, 1: int, 2: float, 3: int, 4: bool}> */
    public static function shopCars(): array
    {
        return self::file('shopcars');
    }

    /**
     * The number and the names of the vehicles in one line
     *
     * @param  iterable<object>  $vehicles
     */
    public static function vehicleList(iterable $vehicles): string
    {
        $names = [];
        foreach ($vehicles as $vehicle) {
            $names[] = self::vehicleName($vehicle->Model);
        }

        return $names ? count($names).': '.implode(', ', $names) : 'нет';
    }

    /**
     * A file of resources/data, read once per request
     *
     * @return array<mixed>
     */
    private static function file(string $name): array
    {
        return self::$files[$name] ??= require resource_path("data/{$name}.php");
    }
}
