<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

/*
    COHWOW - City of Heroes data for creatures and items, read from mod-cityofheroes' tables in the world database (mod_cityofheroes_*) and from
    what setup/tools/sqlgen/cityofheroes.ss.php compiles out of them: ?_coh_item (an item's kind) and ?_coh_drop (which ranks drop an item).

    Prices are Influence (Infamy for a villain), the money of the module, kept in item_template's prices; a shop multiplies them.
    Drops follow mod-cityofheroes' CoHBoostRollDrops: a defeat rolls the tables "<Rank>" and "<Rank>_Salvage" at the villain's level and the villain's
    own AdditionalRewards.  A villain has no list of its own.
    The site is enUS only (as the EQWOW additions), so the texts live here.
*/
class CityOfHeroes
{
    // ?_coh_item.category, the item filter cr=326 and the menu Items > City of Heroes Items (static/js/coh-menus.js); the hundreds stand for all below them
    public const CATEGORIES = array(
        100 => 'Enhancements',
        101 => 'Training',             102 => 'Dual Origin',        103 => 'Single Origin',  104 => 'Invention',
        105 => 'Invention Sets',       106 => 'Attuned Sets',       107 => 'Superior Sets',  108 => 'Special',
        200 => 'Recipes',
        201 => 'Common Inventions',    202 => 'Invention Sets',
        300 => 'Salvage',
        301 => 'Common',               302 => 'Uncommon',           303 => 'Rare',           304 => 'Very Rare',
        400 => 'Inspirations'
    );

    public const MAX_VILLAIN_LEVEL = 55;                    // the tables' own; players end at 50
    public const ENCOUNTER_GUID    = 1500000000;            // ?_spawns.guid of the first encounter place; the world's own are far below

    private const RANKS = ['Small' => 'Underling', 'Minion' => 'Minion', 'Lieutenant' => 'Lieutenant', 'Sniper' => 'Sniper', 'Boss' => 'Boss', 'Elite' => 'Elite Boss',
        'ArchVillain' => 'Archvillain', 'ArchVillain2' => 'Archvillain (stronger)', 'BigMonster' => 'Giant Monster', 'Pet' => 'Pet', 'Destructible' => 'Object'];

    // what a villain's drops are summed up as
    private const DROP_KINDS = [400 => 'Inspirations', 101 => 'Training enhancements', 102 => 'Dual Origin enhancements', 103 => 'Single Origin enhancements', 201 => 'Recipes, common inventions',
        202 => 'Recipes, invention sets', 301 => 'Common salvage', 302 => 'Uncommon salvage', 303 => 'Rare salvage', 304 => 'Very rare salvage', 0 => 'Other enhancements'];

    private const ORIGIN = 'Magic';                         // the kinds' chances are the same for every origin: each has its own enhancements

    private static array  $dropRows  = [];                  // [table][level] => rows
    private static array  $itemSets  = [];                  // [set] => entries
    private static array  $setMemo   = [];
    private static ?array $boosts    = null;                // [name] => [level => item]
    private static bool   $isPreload = false;

    public static function enabled() : bool
    {
        static $enabled = null;
        if ($enabled === null)
            $enabled = (bool)DB::Aowow()->selectCell('SHOW TABLES LIKE ?', '%coh\_item') && (bool)DB::World()->selectCell('SHOW TABLES LIKE ?', 'mod\_cityofheroes\_creature\_template');

        return $enabled;
    }

    public static function influence(int $amount, bool $html = true) : string
    {
        return $html ? '<span class="q1">'.Lang::nf($amount).' Influence</span>' : Lang::nf($amount).' Influence';
    }

    public static function categoryName(int $category) : string
    {
        $name = self::CATEGORIES[$category] ?? '';
        if (in_array($category, [201, 202]))
            return 'Recipe: '.$name;

        return $name.(in_array($category, [301, 302, 303, 304]) ? ' Salvage' : (in_array($category, [101, 102, 103, 104, 108]) ? ' Enhancement' : ''));
    }

