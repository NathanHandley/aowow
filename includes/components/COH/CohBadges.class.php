<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

/*
    COHWOW - City of Heroes badges, read from mod_cityofheroes_badge in the world database: ?coh-badges, ?coh-badge=<BadgeIndex> and the zone page.

    Listed is what the game's own badge window can show: badges that count, have a title and aren't internal bookkeeping.  A badge is earned by its
    Requires, an expression in postfix order; "visits.<Name>" is a marker (mod_cityofheroes_task_volume) or a history plaque (mod_cityofheroes_plaque),
    "<Badge> owned?" another badge ("owned? !": it must not be there), and "0" never holds: such a badge is handed out by a mission, an event or a script.
    The site is enUS only (as the EQWOW additions), so the texts live here.
*/
class CohBadges
{
    // the badge window's names (COH_Identity_Badges.lua)
    public const CATEGORIES = array(
        1  => ['kTourism',        'Exploration'],
        2  => ['kHistory',        'History'],
        3  => ['kAccomplishment', 'Accomplishment'],
        4  => ['kAchievement',    'Achievement'],
        5  => ['kPerk',           'Accolade'],
        6  => ['kGladiator',      'Gladiator'],
        7  => ['kVeteran',        'Veteran'],
        8  => ['kPvP',            'PvP'],
        9  => ['kInvention',      'Invention'],
        10 => ['kDefeat',         'Defeat'],
        11 => ['kEvent',          'Event'],
        12 => ['kFlashback',      'Ouroboros'],
        13 => ['kAuction',        'Consignment'],
        14 => ['kDayJob',         'Day Job'],
        15 => ['kArchitect',      'Architect']
    );

    private static ?array $badges = null;                   // [BadgeIndex => row]
    private static ?array $byName = null;                   // [lower BadgeName => BadgeIndex]
    private static ?array $places = null;                   // [lower name => [[map, x, y]]]
    private static ?array $zones  = null;                   // [map => zone]

    public static function enabled() : bool
    {
        static $enabled = null;

        return $enabled ??= (bool)DB::World()->selectCell('SHOW TABLES LIKE ?', 'mod\_cityofheroes\_badge');
    }

    public static function all() : array
    {
        if (self::$badges !== null)
            return self::$badges;

        self::$badges = self::$byName = [];
        if (!self::enabled())
            return [];

        $categories = array_flip(array_map(fn($c) => strtolower($c[0]), self::CATEGORIES));
        $rows       = DB::World()->select(
           'SELECT `BadgeIndex` AS `id`, `BadgeName` AS `key`, `Category` AS `cat`, `TitleHero` AS `titleH`, `TitleVillain` AS `titleV`, `TextHero` AS `textH`, `TextVillain` AS `textV`,
                   `HintHero` AS `hintH`, `HintVillain` AS `hintV`, `Requires` AS `requires`, `Rewards` AS `rewards`
            FROM   mod_cityofheroes_badge
            WHERE  `IsCounted` = 1
            ORDER BY `BadgeIndex`'
        );
        foreach ($rows as $r)
        {
            $r['cat'] = $categories[strtolower($r['cat'])] ?? 0;
            foreach (['titleH', 'titleV', 'textH', 'textV', 'hintH', 'hintV'] as $k)
                $r[$k] = self::plain($r[$k]);

            if (!$r['cat'] || $r['titleH'].$r['titleV'] === '')
                continue;

            $r['name'] = $r['titleH'] ?: $r['titleV'];
            if ($r['titleH'] && $r['titleV'] && strcasecmp($r['titleH'], $r['titleV']))
                $r['name'] .= ' / '.$r['titleV'];

            self::$badges[(int)$r['id']]            = $r;
            self::$byName[strtolower($r['key'])] = (int)$r['id'];
        }

        return self::$badges;
    }

    public static function link(int $id) : string
    {
        return '<a href="?coh-badge='.$id.'">'.Util::htmlEscape(self::all()[$id]['name']).'</a>';
    }

