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
*/

CLISetup::registerSetup("sql", new class extends SetupScript
{
    protected $info = array(
        'cityofheroes' => [[], CLISetup::ARGV_PARAM, 'Sorts City of Heroes zones and creatures from the COHWOW mod tables in the world db.']
    );

    protected $worldDependency = ['creature_template', 'mod_cityofheroes_map'];
    protected $setupAfter      = [['creature', 'zones'], []];

    private const MAX_LEVEL = 50;                           // City of Heroes' own; a zone without an upper limit has 999

    public function generate(array $ids = []) : bool
    {
        return $this->zones() && $this->creatures();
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
            $rows = DB::World()->select('SELECT `entry` AS ARRAY_KEY, `name`, `type`, `ScriptName` FROM creature_template WHERE `entry` BETWEEN ?d AND ?d', $min, $max);
            $hide = array_keys(array_filter($rows, fn($r) =>
                in_array($r['type'], [9, 10]) ||                                                       // cars; doors, transports, props
                in_array($r['ScriptName'], ['npc_coh_civilian', 'npc_coh_halloween_door']) ||          // passers-by without a name; doors in October
                in_array(trim($r['name'], ' ?'), ['', 'Store']) ||                                     // "Store": what a shop's owner opens
                strpos($r['name'], 'COHHero_') === 0                                                   // the bodies of the heroes themselves
            ));
            foreach (array_chunk($hide, 5000) as $chunk)
                DB::Aowow()->query('UPDATE ?_creature SET `cuFlags` = `cuFlags` | ?d WHERE `id` IN (?a)', CUSTOM_EXCLUDE_FOR_LISTVIEW, $chunk);

            $n      += count($rows);
            $hidden += count($hide);
        }

        CLI::write('[cityofheroes] creatures: '.($n - $hidden).' listed, '.$hidden.' doors, props and nameless ones not');

        return true;
    }
});

?>
