<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');


/*  COHWOW - the archetypes of City of Heroes (its classes) and their powers

    read at page time from the world's tables, as the server does: mod_cityofheroes_archetype, _archetype_power, _powerset, _class_level, _schedule.
    a power's BuyRequires are in reverse Polish: "accesslevel char> 1 >=" is a game master's power and left out here, "accesslevel char> 0 >=" anyone's
*/
class CohArchetypes
{
    // the ids of the City of Heroes classes on this server (mw_class, world 2)
    public const IDS = array(
        1 => 'Class_Blaster',      2 => 'Class_Brute',        3 => 'Class_Controller', 4  => 'Class_Corruptor', 5  => 'Class_Defender', 6  => 'Class_Dominator',        7  => 'Class_Mastermind',
        8 => 'Class_Scrapper',    10 => 'Class_Stalker',     11 => 'Class_Tanker',     12 => 'Class_Peacebringer', 13 => 'Class_Warshade', 14 => 'Class_Arachnos_Soldier', 15 => 'Class_Arachnos_Widow'
    );

    // archetype.Side => [group on the list, whose they are, who unlocks them]
    public const SIDES = array(
        'Hero'            => ['Heroes',          'Heroes',   ''],
        'Villain'         => ['Villains',        'Villains', ''],
        'Kheldian'        => ['Epic archetypes', 'Heroes',   'hero'],
        'ArachnosSoldier' => ['Epic archetypes', 'Villains', 'villain'],
        'ArachnosWidow'   => ['Epic archetypes', 'Villains', 'villain']
    );
    public const EPIC_UNLOCK_LEVEL = 20;                    // COH_EPIC_UNLOCK_LEVEL of the server's module

    public const PATRON_BADGES     = ['SpidersKissPatron', 'TheStingerPatron', 'BloodInTheWaterPatron', 'MiragePatron'];

    private static $list = null;

    // [id => [class, name, side, origins, health at 1 and 50, ...]]
    public static function all() : array
    {
        if (self::$list !== null)
            return self::$list;

        self::$list = [];
        if (!DB::World()->selectCell('SHOW TABLES LIKE "mod_cityofheroes_archetype"'))
            return self::$list;

        $rows   = DB::World()->select('SELECT `ClassName` AS ARRAY_KEY, `DisplayName` AS `name`, `Side` AS `side`, `Origins` AS `origins` FROM mod_cityofheroes_archetype');
        $health = DB::World()->selectCol('SELECT `ClassName` AS ARRAY_KEY, `Level` AS ARRAY_KEY2, `MaxHitPoints` FROM mod_cityofheroes_class_level WHERE `ClassName` IN (?a) AND `Level` IN (1, 50)', array_values(self::IDS));
        foreach (self::IDS as $id => $class)
            if (isset($rows[$class]) && isset(self::SIDES[$rows[$class]['side']]))
                self::$list[$id] = ['class' => $class, 'health' => $health[$class] ?? []] + $rows[$class];

        return self::$list;
    }

    public static function link(int $id) : string
    {
        return '<a href="?coh-archetype='.$id.'">'.Util::htmlEscape(self::all()[$id]['name']).'</a>';
    }

    // "Blaster_Ranged.Fire_Blast" => "Fire Blast", "Epic.Blaster_Mu_Mastery" => "Mu Mastery"
    public static function setName(string $set) : string
    {
        $name = substr($set, strpos($set, '.') + 1);
        if (strpos($set, 'Epic.') === 0)
            $name = preg_replace('/^(Blaster|Brute|Controller|Corruptor|Defender|Dominator|Mastermind|Scrapper|Stalker|Tanker|VEAT)_|_(Brute|Dominator|Domingator|Stalker)$/', '', $name);

        return str_replace('_', ' ', $name);
    }

    // the first level a character may take a set of this kind at
    private static function setLevel(string $category) : int
    {
        static $levels = null;
        $levels ??= DB::World()->selectCol('SELECT `Kind` AS ARRAY_KEY, MIN(`Level`) FROM mod_cityofheroes_schedule GROUP BY `Kind`');

        return (int)($levels[['Pool' => 'PoolPowerSet', 'Epic' => 'EpicPowerSet'][$category] ?? ''] ?? 1);
    }