    // a text without markup and with both words where the game picks one by the hero's gender; "." stands for no text
    private static function plain(string $text) : string
    {
        $text = preg_replace('/\{\w+\.gender=male ([^|}]*)\|([^}]*)\}/i', '$1/$2', $text);
        $text = trim(preg_replace('/\s+/', ' ', strip_tags(str_ireplace('<br>', ' ', $text))));

        return $text === '.' ? '' : $text;
    }

    // the badges a badge's Requires asks for
    public static function needs(array $badge) : array
    {
        $out = [];
        if (preg_match_all('/(\S+) owned\?(?! !)/', $badge['requires'], $m))
            foreach (array_unique($m[1]) as $name)
                if (($id = self::$byName[strtolower($name)] ?? 0) && $id != $badge['id'])
                    $out[] = $id;

        return $out;
    }

    public static function neededBy(array $badge) : array
    {
        return array_keys(array_filter(self::all(), fn($b) => in_array($badge['id'], self::needs($b))));
    }

    // the zones a player can go to, by map.  An event's or a mission's map is not among them
    private static function zones() : array
    {
        return self::$zones ??= DB::Aowow()->select(
           'SELECT z.`mapId` AS ARRAY_KEY, z.`id`, z.`name_loc0` AS `name`, w.`left`, w.`right`, w.`top`, w.`bottom`
            FROM   ?_zones z
            LEFT JOIN ?_worldmaparea w ON w.`areaId` = z.`id`
            WHERE  z.`id` BETWEEN ?d AND ?d AND z.`parentArea` = 0 AND (z.`cuFlags` & ?d) = 0',
            Game::COH_AREA_MIN, Game::COH_AREA_MAX, CUSTOM_EXCLUDE_FOR_LISTVIEW
        );
    }

    // where a badge's markers and plaques are: [zone => [name, points in % of the zone's map]]
    public static function places(array $badge) : array
    {
        if (!preg_match_all('/visits\.(\S+)/', $badge['requires'], $m))
            return [];

        if (self::$places === null)
        {
            self::$places = [];
            foreach (DB::World()->select('SELECT LOWER(`Name`) AS `n`, `MapID` AS `map`, (`MinX` + `MaxX`) / 2 AS `x`, (`MinY` + `MaxY`) / 2 AS `y` FROM mod_cityofheroes_task_volume') as $r)
                self::$places[$r['n']][] = $r;
            foreach (DB::World()->select('SELECT LOWER(`Name`) AS `n`, `MapID` AS `map`, `X` AS `x`, `Y` AS `y` FROM mod_cityofheroes_plaque') as $r)
                self::$places[$r['n']][] = $r;
        }

        $out = [];
        foreach (array_unique(array_map('strtolower', $m[1])) as $name)
        {
            foreach (self::$places[$name] ?? [] as $p)
            {
                if (!($z = self::zones()[$p['map']] ?? null))
                    continue;

                $out[$z['id']]['name']     = $z['name'];
                $out[$z['id']]['points'] ??= [];
                if ($z['left'] === null || $z['left'] == $z['right'] || $z['top'] == $z['bottom'])
                    continue;

                $x = round(($z['left'] - $p['y']) * 100 / ($z['left'] - $z['right']), 1);
                $y = round(($z['top'] - $p['x']) * 100 / ($z['top'] - $z['bottom']), 1);
                if ($x > 0 && $x < 100 && $y > 0 && $y < 100)
                    $out[$z['id']]['points'][] = [$x, $y];
            }
        }

        return $out;
    }

    // in one line: the game's own hint, else what the Requires tells, else the badge's text
    public static function howTo(array $badge) : string
    {
        if ($hint = $badge['hintH'] ?: $badge['hintV'])
            return $hint;

        if ($places = self::places($badge))
            return (strpos($badge['requires'], 'visits.') !== strrpos($badge['requires'], 'visits.') ? 'Visit the places in ' : 'Visit the place in ').implode(', ', array_column($places, 'name'));

        if ($needs = self::needs($badge))
            return 'Counts other badges: '.implode(', ', array_map(fn($id) => self::all()[$id]['name'], $needs));

        return $badge['textH'] ?: $badge['textV'];
    }

