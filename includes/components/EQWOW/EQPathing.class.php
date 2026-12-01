<?php

// EQWOW - EverQuest movement of creature spawns
//
// The MergedWorlds converter sends every EQ grid and roam box through mod-everquest's own movement generator
// (EverQuest_MovementGenerator.cpp) instead of AzerothCore waypoints: creature.MovementType = 0, no
// creature_addon.path_id, and the movement lives in
//   mod_everquest_creature_instance  one row per creature guid: WanderType (EQ grid type), PauseType, the grid
//                                    (MapID, WaypointID), or DoesRoam = 1 with a roam box (RoamMin/Max X/Y, delays)
//   mod_everquest_creature_waypoint  the grid's points (MapID, WaypointID, Number), shared by every spawn using it,
//                                    in WoW world coordinates
// so ?_creature_waypoints (built from waypoint_data by setup) never sees them. They are read here at render time.

if (!defined('AOWOW_REVISION'))
    die('illegal access');


abstract class EQPathing
{
    // EQ_GRID_* in mod-everquest EverQuest.h
    public const GRID_CIRCULAR            = 0;
    public const GRID_RANDOM_10           = 1;
    public const GRID_RANDOM              = 2;
    public const GRID_PATROL              = 3;
    public const GRID_ONE_WAY_REPOP       = 4;
    public const GRID_RAND_5_LOS          = 5;
    public const GRID_ONE_WAY_DEPOP       = 6;
    public const GRID_CENTER_POINT        = 7;
    public const GRID_RANDOM_CENTER_POINT = 8;
    public const GRID_RANDOM_PATH         = 9;

    public const PIN_TYPE = 3;                              // blue; the spawn point keeps the default yellow

    private const TBL_INSTANCE = 'mod_everquest_creature_instance';
    private const TBL_WAYPOINT = 'mod_everquest_creature_waypoint';

    private static $hasTables = null;
    private static $instances = [];                         // guid => instance row | false
    private static $rectCache = [];
    private static $drawn     = [];                         // npcId => [wanderType => true], grids put on the map
    private static $legs      = [];                         // npcId => true, a spawn -> first waypoint line was drawn

    private static function hasTables() : bool
    {
        if (self::$hasTables === null)
            self::$hasTables = DB::World()->selectCell('SHOW TABLES LIKE "'.self::TBL_INSTANCE.'"') && DB::World()->selectCell('SHOW TABLES LIKE "'.self::TBL_WAYPOINT.'"');

        return self::$hasTables;
    }

    private static function getInstance(int $guid) : ?array
    {
        if (!isset(self::$instances[$guid]))
            self::$instances[$guid] = DB::World()->selectRow(
               'SELECT ei.*, c.`id` AS `npcId`, c.`map`, c.`position_x` AS `posX`, c.`position_y` AS `posY`
                FROM   '.self::TBL_INSTANCE.' ei
                JOIN   creature c ON c.`guid` = ei.`CreatureGUID`
                WHERE  ei.`CreatureGUID` = ?d', $guid
            ) ?: false;

        return self::$instances[$guid] ?: null;
    }

    // walks the grid in its stored order (lines between neighbours); the rest pick their next point at random
    public static function isOrdered(int $wanderType) : bool
    {
        return in_array($wanderType, [self::GRID_CIRCULAR, self::GRID_PATROL, self::GRID_ONE_WAY_REPOP, self::GRID_ONE_WAY_DEPOP, self::GRID_RANDOM_PATH]);
    }

    /*  The map pins of a spawn's EQ grid, in the spawn's own zone and floor.
        Returns null for roamers / spawns without a grid, else
        ['key' => grid id (shared grids are drawn once), 'wanderType' => n, 'points' => [[posX, posY, number, waitMs, isCenter], ..]]
        Points outside the spawn's zone map are dropped.
    */
    public static function getGrid(int $guid, int $areaId, int $floor) : ?array
    {
        if ($guid <= 0 || !self::hasTables())
            return null;

        $inst = self::getInstance($guid);
        if (!$inst || $inst['DoesRoam'] || $inst['WanderType'] < 0 || !$inst['WaypointID'])
            return null;

        $wps = DB::World()->select('SELECT `Number`, `X`, `Y`, `PauseInSec`, `IsCenterPoint` FROM '.self::TBL_WAYPOINT.' WHERE `MapID` = ?d AND `WaypointID` = ?d ORDER BY `Number`', $inst['MapID'], $inst['WaypointID']);
        if (!$wps)
            return null;

        // the zone map rectangle the spawn itself is drawn on, applied to every point of its grid
        if (!($rect = self::pickRect($inst['map'], $inst['posX'], $inst['posY'], $areaId, $floor)))
            return null;

        $points = [];
        $start  = null;
        foreach ($wps as $i => $w)
        {
            if (!($p = self::toZonePos($rect, $w['X'], $w['Y'])))
                continue;

            // the one-time walk from the spawn point to the first waypoint (see hasSpawnLeg)
            if ($i == 0 && self::hasSpawnLeg($inst['WanderType']))
                $start = [$p[0], $p[1]];

            // a center point grid walks out from its first waypoint and back
            $isCenter = $inst['WanderType'] == self::GRID_CENTER_POINT ? $i == 0 : !!$w['IsCenterPoint'];
            $points[] = [$p[0], $p[1], $w['Number'], $w['PauseInSec'] * 1000, $isCenter];
        }

        if (!$points)
            return null;

        self::$drawn[$inst['npcId']][$inst['WanderType']] = true;
        if ($start)
            self::$legs[$inst['npcId']] = true;

        return array(
            'key'        => $inst['MapID'].':'.$inst['WaypointID'].':'.$areaId.':'.$floor,
            'wanderType' => (int)$inst['WanderType'],
            'points'     => $points,
            'start'      => $start                          // [posX, posY] of the first waypoint, or null
        );
    }