    // the powers a player of the archetype can have, in the game's order: [name, set, category, spell, level (0: comes with another power), slots, free, patron, needs]
    public static function powers(int $id) : array
    {
        $class = self::all()[$id]['class'];
        $rows  = DB::World()->select(
           'SELECT   `PowerName` AS `power`, `PowerSet` AS `set`, `Category` AS `cat`, IF(`SpellID`, `SpellID`, `PulseSpellID`) AS `spell`, `Level` AS `level`, `MaxBoosts` AS `slots`, `IsAutoIssue` AS `free`, `BuyRequires` AS `requires`
            FROM     mod_cityofheroes_archetype_power
            WHERE    `ClassName` = ? AND `Category` IN ("Primary", "Secondary", "Pool", "Epic", "Inherent")
            ORDER BY `SortOrder`', $class
        );
        $later = DB::World()->selectCol('SELECT `PowerSet` AS ARRAY_KEY, `SpecializeAt` FROM mod_cityofheroes_powerset WHERE `SpecializeAt` > 0');

        // a power is called as its spell is ("Chum_Spray" became Bile Spray)
        $spells = DB::Aowow()->selectCol('SELECT `id` AS ARRAY_KEY, `name_loc0` FROM ?_spell WHERE `id` IN (?a)', array_filter(array_column($rows, 'spell')) ?: [0]);
        $names  = [];
        foreach ($rows as $r)
            $names[strtolower($r['power'])] = $spells[$r['spell']] ?? str_replace('_', ' ', substr($r['power'], strrpos($r['power'], '.') + 1));

        $out = [];
        foreach ($rows as $r)
        {
            // a game master's powers, the costume store's, and the old Fitness pool: every character has those four by itself
            if (strpos($r['requires'], 'accesslevel char> 1 >=') !== false || strpos($r['set'], 'Temporary_Powers.') === 0 || $r['set'] == 'Pool.Fitness')
                continue;

            $r['level'] = (int)$r['level'];
            if ($r['level'])
                $r['level'] = max($r['level'], self::setLevel($r['cat']), isset($later[$r['set']]) ? $later[$r['set']] + 1 : 0);

            $r['patron'] = strpos($r['requires'], 'Patron Owned?') !== false;
            $r['name']   = $names[strtolower($r['power'])];
            $r['needs']  = self::needs($r, $names);
            $out[] = $r;
        }

        return $out;
    }

    // the sets of which one closes the others (powerset.BuyRequires for pools, SpecializeRequires for the Arachnos branches), for the note under a tab
    public static function closedSets(array $sets, string $column) : array
    {
        $rows = DB::World()->selectCol('SELECT `PowerSet` FROM mod_cityofheroes_powerset WHERE `PowerSet` IN (?a) AND ?# LIKE "% !"', $sets ?: [''], $column);

        return array_map([self::class, 'setName'], $rows);
    }

    // what has to be there first, in words: only the forms the data has. it writes one name in upper and lower case
    private static function needs(array $power, array $powerNames) : string
    {
        $set = preg_quote($power['set'], '/');
        preg_match_all('/(?<=^|\s)'.$set.'\.(\w+)(?! !)(?=\s|$)/i', $power['requires'], $m);
        $names = [];
        foreach ($m[1] as $n)
            $names[strtolower($n)] ??= $powerNames[strtolower($power['set'].'.'.$n)] ?? str_replace('_', ' ', $n);
        $names = array_values($names);
        if (!$names)
            return '';
        if (count($names) == 1)
            return $names[0];

        // "A B ||": one of them; "A B && A C && || B C && ||": two of them; "A && B &&": both
        if (strpos($power['requires'], $m[0][0].' '.$m[0][1].' ||') !== false)
            return 'One of: '.implode(', ', $names);

        return count($names) == 2 ? implode(' and ', $names) : 'Two of: '.implode(', ', $names);
    }
}

?>