    // what a badge gives, as HTML lines: the powers and items of its reward lists.  A list this server has no rows for gives nothing
    public static function rewards(array $badge) : array
    {
        $out = [];
        foreach (array_filter(preg_split('/[\s,;]+/', $badge['rewards'])) as $reward)
        {
            if (DB::World()->selectCell('SELECT 1 FROM mod_cityofheroes_reward WHERE `Rank` = ? AND `Experience` > 0 LIMIT 1', $reward))
                $out[] = 'Experience, more at higher levels';

            if (stripos($reward, 'is.') === 0)
                $sets = [substr($reward, 3)];
            else
                $sets = array_unique(array_filter(array_map('trim', explode(',', implode(',', DB::World()->selectCol('SELECT DISTINCT `ItemSets` FROM mod_cityofheroes_reward_drop WHERE `Rank` = ?', $reward))))));

            foreach ($sets as $set)
            {
                $choice = [];
                $others = false;                            // what the list can give besides, without a name here
                foreach (DB::World()->select('SELECT `PowerName` AS `p`, `Level` AS `n` FROM mod_cityofheroes_item_set WHERE `ItemSetName` = ? AND `Weight` > 0 ORDER BY `Position`', $set) as $e)
                {
                    $known = count($choice);
                    if (stripos($e['p'], 'Salvage:') === 0)
                    {
                        if ($item = DB::World()->selectRow('SELECT s.`ItemID` AS `id`, i.`name`, i.`Quality` AS `q` FROM mod_cityofheroes_salvage s JOIN item_template i ON i.`entry` = s.`ItemID` WHERE s.`SalvageName` = ?', substr($e['p'], 8)))
                            $choice[] = ($e['n'] > 1 ? $e['n'].' ' : '').'<a href="?item='.$item['id'].'" class="q'.$item['q'].'">'.Util::htmlEscape($item['name']).'</a>';
                    }
                    else if ($spell = DB::World()->selectCell('SELECT MIN(IF(`SpellID`, `SpellID`, `PulseSpellID`)) FROM mod_cityofheroes_archetype_power WHERE `PowerName` = ? AND `SpellID` + `PulseSpellID` > 0', $e['p']))
                        if ($name = SpellList::getName($spell))
                            $choice[] = 'Power: <a href="?spell='.$spell.'">'.Util::htmlEscape($name).'</a>';
                    $others = $others || $known == count($choice);
                }

                if ($choice)
                    $out[] = (count($choice) > 1 || $others ? 'One of: ' : '').implode(', ', $choice).($others ? ', or something else' : '');
            }
        }

        return array_values(array_unique($out));
    }

    // rows for the list template/listviews/cohbadge.tpl.php
    public static function listData(?array $ids = null) : array
    {
        $out = [];
        foreach ($ids === null ? self::all() : array_intersect_key(self::all(), array_flip($ids)) as $id => $b)
        {
            $row = ['id' => $id, 'name' => $b['name'], 'category' => self::CATEGORIES[$b['cat']][1], 'how' => self::howTo($b)];
            foreach (self::places($b) as $zoneId => $p)
                $row['zones'][] = [$zoneId, $p['name']];
            $out[] = $row;
        }

        return $out;
    }

    public static function listTab(string $id, string $name, ?array $ids = null, array $hiddenCols = []) : array
    {
        return ['areatrigger', ['data' => self::listData($ids), 'template' => 'cohbadge', 'id' => $id, 'name' => $name, 'hiddenCols' => $hiddenCols], 'cohbadge'];
    }

    // the badges to find in a zone
    public static function inZone(int $zoneId) : array
    {
        return array_keys(array_filter(self::all(), fn($b) => strpos($b['requires'], 'visits.') !== false && isset(self::places($b)[$zoneId])));
    }
}

?>