    // menu path below City of Heroes Items: [100, 101], [400]
    public static function categoryPath(int $category) : array
    {
        if (!isset(self::CATEGORIES[$category]))
            return [];

        return $category % 100 ? [intdiv($category, 100) * 100, $category] : [$category];
    }

    public static function itemCategory(int $itemId) : int
    {
        return self::enabled() ? (int)DB::Aowow()->selectCell('SELECT `category` FROM ?_coh_item WHERE `id` = ?d', $itemId) : 0;
    }

    public static function rankName(string $rank) : string
    {
        foreach (self::RANKS as $k => $name)
            if (!strcasecmp($k, $rank))
                return $name;

        return $rank;
    }

    // "CircleOfThorns" -> "Circle Of Thorns"
    public static function groupName(string $group) : string
    {
        return trim(preg_replace('/(?<=[a-z])(?=[A-Z0-9])|_/', ' ', $group));
    }


    /*************/
    /* creatures */
    /*************/

    public static function villain(int $creatureId) : ?array
    {
        if (!Game::isCohCreature($creatureId) || !self::enabled())
            return null;

        return DB::World()->selectRow('SELECT `CreatureTemplateID` AS `id`, `VillainGroup` AS `group`, `Rank` AS `rank`, `RewardScale` AS `scale`, `AdditionalRewards` AS `rewards` FROM mod_cityofheroes_creature_template WHERE `CreatureTemplateID` = ?d', $creatureId) ?: null;
    }

    // [experience, influence] of a villain at a level, for one hero of the same level alone
    public static function reward(array $villain, int $level) : array
    {
        $rows = DB::World()->select('SELECT `VillainGroup` AS ARRAY_KEY, `Experience` AS `xp`, `Influence` AS `inf` FROM mod_cityofheroes_reward WHERE `Rank` = ? AND `Level` = ?d AND `VillainGroup` IN (?a)',
            $villain['rank'], $level, array_unique(['', $villain['group']]));
        $row  = $rows[$villain['group']] ?? $rows[''] ?? null;

        return $row ? [(int)ceil($row['xp'] * $villain['scale']), (int)ceil($row['inf'] * $villain['scale'])] : [0, 0];
    }

    // the powers a villain uses, in the converter's order
    public static function powers(int $creatureId) : array
    {
        if (!Game::isCohCreature($creatureId) || !self::enabled())
            return [];

        return array_map('intval', DB::World()->selectCol('SELECT DISTINCT `SpellID` FROM mod_cityofheroes_creature_power WHERE `CreatureTemplateID` = ?d ORDER BY `SpellID`', $creatureId));
    }

    private const RELATIONSHIPS = [1 => 'Friend', 2 => 'Confidant'];    // a contact sells more to those it knows better

