<?php

namespace App\Support;

/** Names of the game that are not in the database */
class GameData
{
    private const SECRET_FACTION = 11;

    /** @var array<string, array<mixed>> */
    private static array $files = [];

    public static function vehicleName(int $model): string
    {
        return self::file('vehicles')['names'][$model] ?? "модель {$model}";
    }

    public static function vehicleType(int $model): string
    {
        return self::file('vehicles')['types'][$model] ?? '-';
    }

    public static function vehicleColor(int $color): string
    {
        return self::file('vehicles')['colors'][$color] ?? '000000';
    }

    public static function faction(int $faction): string
    {
        return self::file('factions')[$faction] ?? '-';
    }

    /** The sites do not tell others who works for the FBI */
    public static function publicFaction(int $faction): string
    {
        return $faction === self::SECRET_FACTION ? '-' : self::faction($faction);
    }

    public static function rank(int $faction, int $rank): string
    {
        $ranks = self::file('ranks')[$faction] ?? [];

        return $ranks[$rank] ?? $ranks[1] ?? '-';
    }

    public static function publicRank(int $faction, int $rank): string
    {
        return $faction === self::SECRET_FACTION ? '-' : self::rank($faction, $rank);
    }

    public static function job(int $job): string
    {
        return self::file('jobs')[$job] ?? '-';
    }

    /** @return array<int, array{0: int, 1: int, 2: float, 3: int, 4: bool}> */
    public static function shopCars(): array
    {
        return self::file('shopcars');
    }

    /** @param iterable<object> $vehicles */
    public static function vehicleList(iterable $vehicles): string
    {
        $names = [];
        foreach ($vehicles as $vehicle) {
            $names[] = self::vehicleName($vehicle->Model);
        }

        return $names ? count($names).': '.implode(', ', $names) : 'нет';
    }

    /** @return array<mixed> */
    private static function file(string $name): array
    {
        return self::$files[$name] ??= require resource_path("data/{$name}.php");
    }
}
