<?php

namespace App\Game;

/** Names the game uses for its numbers, up to Legion. Translated through the language files. */
class Lore
{
    public const RACES = [
        1 => 'Human', 2 => 'Orc', 3 => 'Dwarf', 4 => 'Night Elf', 5 => 'Undead', 6 => 'Tauren', 7 => 'Gnome', 8 => 'Troll',
        9 => 'Goblin', 10 => 'Blood Elf', 11 => 'Draenei', 22 => 'Worgen', 24 => 'Pandaren', 25 => 'Pandaren', 26 => 'Pandaren',
        27 => 'Nightborne', 28 => 'Highmountain Tauren', 29 => 'Void Elf', 30 => 'Lightforged Draenei',
    ];

    public const CLASSES = [
        1 => 'Warrior', 2 => 'Paladin', 3 => 'Hunter', 4 => 'Rogue', 5 => 'Priest', 6 => 'Death Knight', 7 => 'Shaman',
        8 => 'Mage', 9 => 'Warlock', 10 => 'Monk', 11 => 'Druid', 12 => 'Demon Hunter',
    ];

    private const ALLIANCE = [1, 3, 4, 7, 11, 22, 25, 29, 30];

    private const HORDE = [2, 5, 6, 8, 9, 10, 26, 27, 28];

    public static function race(int $id): string
    {
        return __(self::RACES[$id] ?? 'Unknown');
    }

    public static function className(int $id): string
    {
        return __(self::CLASSES[$id] ?? 'Unknown');
    }

    public static function classKey(int $id): string
    {
        return str_replace(' ', '-', strtolower(self::CLASSES[$id] ?? 'unknown'));
    }

    /** "alliance", "horde" or "neutral" */
    public static function faction(int $race): string
    {
        return in_array($race, self::ALLIANCE, true) ? 'alliance' : (in_array($race, self::HORDE, true) ? 'horde' : 'neutral');
    }

    /** Copper as gold, silver and copper. */
    public static function money(int $copper): array
    {
        return ['gold' => intdiv($copper, 10000), 'silver' => intdiv($copper % 10000, 100), 'copper' => $copper % 100];
    }
}