    // what a person sells: [itemId => [price, from which relationship on, page]].  A shop hangs on the person or on the contact the person is
    public static function sells(int $creatureId) : array
    {
        if (!Game::isCohCreature($creatureId) || !self::enabled())
            return [];

        $rows = DB::World()->select(
           'SELECT   si.`ItemID` AS `item`, MIN(so.`Relationship` * (so.`Relationship` < 255)) AS `rel`, MIN(so.`PageTitle`) AS `page`, MIN(ROUND(it.`BuyPrice` * si.`Markup`)) AS `price`
            FROM     mod_cityofheroes_store_owner so
            JOIN     mod_cityofheroes_store_item si ON si.`VendorEntry` = so.`VendorEntry`
            JOIN     item_template it ON it.`entry` = si.`ItemID`
            WHERE    so.`CreatureTemplateID` = ?d OR (so.`ContactKey` <> "" AND so.`ContactKey` IN (SELECT `ContactKey` FROM mod_cityofheroes_story_npc WHERE `CreatureTemplateID` = ?d))
            GROUP BY si.`ItemID`', $creatureId, $creatureId);

        $out = [];
        foreach ($rows as $r)
            $out[(int)$r['item']] = ['price' => (int)$r['price'], 'rel' => self::RELATIONSHIPS[$r['rel']] ?? '', 'page' => $r['page']];

        return $out;
    }

    // does it come with the encounters of the streets (sqlgen cityofheroes, ?_spawns)
    public static function hasEncounters(int $creatureId) : bool
    {
        return Game::isCohCreature($creatureId) && DB::Aowow()->selectCell('SELECT 1 FROM ?_spawns WHERE `type` = ?d AND `typeId` = ?d AND `guid` >= ?d LIMIT 1', Type::NPC, $creatureId, self::ENCOUNTER_GUID);
    }

    // does a person keep a shop, be it one that only buys
    public static function hasShop(int $creatureId) : bool
    {
        return Game::isCohCreature($creatureId) && self::enabled() && DB::World()->selectCell(
            'SELECT 1 FROM mod_cityofheroes_store_owner so WHERE so.`CreatureTemplateID` = ?d OR (so.`ContactKey` <> "" AND so.`ContactKey` IN (SELECT `ContactKey` FROM mod_cityofheroes_story_npc WHERE `CreatureTemplateID` = ?d)) LIMIT 1', $creatureId, $creatureId);
    }

    // who sells an item: [creatureId => [price, from which relationship on]]
    public static function soldBy(int $itemId) : array
    {
        if (!Game::isCohItem($itemId) || !self::enabled())
            return [];

        $rows = DB::World()->select(
           'SELECT   x.`id`, MIN(x.`rel`) AS `rel`, MIN(ROUND(it.`BuyPrice` * x.`Markup`)) AS `price`
            FROM     (
                SELECT so.`CreatureTemplateID` AS `id`, 0 AS `rel`, si.`Markup` FROM mod_cityofheroes_store_item si JOIN mod_cityofheroes_store_owner so ON so.`VendorEntry` = si.`VendorEntry` WHERE si.`ItemID` = ?d AND so.`CreatureTemplateID` > 0
                UNION ALL
                SELECT sn.`CreatureTemplateID`, so.`Relationship`, si.`Markup` FROM mod_cityofheroes_store_item si JOIN mod_cityofheroes_store_owner so ON so.`VendorEntry` = si.`VendorEntry` JOIN mod_cityofheroes_story_npc sn ON sn.`ContactKey` = so.`ContactKey` WHERE si.`ItemID` = ?d AND so.`ContactKey` <> ""
            ) x
            JOIN     item_template it ON it.`entry` = ?d
            GROUP BY x.`id`', $itemId, $itemId, $itemId);

        $out = [];
        foreach ($rows as $r)
            $out[(int)$r['id']] = ['price' => (int)$r['price'], 'rel' => self::RELATIONSHIPS[$r['rel']] ?? ''];

        return $out;
    }


    /*********/
    /* drops */
    /*********/

    // the conditions a set may have, for a hero with nothing special going on.  null: it depends on more (a tip mission, an incarnate, an event), and the set isn't counted
    private static function meets(string $requires) : ?bool
    {
        if ($requires === '' || strpos($requires, 'isVIP? coconver') === 0 || $requires === 'isArchitectMap? !')
            return true;                                    // every character counts as VIP with every store product

        if (preg_match('/^(Temporary_Powers\.Temporary_Powers\.Alt_Loot_Booster_Auto|Veteran75 owned\?)( !)?$/', $requires, $m))
            return isset($m[2]);                            // nobody has either

        if (preg_match('/^\w+1 TokenOwned\? ! now /', $requires))
            return true;                                    // the first one in half an hour; later ones come more seldom

        return null;
    }

    private static function dropRows(string $table, int $level) : array
    {
        $table = strtolower($table);
        if (!isset(self::$dropRows[$table]) && !self::$isPreload)
            foreach (DB::World()->select('SELECT * FROM mod_cityofheroes_reward_drop WHERE `Rank` = ? ORDER BY `Level`, `SetIndex`, `DropGroupIndex`', $table) as $r)
                self::$dropRows[$table][(int)$r['Level']][(int)$r['SetIndex']][] = $r;

        return self::$dropRows[$table][$level] ?? [];
    }

    private static function itemSet(string $name) : array
    {
        $name = strtolower($name);
        if (!isset(self::$itemSets[$name]))
            self::$itemSets[$name] = self::$isPreload ? [] : DB::World()->select('SELECT `Weight`, `PowerName`, `Level`, `IsFixedLevel` FROM mod_cityofheroes_item_set WHERE `ItemSetName` = ? AND `Weight` > 0 ORDER BY `Position`', $name);

        return self::$itemSets[$name];
    }

    // everything at once, for the generator
    public static function preload() : void
    {
        foreach (DB::World()->select('SELECT * FROM mod_cityofheroes_reward_drop ORDER BY `Level`, `SetIndex`, `DropGroupIndex`') as $r)
            self::$dropRows[strtolower($r['Rank'])][(int)$r['Level']][(int)$r['SetIndex']][] = $r;

        foreach (DB::World()->select('SELECT `ItemSetName`, `Weight`, `PowerName`, `Level`, `IsFixedLevel` FROM mod_cityofheroes_item_set WHERE `Weight` > 0 ORDER BY `ItemSetName`, `Position`') as $r)
            self::$itemSets[strtolower($r['ItemSetName'])][] = $r;

        self::$isPreload = true;
    }

    // name => [level => item]; enhancements by their power, recipes, salvage and inspirations by their names
    private static function itemsByName() : array
    {
        if (self::$boosts !== null)
            return self::$boosts;

        $o = [];
        foreach (DB::World()->select('SELECT LOWER(`BoostName`) AS `n`, `Level` AS `l`, `ItemID` AS `i` FROM mod_cityofheroes_boost_item') as $r)
            $o[$r['n']][(int)$r['l']] = (int)$r['i'];
        // by the base name alone, as the module's RecipeItemsByBaseAndLevel: an item set naming a recipe with its level (Invention_Damage_10) gives nothing there
        foreach (DB::World()->select('SELECT LOWER(`BaseName`) AS `n`, `Level` AS `l`, `ItemID` AS `i` FROM mod_cityofheroes_recipe') as $r)
            $o['recipe:'.$r['n']][(int)$r['l']] = (int)$r['i'];
        foreach (DB::World()->select('SELECT LOWER(`SalvageName`) AS `n`, `ItemID` AS `i` FROM mod_cityofheroes_salvage') as $r)
            $o['salvage:'.$r['n']] = [0 => (int)$r['i']];
        foreach (DB::World()->select('SELECT DISTINCT LOWER(`PowerName`) AS `n`, `ItemID` AS `i` FROM mod_cityofheroes_inspiration') as $r)
            $o[$r['n']] = [0 => (int)$r['i']];

        foreach ($o as &$levels)
            ksort($levels);

        return self::$boosts = $o;
    }

    // the item of a name at a level: the nearest one, for a recipe the nearest at or below (CoHBoostGetNearestItemID, GetRecipeItemAtLevel)
    private static function itemAtLevel(string $name, int $level) : int
    {
        $levels = self::itemsByName()[$name] ?? [];
        if (!$levels)
            return 0;

        if (isset($levels[$level]) || count($levels) == 1)
            return $levels[$level] ?? reset($levels);

        $best = null;
        foreach (array_keys($levels) as $l)
            if (strpos($name, 'recipe:') === 0 ? ($best === null || $l <= $level) : ($best === null || abs($l - $level) <= abs($best - $level)))
                $best = $l;

        return $levels[$best];
    }

    // [item => how many on average] of one roll of an item set
    private static function expandSet(string $name, int $level, int $depth) : array
    {
        $key = strtolower($name).'|'.$level;
        if (isset(self::$setMemo[$key]))
            return self::$setMemo[$key];

        $out = [];
        if (stripos($name, 'RT.') === 0)
            $out = self::expandTable(substr($name, 3), $level, $depth + 1);
        else if ($set = self::itemSet($name))
        {
            $total = array_sum(array_column($set, 'Weight'));
            foreach ($set as $e)
            {
                $p     = $e['Weight'] / $total;
                $lower = strtolower($e['PowerName']);
                $at    = $e['IsFixedLevel'] ? (int)$e['Level'] : $level + (int)$e['Level'];
                if (strpos($lower, 'table:') === 0)
                {
                    foreach (self::expandTable(substr($lower, 6), $level, $depth + 1) as $i => $n)
                        $out[$i] = ($out[$i] ?? 0) + $p * $n;
                    continue;
                }

                $isSalvage = strpos($lower, 'salvage:') === 0;
                if (strpos($lower, 'recipe:') !== 0 && !$isSalvage)
                    $at = min(max($at, 1), 53);

                if ($i = self::itemAtLevel($lower, $at))
                    $out[$i] = ($out[$i] ?? 0) + $p * ($isSalvage ? min(max((int)$e['Level'], 1), 100) : 1);
            }
        }

        return self::$setMemo[$key] = $out;
    }

    // [item => how many on average] of a table no condition of group or origin is in (the tables the item sets name)
    private static function expandTable(string $table, int $level, int $depth) : array
    {
        $out = [];
        if ($depth <= 3)
            foreach (self::tableSets($table, min(max($level, 1), 255), $depth) as $s)
                foreach ($s['items'] as $i => $n)
                    $out[$i] = ($out[$i] ?? 0) + $n;

        return $out;
    }

    // a table's sets at a level with what each gives on average: [groups, isDefault, origins, items]
    public static function tableSets(string $table, int $level, int $depth = 0) : array
    {
        $out = [];
        foreach (self::dropRows($table, $level) as $dropGroups)
        {
            $s = $dropGroups[0];
            if (!self::meets(trim($s['Requires'])))
                continue;

            $chance = $s['IsAlways'] ? 1 : min(max((float)$s['Chance'], 0), 100) / 100;
            $total  = array_sum(array_map(fn($g) => max(0, $g['DropChance']), $dropGroups));
            if ($chance <= 0 || $total <= 0)
                continue;

            $items = [];
            foreach ($dropGroups as $g)
                foreach (array_filter(array_map('trim', explode(',', $g['ItemSets']))) as $setName)
                    foreach (self::expandSet($setName, $level, $depth) as $i => $n)
                        $items[$i] = ($items[$i] ?? 0) + $n * $chance * max(0, $g['DropChance']) / $total;

            if ($items)
                $out[] = array(
                    'groups'    => array_filter(array_map('trim', explode(',', $s['VillainGroups']))),
                    'isDefault' => (bool)$s['IsDefaultVillainGroup'],
                    'origins'   => array_filter(array_map('trim', explode(',', $s['Origins']))),
                    'items'     => $items
                );
        }

        return $out;
    }

    // does the table name this villain group in any set (one whose condition doesn't hold counts, too)
    private static function isGroupListed(string $table, int $level, string $group) : bool
    {
        foreach (self::dropRows($table, $level) as $dropGroups)
            if (!$dropGroups[0]['IsDefaultVillainGroup'] && self::inList($group, explode(',', $dropGroups[0]['VillainGroups'])))
                return true;

        return false;
    }

    private static function inList(string $name, array $list) : bool
    {
        foreach ($list as $l)
            if (trim($l) !== '' && !strcasecmp(trim($l), $name))
                return true;

        return false;
    }

    // the sets of a table that a villain of this group rolls, for every origin
    public static function setsForGroup(string $table, int $level, string $group) : array
    {
        $listed = self::isGroupListed($table, $level, $group);

        return array_values(array_filter(self::tableSets($table, $level), fn($s) => $s['isDefault'] ? !$listed : (!$s['groups'] || self::inList($group, $s['groups']))));
    }

    // what a villain gives on average at a level, by kind: [kind => number of items per defeat]
    private static function dropsByKind(array $villain, int $level) : array
    {
        $n = [];
        foreach (array_filter(array_merge([$villain['rank'], $villain['rank'].'_Salvage'], array_map('trim', explode(',', $villain['rewards'])))) as $table)
            foreach (self::setsForGroup($table, $level, $villain['group']) as $s)
                if (!$s['origins'] || self::inList(self::ORIGIN, $s['origins']))
                    foreach ($s['items'] as $i => $x)
                        $n[$i] = ($n[$i] ?? 0) + $x;

        if (!$n)
            return [];

        $kinds = [];
        foreach (DB::Aowow()->selectCol('SELECT `id` AS ARRAY_KEY, `category` FROM ?_coh_item WHERE `id` IN (?a)', array_keys($n)) as $i => $cat)
        {
            $kind = isset(self::DROP_KINDS[$cat]) ? (int)$cat : 0;
            $kinds[$kind] = ($kinds[$kind] ?? 0) + $n[$i];
        }

        return $kinds;
    }

    private static function perDefeats(float $n) : string
    {
        if ($n <= 0)
            return '-';

        return $n >= 0.095 ? round($n * 100).' in 100' : '1 in '.Lang::nf(round(1 / $n));
    }

    // the drops block of a villain's page: ['levels' => [min, max], 'rows' => [[kind, at min, at max, link]]]
    public static function dropSummary(array $villain, int $minLevel, int $maxLevel) : ?array
    {
        $minLevel = min(max($minLevel, 1), self::MAX_VILLAIN_LEVEL);
        $maxLevel = min(max($maxLevel, $minLevel), self::MAX_VILLAIN_LEVEL);
        $low      = self::dropsByKind($villain, $minLevel);
        $high     = $maxLevel > $minLevel ? self::dropsByKind($villain, $maxLevel) : $low;
        if (!$low && !$high)
            return null;

        $rows = [];
        foreach (self::DROP_KINDS as $kind => $name)
            if (isset($low[$kind]) || isset($high[$kind]))
                $rows[] = [$name, self::perDefeats($low[$kind] ?? 0), self::perDefeats($high[$kind] ?? 0), '?items&filter=eqi=5;cr=326;crs='.($kind ?: 100).';crv=0'];

        return ['rank' => self::rankName($villain['rank']), 'levels' => [$minLevel, $maxLevel], 'rows' => $rows];
    }

    // which ranks drop an item, from ?_coh_drop
    public static function droppedBy(int $itemId) : array
    {
        if (!Game::isCohItem($itemId) || !self::enabled())
            return [];

        $rows = DB::Aowow()->select('SELECT `rank`, `minLevel`, `maxLevel`, `chance`, `groups`, `origins` FROM ?_coh_drop WHERE `item` = ?d ORDER BY `sort`', $itemId);
        foreach ($rows as &$r)
        {
            $r['rank']   = self::rankName($r['rank']);
            $r['chance'] = self::perDefeats((float)$r['chance']);
            $r['groups'] = implode(', ', array_map([self::class, 'groupName'], array_filter(explode(',', $r['groups']))));
        }

        return $rows;
    }

    // ranks in display order with a drop table of their own
    public static function ranks() : array
    {
        return array_keys(self::RANKS);
    }


    /*********/
    /* items */
    /*********/

    // the kind of each City of Heroes item of a list, for its extra column (kindColumn): the list's own Type column has only Warcraft's classes
    public static function addKinds(array &$rows) : bool
    {
        $ids = array_filter(array_column($rows, 'id'), [Game::class, 'isCohItem']);
        if (!$ids || !self::enabled())
            return false;

        $kinds = DB::Aowow()->selectCol('SELECT `id` AS ARRAY_KEY, `category` FROM ?_coh_item WHERE `id` IN (?a)', $ids);
        foreach ($rows as &$row)
            if (isset($kinds[$row['id']]))
                $row['cohkind'] = self::categoryName((int)$kinds[$row['id']]);

        return !!$kinds;
    }

    public static function kindColumn() : string
    {
        return "\$Listview.funcBox.createSimpleCol('cohkind', 'Kind', '18%', 'cohkind')";
    }

    // infobox lines of an item: its kind, its set, what a recipe makes
    public static function itemInfobox(int $itemId) : array
    {
        $box = [];
        if ($cat = self::itemCategory($itemId))
            $box[] = 'Kind: [url=?items&filter=eqi=5;cr=326;crs='.$cat.';crv=0]'.self::categoryName($cat).'[/url]';

        if ($set = DB::World()->selectRow('SELECT s.`DisplayName` AS `name`, s.`GroupName` AS `group`, s.`MinLevel` AS `min`, s.`MaxLevel` AS `max` FROM mod_cityofheroes_boost_item bi JOIN mod_cityofheroes_boost_set_piece p ON p.`BoostName` = bi.`BoostName` JOIN mod_cityofheroes_boost_set s ON s.`SetName` = p.`SetName` WHERE bi.`ItemID` = ?d LIMIT 1', $itemId))
            $box[] = 'Set: '.$set['name'].' ('.$set['group'].', level '.($set['min'] == $set['max'] ? $set['min'] : $set['min'].' - '.$set['max']).')';

        if ($r = DB::World()->selectRow('SELECT r.`CreationCost` AS `cost`, r.`Components` AS `parts`, (SELECT bi.`ItemID` FROM mod_cityofheroes_boost_item bi WHERE bi.`BoostName` = r.`BoostName` ORDER BY ABS(bi.`Level` - r.`Level`) LIMIT 1) AS `makes` FROM mod_cityofheroes_recipe r WHERE r.`ItemID` = ?d', $itemId))
        {
            if ($r['makes'])
                $box[] = 'Makes: [item='.$r['makes'].']';
            if ($r['cost'])
                $box[] = 'Crafting: '.self::influence((int)$r['cost'], false);
        }

        return $box;
    }

    // the items a recipe makes and needs, for the page's link data
    public static function recipeItems(int $itemId) : array
    {
        $r = self::enabled() ? DB::World()->selectRow('SELECT r.`Components` AS `parts`, (SELECT bi.`ItemID` FROM mod_cityofheroes_boost_item bi WHERE bi.`BoostName` = r.`BoostName` ORDER BY ABS(bi.`Level` - r.`Level`) LIMIT 1) AS `makes` FROM mod_cityofheroes_recipe r WHERE r.`ItemID` = ?d', $itemId) : null;
        if (!$r)
            return ['makes' => 0, 'needs' => []];

        $needs = [];
        foreach (array_filter(explode(',', $r['parts'])) as $p)
        {
            [$i, $n] = array_pad(explode(':', $p), 2, 1);
            $needs[(int)$i] = (int)$n;
        }

        return ['makes' => (int)$r['makes'], 'needs' => $needs];
    }

    // the recipes that need a piece of salvage
    public static function recipesNeeding(int $itemId) : array
    {
        if (!Game::isCohItem($itemId) || !self::enabled())
            return [];

        return array_map('intval', DB::World()->selectCol('SELECT `ItemID` FROM mod_cityofheroes_recipe WHERE CONCAT(",", `Components`) LIKE ?', '%,'.$itemId.':%'));
    }
}

?>
