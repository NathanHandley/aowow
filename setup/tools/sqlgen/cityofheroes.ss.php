<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

if (!CLI)
    die('not in cli mode');


/*
    COHWOW: sorts the City of Heroes content the converter deploys into the world database (creature_template, mod_cityofheroes_*).

    ?_zones     - the city maps get their category (Game::COH_ZONE_CAT_*), levels and PvP; the mission maps, the maps no player reaches and the
                  repeated layouts of an event map stay reachable by link, but in no list, menu or search
    ?_creature  - doors, transports, cars, mission props and nameless entries leave the lists: the converter gives a door or prop creature
                  type 10 and a car 9, a character 7
    ?_spawns    - where the villains of the streets may stand: the encounter points, which the module fills as a hero comes near (CityOfHeroes_Encounters.cpp).
                  The other spawns are the "spawns" script's, which empties the whole table: after a "spawns" run, run this script again
    ?_coh_item  - what kind of thing an item is (CityOfHeroes::CATEGORIES), for the item filter and the menu
    ?_coh_drop  - the ranks whose defeat gives an item, with the levels and the chance (CityOfHeroes::tableSets, the module's own roll on average)
*/

CLISetup::registerSetup("sql", new class extends SetupScript
{
    protected $info = array(
        'cityofheroes' => [[], CLISetup::ARGV_PARAM, 'Sorts City of Heroes zones, creatures, items and drops from the COHWOW mod tables in the world db.']
    );

    protected $worldDependency = ['creature_template', 'mod_cityofheroes_map', 'mod_cityofheroes_boost', 'mod_cityofheroes_boost_item', 'mod_cityofheroes_boost_set_piece', 'mod_cityofheroes_recipe',
                                  'mod_cityofheroes_salvage', 'mod_cityofheroes_inspiration', 'mod_cityofheroes_item_set', 'mod_cityofheroes_reward_drop', 'mod_cityofheroes_creature_template',
                                  'mod_cityofheroes_encounter_group', 'mod_cityofheroes_mission_spawn', 'mod_cityofheroes_mission_actor', 'mod_cityofheroes_mission_villain'];
    protected $setupAfter      = [['creature', 'zones', 'items', 'source', 'spawns'], []];

    private const ENCOUNTER_PINS = 60;                      // pins of one villain on one map, at most
    private const MAX_LEVEL = 50;                           // City of Heroes' own; a zone without an upper limit has 999

    public function generate(array $ids = []) : bool
    {
        return $this->zones() && $this->creatures() && $this->encounters() && $this->items() && $this->drops();
    }

    private function zones() : bool
    {
        $maps  = DB::World()->select('SELECT `MapID` AS ARRAY_KEY, `MapFile`, `TeamArea`, `IsPvP`, `SpawnOverrideMinLevel` AS `min`, `SpawnOverrideMaxLevel` AS `max` FROM mod_cityofheroes_map ORDER BY `MapID`');
        $zones = DB::Aowow()->select('SELECT `id`, `mapId`, `name_loc0` AS `name` FROM ?_zones WHERE `id` BETWEEN ?d AND ?d AND `parentArea` = 0 ORDER BY `id`', Game::COH_AREA_MIN, Game::COH_AREA_MAX);

        $listed = $events = [];
        foreach ($zones as $z)
        {
            $map  = $maps[$z['mapId']] ?? null;
            $file = $map && strpos($map['MapFile'], 'maps/City_Zones/') === 0 ? substr($map['MapFile'], strlen('maps/City_Zones/')) : '';

            if (!$file)
                $cat = Game::COH_ZONE_CAT_MISSION;
            else if (strpos($file, 'Event') === 0)
                $cat = Game::COH_ZONE_CAT_EVENT;
            else if (strpos($file, 'P_') === 0)
                $cat = Game::COH_ZONE_CAT_PRAETORIA;
            else
                $cat = ['Hero' => Game::COH_ZONE_CAT_HERO, 'Villain' => Game::COH_ZONE_CAT_VILLAIN][$map['TeamArea']] ?? Game::COH_ZONE_CAT_SHARED;

            // no levels: a map City of Heroes' designers kept for tests and events of their own.  An event map has several layouts of one name
            $isListed = $file && $map['max'] > 0 && strpos($file, 'Events_HeroCon') !== 0 && !($cat == Game::COH_ZONE_CAT_EVENT && in_array($z['name'], $events));
            if ($isListed && $cat == Game::COH_ZONE_CAT_EVENT)
                $events[] = $z['name'];

            DB::Aowow()->query('UPDATE ?_zones SET `category` = ?d, `faction` = ?d, `levelMin` = ?d, `levelMax` = ?d, `cuFlags` = IF(?d, `cuFlags` & ~?d, `cuFlags` | ?d) WHERE `id` = ?d',
                $cat, $map && $map['IsPvP'] ? 4 : 2, $file && $map['max'] > 0 ? max(1, $map['min']) : 0, $file ? min(self::MAX_LEVEL, $map['max']) : 0,
                $isListed, CUSTOM_EXCLUDE_FOR_LISTVIEW, CUSTOM_EXCLUDE_FOR_LISTVIEW, $z['id']);

            $listed[$cat] = ($listed[$cat] ?? 0) + (int)$isListed;
        }

        if (!array_sum($listed))
        {
            CLI::write('[cityofheroes] no City of Heroes zone to list', CLI::LOG_ERROR);
            return false;
        }

        CLI::write('[cityofheroes] zones listed: '.implode(', ', array_map(fn($c, $n) => Lang::zone('cat', $c).' '.$n, array_keys($listed), $listed)).' of '.count($zones));

        return true;
    }

    private function creatures() : bool
    {
        $n = $hidden = 0;
        foreach (Game::COH_CREATURE_ID_RANGES as [$min, $max])
        {
            $rows = DB::World()->select('SELECT `entry` AS ARRAY_KEY, `name`, `type`, `ScriptName`, `flags_extra` FROM creature_template WHERE `entry` BETWEEN ?d AND ?d', $min, $max);
            $hide = array_keys(array_filter($rows, fn($r) =>
                in_array($r['type'], [9, 10]) ||                                                       // cars; doors, transports, props
                $r['flags_extra'] & 0x80 ||                                                            // triggers
                in_array($r['ScriptName'], ['npc_coh_civilian', 'npc_coh_halloween_door']) ||          // passers-by without a name; doors in October
                in_array(trim($r['name'], ' ?'), ['', 'Store']) ||                                     // "Store": what a shop's owner opens
                strpos($r['name'], 'COHHero_') === 0                                                   // the bodies of the heroes themselves
            ));
            DB::Aowow()->query('UPDATE ?_creature SET `cuFlags` = `cuFlags` & ~?d WHERE `id` BETWEEN ?d AND ?d', CUSTOM_EXCLUDE_FOR_LISTVIEW, $min, $max);
            foreach (array_chunk($hide, 5000) as $chunk)
                DB::Aowow()->query('UPDATE ?_creature SET `cuFlags` = `cuFlags` | ?d WHERE `id` IN (?a)', CUSTOM_EXCLUDE_FOR_LISTVIEW, $chunk);

            $n      += count($rows);
            $hidden += count($hide);
        }

        CLI::write('[cityofheroes] creatures: '.($n - $hidden).' listed, '.$hidden.' doors, props and nameless ones not');

        return true;
    }

    private function items() : bool
    {
        DB::Aowow()->query('DROP TABLE IF EXISTS ?_coh_item');
        DB::Aowow()->query('CREATE TABLE ?_coh_item (`id` mediumint unsigned NOT NULL, `category` smallint unsigned NOT NULL COMMENT "CityOfHeroes::CATEGORIES", PRIMARY KEY (`id`), KEY `idx_category` (`category`)) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4');

        $kinds = [];
        $isSet = array_flip(DB::World()->selectCol('SELECT DISTINCT `BoostName` FROM mod_cityofheroes_boost_set_piece'));
        foreach (DB::World()->select('SELECT `ItemID`, `BoostName` FROM mod_cityofheroes_boost_item') as $r)
            $kinds[$r['ItemID']] = $this->boostCategory(explode('.', $r['BoostName'])[1] ?? '', isset($isSet[$r['BoostName']]));

        foreach (DB::World()->selectCol('SELECT `ItemID` AS ARRAY_KEY, `TabName` FROM mod_cityofheroes_recipe') as $id => $tab)
            $kinds[$id] = $tab == 'Invention' ? 202 : 201;
        foreach (DB::World()->selectCol('SELECT `ItemID` AS ARRAY_KEY, `Rarity` FROM mod_cityofheroes_salvage') as $id => $rarity)
            $kinds[$id] = ['Uncommon' => 302, 'Rare' => 303, 'VeryRare' => 304][$rarity] ?? 301;
        foreach (DB::World()->selectCol('SELECT DISTINCT `ItemID` FROM mod_cityofheroes_inspiration') as $id)
            $kinds[$id] = 400;

        if (!$kinds)
        {
            CLI::write('[cityofheroes] no City of Heroes item found', CLI::LOG_ERROR);
            return false;
        }

        foreach (array_chunk(array_keys($kinds), 5000) as $chunk)
            DB::Aowow()->query('INSERT INTO ?_coh_item (`id`, `category`) VALUES '.implode(', ', array_map(fn($id) => '('.(int)$id.', '.$kinds[$id].')', $chunk)));

        // the "source" step knows Warcraft's loot, vendors and quests only and calls all of these unavailable to players
        DB::Aowow()->query('UPDATE ?_items SET `cuFlags` = `cuFlags` & ~?d WHERE `id` BETWEEN ?d AND ?d', CUSTOM_UNAVAILABLE, Game::COH_ITEM_ID_MIN, Game::COH_ITEM_ID_MAX);

        $n = array_count_values($kinds);
        ksort($n);
        CLI::write('[cityofheroes] items: '.implode(', ', array_map(fn($c, $x) => CityOfHeroes::categoryName($c).' '.$x, array_keys($n), $n)));

        return true;
    }

    // an enhancement's kind by its power's name: Generic_Damage, Natural_Magic_Damage, Natural_Damage, Crafted_Damage, Crafted_Devastation_A, Attuned_..
    private function boostCategory(string $name, bool $isSetPiece) : int
    {
        $origin = '(Natural|Magic|Science|Mutation|Technology)';
        if (strpos($name, 'Attuned_Superior_') === 0 || strpos($name, 'Superior_') === 0)
            return 107;
        if (strpos($name, 'Attuned_') === 0)
            return 106;
        if ($isSetPiece)
            return 105;
        if (strpos($name, 'Generic_') === 0)
            return 101;
        if (preg_match('/^'.$origin.'_'.$origin.'_/', $name))
            return 102;
        if (preg_match('/^'.$origin.'_/', $name))
            return 103;

        return strpos($name, 'Crafted_') === 0 ? 104 : 108;
    }

    // Who can stand at an encounter point: every villain its spawns' actors may be (PickVillain), at the levels the spawn or its neighborhood has.  Left out: the
    // actors of a vision phase and the civilians
    private function encounters() : bool
    {
        DB::Aowow()->query('DELETE FROM ?_spawns WHERE `type` = ?d AND `guid` >= ?d', Type::NPC, CityOfHeroes::ENCOUNTER_GUID);

        $villains = [];                                     // group|type => level => creatures
        foreach (DB::World()->select('SELECT LOWER(CONCAT(`VillainGroup`, "|", `VillainType`)) AS `k`, `Level` AS `l`, `CreatureTemplateID` AS `c` FROM mod_cityofheroes_mission_villain ORDER BY `Level`') as $r)
            $villains[$r['k']][(int)$r['l']][] = (int)$r['c'];

        $spawns = [];
        foreach (DB::World()->select('SELECT LOWER(`SpawnKey`) AS `k`, LOWER(`VillainGroup`) AS `g`, `MinVillainLevel` AS `min`, `MaxVillainLevel` AS `max`, `SpawnFlags` & 2 AS `nhood` FROM mod_cityofheroes_mission_spawn WHERE `SpawnKey` LIKE "Script:%"') as $r)
            $spawns[$r['k']] = $r;

        $actors = [];
        foreach (DB::World()->select('SELECT DISTINCT LOWER(`SpawnKey`) AS `k`, `CreatureTemplateID` AS `c`, LOWER(`VillainGroup`) AS `g`, LOWER(`VillainType`) AS `t`, `AltCreatureTemplateIDs` AS `alt` FROM mod_cityofheroes_mission_actor WHERE `SpawnKey` LIKE "Script:%" AND `ExclusivePhase` = ""') as $r)
            $actors[$r['k']][] = $r;

        $known = [];
        $who   = function(string $key, int $min, int $max) use (&$known, $villains, $spawns, $actors) : array
        {
            $spawn = $spawns[$key] ?? ['g' => '', 'min' => 0, 'max' => 0, 'nhood' => 0];
            if (!$spawn['nhood'] || !$min)
                $min = $spawn['min'];
            if (!$spawn['nhood'] || !$max)
                $max = $spawn['max'];

            $min = max(1, $min);
            $max = max($min, $max);
            if (isset($known[$key][$min][$max]))
                return $known[$key][$min][$max];

            $out = [];
            foreach ($actors[$key] ?? [] as $a)
            {
                if ($a['alt'])
                    $out += array_flip(array_map('intval', explode(',', $a['alt'])));
                else if ($a['c'])
                    $out[(int)$a['c']] = 0;
                else if ($kinds = $villains[($a['g'] ?: $spawn['g']).'|'.$a['t']] ?? [])
                    for ($level = $min; $level <= $max; $level++)
                    {
                        $at = array_key_first($kinds);      // the nearest level at or below, else the lowest
                        foreach ($kinds as $l => $_)
                            if ($l <= $level)
                                $at = $l;
                        $out += array_flip($kinds[$at]);
                    }
            }

            unset($out[0]);
            return $known[$key][$min][$max] = array_keys($out);
        };

        $guid  = CityOfHeroes::ENCOUNTER_GUID;
        $areas = DB::Aowow()->select('SELECT w.`mapId` AS ARRAY_KEY, w.`areaId`, w.`left`, w.`right`, w.`top`, w.`bottom` FROM ?_worldmaparea w JOIN ?_zones z ON z.`id` = w.`areaId` WHERE w.`areaId` BETWEEN ?d AND ?d', Game::COH_AREA_MIN, Game::COH_AREA_MAX);
        $seen  = [];
        foreach ($areas as $map => $a)
        {
            if ($a['left'] == $a['right'] || $a['top'] == $a['bottom'])
                continue;

            $places = [];                                   // creature => 2 % square of the map => place
            foreach (DB::World()->select('SELECT `X` AS `x`, `Y` AS `y`, LOWER(`SpawnKeys`) AS `keys`, `NHoodMinLevel` AS `min`, `NHoodMaxLevel` AS `max` FROM mod_cityofheroes_encounter_group WHERE `MapID` = ?d ORDER BY `GroupID`, `PointIndex`', $map) as $p)
            {
                $x = round(($a['left'] - $p['y']) * 100 / ($a['left'] - $a['right']), 1);
                $y = round(($a['top'] - $p['x']) * 100 / ($a['top'] - $a['bottom']), 1);
                if ($x < 0.1 || $x > 99.9 || $y < 0.1 || $y > 99.9)
                    continue;

                foreach (explode(';', $p['keys']) as $key)
                    foreach ($who(trim($key), (int)$p['min'], (int)$p['max']) as $c)
                        $places[$c][(int)($x / 2) * 100 + (int)($y / 2)] ??= [$x, $y];
            }

            $rows = [];
            foreach ($places as $c => $points)
            {
                for ($size = 3; count($points) > self::ENCOUNTER_PINS; $size++)
                {
                    $wider = [];
                    foreach ($points as $xy)
                        $wider[(int)($xy[0] / $size) * 100 + (int)($xy[1] / $size)] ??= $xy;
                    $points = $wider;
                }

                $seen[$c] = true;
                foreach ($points as [$x, $y])
                    $rows[] = '('.$guid++.', '.Type::NPC.', '.$c.', 0, 0, 1, '.$a['areaId'].', 0, '.$x.', '.$y.', 0)';
            }

            foreach (array_chunk($rows, 5000) as $chunk)
                DB::Aowow()->query('INSERT INTO ?_spawns (`guid`, `type`, `typeId`, `respawn`, `spawnMask`, `phaseMask`, `areaId`, `floor`, `posX`, `posY`, `pathId`) VALUES '.implode(', ', $chunk));
        }

        CLI::write('[cityofheroes] encounters: '.count($seen).' creatures at '.($guid - CityOfHeroes::ENCOUNTER_GUID).' places');

        return true;
    }

    private function drops() : bool
    {
        DB::Aowow()->query('DROP TABLE IF EXISTS ?_coh_drop');
        DB::Aowow()->query('CREATE TABLE ?_coh_drop (`item` mediumint unsigned NOT NULL, `sort` tinyint unsigned NOT NULL, `rank` varchar(32) NOT NULL, `minLevel` tinyint unsigned NOT NULL, `maxLevel` tinyint unsigned NOT NULL,
            `chance` float NOT NULL COMMENT "best average number per defeat", `groups` text NOT NULL COMMENT "villain groups; empty: all", `origins` varchar(64) NOT NULL COMMENT "hero origins; empty: all", PRIMARY KEY (`item`, `sort`)) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4');

        CityOfHeroes::preload();

        // villain groups every table treats alike are one: ask for the first of them
        $lists  = DB::World()->selectCol('SELECT DISTINCT `VillainGroups` FROM mod_cityofheroes_reward_drop WHERE `VillainGroups` <> ""');
        $alike  = [];
        foreach (DB::World()->selectCol('SELECT DISTINCT `VillainGroup` FROM mod_cityofheroes_creature_template') as $g)
            $alike[implode(',', array_keys(array_filter($lists, fn($l) => in_array(strtolower($g), array_map('strtolower', array_map('trim', explode(',', $l)))))))][] = $g;

        $total = 0;
        foreach (CityOfHeroes::ranks() as $sort => $rank)
        {
            $items = [];                                    // item => [levels, best, groups, origins]
            for ($level = 1; $level <= CityOfHeroes::MAX_VILLAIN_LEVEL; $level++)
            {
                foreach ($alike as $k => $groups)
                {
                    $all = $byOrigin = [];
                    foreach ([$rank, $rank.'_Salvage'] as $table)
                        foreach (CityOfHeroes::setsForGroup($table, $level, $groups[0]) as $s)
                            foreach ($s['items'] as $i => $n)
                                if (!$s['origins'])
                                    $all[$i] = ($all[$i] ?? 0) + $n;
                                else
                                    foreach ($s['origins'] as $o)
                                        $byOrigin[$i][$o] = ($byOrigin[$i][$o] ?? 0) + $n;

                    foreach ($all + $byOrigin as $i => $_)
                    {
                        $x = &$items[$i];
                        $x['min'] ??= $level;
                        $x['max']   = $level;
                        $x['best']  = max($x['best'] ?? 0, ($all[$i] ?? 0) + (isset($byOrigin[$i]) ? max($byOrigin[$i]) : 0));
                        if (isset($all[$i]))
                            $x['groups'][$k] = true;        // whoever defeats one of these groups
                        else
                            foreach ($byOrigin[$i] as $o => $_)
                                $x['origins'][$o] = true;
                        unset($x);
                    }
                }
            }

            $rows = [];
            foreach ($items as $i => $x)
            {
                // from every group only for a hero of the origin, from some groups for anyone
                $groups  = $x['groups'] ?? [];
                $origins = $x['origins'] ?? [];
                $names   = !$groups || count($groups) == count($alike) ? [] : array_merge(...array_map(fn($k) => $alike[$k], array_keys($groups)));
                sort($names);
                $rows[]  = '('.$i.', '.$sort.', '.DB::Aowow()->escape($rank).', '.$x['min'].', '.$x['max'].', '.sprintf('%.8F', $x['best']).', '.DB::Aowow()->escape(implode(',', $names)).', '.DB::Aowow()->escape(count($groups) == count($alike) ? '' : implode(', ', array_keys($origins))).')';
            }

            foreach (array_chunk($rows, 2000) as $chunk)
                DB::Aowow()->query('INSERT INTO ?_coh_drop VALUES '.implode(', ', $chunk));

            $total += count($rows);
        }

        if (!$total)
        {
            CLI::write('[cityofheroes] no drop found', CLI::LOG_ERROR);
            return false;
        }

        CLI::write('[cityofheroes] drops: '.DB::Aowow()->selectCell('SELECT COUNT(DISTINCT `item`) FROM ?_coh_drop').' items in '.$total.' rows, '.count($alike).' kinds of villain groups');

        return true;
    }
});

?>