    /*  EverQuestMovementGenerator::DoInitialize: the random types (1, 2, 5) and the random path (9) start from the waypoint closest to the
        spawn; every other type walks from its spawn point to the first waypoint, once, and then follows its grid. Drawn for the types
        whose grid has lines; the random center point (8) does it too, but its pins are drawn without lines, so a lone line would mislead.
    */
    public static function hasSpawnLeg(int $wanderType) : bool
    {
        return in_array($wanderType, [self::GRID_CIRCULAR, self::GRID_PATROL, self::GRID_ONE_WAY_REPOP, self::GRID_ONE_WAY_DEPOP, self::GRID_CENTER_POINT]);
    }

    // same rectangles and choice as Game::worldPosToZonePos (multi floor first, then the one the point is most central on)
    private static function pickRect(int $mapId, float $posX, float $posY, int $areaId, int $floor) : ?array
    {
        foreach ([[$areaId, $floor], [0, -1]] as [$a, $f])
        {
            $best = null;
            foreach (self::zoneRects($mapId, $a, $f) as $r)
            {
                if (!($p = self::toZonePos($r, $posX, $posY)))
                    continue;

                $dist = sqrt(pow($p[0] - 50, 2) + pow($p[1] - 50, 2));
                if (!$best || $r['multifloor'] > $best[0]['multifloor'] || ($r['multifloor'] == $best[0]['multifloor'] && $dist < $best[1]))
                    $best = [$r, $dist];
            }

            if ($best)
                return $best[0];
        }

        return null;
    }

    private static function toZonePos(array $r, float $posX, float $posY) : ?array
    {
        $spanY = $r['maxY'] - $r['minY'];
        $spanX = $r['maxX'] - $r['minX'];
        if (!$spanY || !$spanX)
            return null;

        $x = round(($r['maxY'] - $posY) * 100 / $spanY, 1);
        $y = round(($r['maxX'] - $posX) * 100 / $spanX, 1);
        if ($x < 0.1 || $x > 99.9 || $y < 0.1 || $y > 99.9)
            return null;

        return [$x, $y];
    }

    // identical to the rectangle query in Game::worldPosToZonePos / SpawnsScript::zoneRects
    private static function zoneRects(int $mapId, int $areaId, int $floor) : array
    {
        $key = $mapId.':'.$areaId.':'.$floor;
        if (isset(self::$rectCache[$key]))
            return self::$rectCache[$key];

        $rects = DB::Aowow()->select(
           'SELECT
                x.`id`,
                x.`areaId`,
                IF(x.`defaultDungeonMapId` < 0, x.`floor` + 1, x.`floor`) AS `floor`,
                IF(dm.`id` IS NOT NULL OR x.`defaultDungeonMapId` < 0, 1, 0) AS `multifloor`,
                x.`minY`, x.`maxY`, x.`minX`, x.`maxX`
            FROM
                (SELECT 0 AS `id`, `areaId`,     `mapId`, `right` AS `minY`, `left` AS `maxY`, `top` AS `maxX`, `bottom` AS `minX`, 0 AS `floor`, 0 AS `worldMapAreaId`, `defaultDungeonMapId` FROM ?_worldmaparea wma UNION
                 SELECT   dm.`id`, `areaId`, wma.`mapId`,            `minY`,           `maxY`,          `maxX`,             `minX`,      `floor`,      `worldMapAreaId`, `defaultDungeonMapId` FROM ?_worldmaparea wma
                 JOIN   ?_dungeonmap dm ON dm.`mapId` = wma.`mapId` WHERE wma.`mapId` NOT IN (0, 1, 530, 571) OR wma.`areaId` = 4395) x
            LEFT JOIN
                ?_dungeonmap dm ON dm.`mapId` = x.`mapId` AND dm.`worldMapAreaId` = x.`worldMapAreaId` AND dm.`floor` <> x.`floor` AND dm.`worldMapAreaId` > 0
            WHERE
                x.`mapId` = ?d AND IF(?d, x.`areaId` = ?d, x.`areaId` <> 0){ AND x.`floor` = ?d - IF(x.`defaultDungeonMapId` < 0, 1, 0)}
            GROUP BY
                x.`id`, x.`areaId`',
            $mapId, $areaId, $areaId, $floor < 0 ? DBSIMPLE_SKIP : $floor
        );

        return self::$rectCache[$key] = $rects ?: [];
    }

    // the pins of one grid as mapper coords: waypoints in blue, lines only where the creature really walks them
    public static function toMapperCoords(array $grid) : array
    {
        $type   = $grid['wanderType'];
        $pts    = $grid['points'];
        $last   = count($pts) - 1;
        $coords = [];

        foreach ($pts as $i => [$x, $y, $number, $wait, $isCenter])
        {
            $label = [Lang::npc('waypoint').Lang::main('colon').$number];
            if ($isCenter && in_array($type, [self::GRID_CENTER_POINT, self::GRID_RANDOM_CENTER_POINT, self::GRID_RANDOM_PATH]))
                $label[] = Lang::npc('eqCenterPoint');
            if (!self::isOrdered($type) && $type != self::GRID_CENTER_POINT)
                $label[] = Lang::npc('eqRandomPoint');
            if ($wait)
                $label[] = Lang::npc('wait').Lang::main('colon').Util::formatTime($wait, false);

            $opts = array(
                'label' => "\0$<br><span class=\"q0\">".implode('<br>', $label).'</span>',
                'type'  => self::PIN_TYPE
            );

            if (self::isOrdered($type) && $i > 0)
                $opts['lines'] = [[$pts[$i - 1][0], $pts[$i - 1][1]]];
            else if ($type == self::GRID_CIRCULAR && $i == 0 && $last > 1)
                $opts['lines'] = [[$pts[$last][0], $pts[$last][1]]];
            else if ($type == self::GRID_CENTER_POINT && $i > 0)
                $opts['lines'] = [[$pts[0][0], $pts[0][1]]];

            $coords[] = [$x, $y, $opts];
        }

        return $coords;
    }

    // short text lines on how the NPC's spawns move; call after getSpawns(SPAWNINFO_FULL)
    public static function getMovementNotes(int $npcId) : array
    {
        if (!self::hasTables())
            return [];

        $notes = [];

        // grids that made it onto the map
        foreach (array_keys(self::$drawn[$npcId] ?? []) as $type)
            if ($_ = Lang::npc('eqGridNote', $type))
                $notes[] = $_;

        if (isset(self::$legs[$npcId]))
            $notes[] = Lang::npc('eqGridLegNote');

        $rows = DB::World()->select(
           'SELECT ei.`DoesRoam`, ei.`WanderType`, ei.`WaypointID`, ei.`RoamMaxX` - ei.`RoamMinX` AS `w`, ei.`RoamMaxY` - ei.`RoamMinY` AS `h`,
                   ei.`RoamMinDelayInMS` AS `dMin`, ei.`RoamMaxDelayInMS` AS `dMax`
            FROM   '.self::TBL_INSTANCE.' ei
            JOIN   creature c ON c.`guid` = ei.`CreatureGUID`
            WHERE  c.`id` = ?d', $npcId
        );

        // grids not drawn (too many spawns to draw paths for)
        if (!isset(self::$drawn[$npcId]) && array_filter($rows, fn($r) => !$r['DoesRoam'] && $r['WanderType'] >= 0 && $r['WaypointID']))
            $notes[] = Lang::npc('eqGridNotDrawn');

        // roam boxes
        if ($roam = array_filter($rows, fn($r) => $r['DoesRoam']))
        {
            $sizes = $delays = [];
            foreach ($roam as $r)
            {
                $sizes[Lang::nf($r['w']).' &times; '.Lang::nf($r['h'])] = max($r['w'], $r['h']);
                $delays[] = [$r['dMin'], $r['dMax']];
            }

            $dMin = min(array_column($delays, 0));
            $dMax = max(array_column($delays, 1));
            // one box for all its spawns: its size, else the range of the longer sides
            $size = count($sizes) == 1 ? key($sizes) : Lang::nf(min($sizes)).' - '.Lang::nf(max($sizes));

            $note = sprintf(Lang::npc('eqRoamNote'), $size);
            if ($dMax > 0)
                $note .= ' '.sprintf(Lang::npc('eqRoamPause'), $dMin == $dMax ? Util::formatTime($dMin, true) : Util::formatTime($dMin, true).' - '.Util::formatTime($dMax, true));

            $notes[] = $note;
        }

        return $notes;
    }
}

?>
