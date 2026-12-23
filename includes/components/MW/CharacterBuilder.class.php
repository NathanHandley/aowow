<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');


// MergedWorlds - the classes of every game as the server knows them (mw_class, core MWClasses), and the data of the character builder
// (?character-builder): dataset() is written to datasets/builder by setup/tools/filegen/robuilder.ss.php and read by static/js/builder/
class CharacterBuilder
{
    public const WORLD_WOW = 0;
    public const WORLD_RO  = 1;
    public const WORLD_COH = 2;
    public const WORLD_EQ  = 5;

    // mw_class.flags MW_CLASS_FLAG_NOT_OFFERED (MWClasses.h): in the registry, but no player can take it
    private const CLASS_NOT_OFFERED = 0x1;

    /* What the server knows from its code and its config only, no table has it.  Check these when one of them changes on the server:
         in RULES below
           metaPoints 80     config MW.Meta.MaxPoints
           talentRate 1      config Rate.Talent
           levelCap 71       config EverQuest.Player.LevelCap: a level that can't be reached (the realms set it; the default is 0, no cap)
           talentLevel 10    code   Player::CalculateTalentsPoints
         in static/js/builder/
           two different roles, a class needs one of them     core.js       MWClassMgr::HasClassMatrixAttributes and the class closed reasons (MWClasses.h, MW_CLASS_CLOSED_*)
           the Secondary is another class, its level counts
           up to the Primary's                                core.js       Player::_CheckSecondaryClassRequest
           Warcraft Primary + EverQuest Secondary: Bonus      core.js       MWClassMgr::GetBonusClass
           AA points: level - 1, any more from experience     abilities.js  mod-everquest
           5 points in the rows above for each row            abilities.js  mod-everquest (AAs), DBC talents
           health and mana from stamina and intellect         stats.js      Player::UpdateMaxHealth, UpdateMaxPower, GetClassBaseMana
    */
    private const RULES = array(
        'metaPoints'  => 80,                                // MW.Meta.MaxPoints: floor(points x levels gained / (top level - 1)) of the Primary (MWMetaMgr::PointsFor)
        'talentRate'  => 1,                                 // Rate.Talent
        'talentLevel' => 10                                 // the first talent point: (level - 9) x rate; a Secondary's level is at most the Primary's (Player::CalculateTalentsPoints)
    );

    // EverQuest.Player.LevelCap (0: none): Warcraft and EverQuest classes stop at the level below it, the other worlds' classes at their own top level
    private const LEVEL_CAP        = 71;
    private const LEVEL_CAP_WORLDS = [self::WORLD_WOW, self::WORLD_EQ];

    // what static/js/builder/ knows how to show and to check
    private const GRID_VERSION = 3;
    private const NODE_KINDS   = [0, 1, 2, 3, 6];           // start, small, large, Keystone, ring
    private const EDGE_SHAPES  = [0, 1, 2];                 // straight, arc about the middle, arc about cx, cy

    // one row of mw_class: role_mask and alignment_mask have bit (1 << n) for role n (1 Heavy, 2 Light, 3 Caster, 4 Support) and
    // alignment n (1 Good, 2 Neutral, 3 Evil).  Null without the table or the class
    public static function getClass(int $world, int $classId) : ?array
    {
        return self::classes()[$world][$classId] ?? null;
    }

    // [world => [classId => row]] in the creation pages' order
    public static function classes() : array
    {
        static $classes = null;
        if ($classes === null)
        {
            $classes = [];
            if (DB::World()->selectCell('SHOW TABLES LIKE "mw_class"'))
                foreach (DB::World()->select('SELECT * FROM mw_class ORDER BY `world`, `list_order`, `class_id`') as $r)
                    $classes[(int)$r['world']][(int)$r['class_id']] = $r;
        }

        return $classes;
    }

    // everything the page needs but the talents (datasets/<locale>/talents-<class>) and the Ragnarok jobs and skills (datasets/ro-builder).
    // $errors gets a line for everything the page couldn't show or check as the server does
    public static function dataset(array &$errors) : array
    {
        $data = array(
            'rules'   => self::RULES,
            'worlds'  => [],                                // world => top level, the one Meta Points are counted to (MWMetaMgr::GetTopLevel)
            'levels'  => [],                                // world => the highest level a player can reach
            'pairs'   => [],                                // [primary's world mask, secondary's world mask]: a pair is allowed if one of them has both
            'classes' => [],                                // [world, id, name, roles, alignments, genders, class whose level stats it uses, mana]
            'bonus'   => [],                                // WoW class => EQ class: the Bonus class of a WoW Primary with an EQ Secondary
            'jobs'    => [],                                // RO class => [[job, the same for women]..] from the job a character of the class starts at
            'stats'   => [],                                // class => [[health, mana, str, agi, sta, int, spi]..] by level
            'races'   => [],                                // race => [str, agi, sta, int, spi]
            'coh'     => [],                                // CoH class => [health..] by level
            'meta'    => [],
            'aa'      => []                                 // EQ class => EQAltAbilities::trees()
        );

        foreach (['mw_world', 'mw_world_rule', 'mw_class', 'mw_class_stage', 'mw_meta_grid', 'mw_meta_node', 'mw_meta_edge', 'mw_meta_node_effect', 'mw_meta_node_text', 'mw_meta_stat_text', 'mw_meta_cap', 'mw_meta_point_source'] as $table)
            if (!DB::World()->selectCell('SHOW TABLES LIKE ?', $table))
                $errors[] = 'table '.$table.' is missing';

        if ($errors)
            return $data;

        foreach (DB::World()->select('SELECT * FROM mw_world') as $w)
        {
            $top = (int)($w['play_max_level'] ?: $w['max_level']);
            $data['worlds'][(int)$w['world']] = $top;
            $data['levels'][(int)$w['world']] = self::LEVEL_CAP && in_array($w['world'], self::LEVEL_CAP_WORLDS) ? min($top, self::LEVEL_CAP - 1) : $top;
        }

        foreach (DB::World()->select('SELECT DISTINCT `primary_world_mask` AS "p", `secondary_world_mask` AS "s" FROM mw_world_rule') as $r)
            $data['pairs'][] = [(int)$r['p'], (int)$r['s']];

        foreach (self::classes() as $world => $classes)
            foreach ($classes as $id => $c)
                if (!($c['flags'] & self::CLASS_NOT_OFFERED))
                    $data['classes'][] = [$world, $id, $c['name'], (int)$c['role_mask'], (int)$c['alignment_mask'], (int)$c['gender_mask'], (int)$c['stat_wow_class'], $c['power_mask'] & 1];

        if (!$data['classes'] || !$data['pairs'])
            $errors[] = 'no classes or no rules for pairs of classes';

        if (DB::World()->selectCell('SHOW TABLES LIKE "mod_everquest_classmap"'))
            foreach (DB::World()->select('SELECT `wowclass`, `eqclass_base` FROM mod_everquest_classmap') as $m)
                $data['bonus'][(int)$m['wowclass']] = (int)$m['eqclass_base'];

        $data['aa'] = EQAltAbilities::trees();
        foreach (self::classes()[self::WORLD_EQ] ?? [] as $id => $c)
            if (empty($data['aa'][$id]))
                $errors[] = 'no alternate abilities for the EverQuest class '.$c['name'];

        foreach (DB::World()->select('SELECT * FROM mw_class_stage WHERE `world` = ?d ORDER BY `class_id`, `step`', self::WORLD_RO) as $s)
        {
            // a reborn character starts anew as High Novice
            if ($s['stage_id'] == 4001)
                $data['jobs'][(int)$s['class_id']] = [];

            $data['jobs'][(int)$s['class_id']][] = [(int)$s['stage_id'], (int)($s['stage_id_female'] ?: $s['stage_id'])];
        }

        foreach (DB::World()->select('SELECT * FROM player_class_stats ORDER BY `Class`, `Level`') as $s)
            $data['stats'][(int)$s['Class']][] = array_map('intval', [$s['BaseHP'], $s['BaseMana'], $s['Strength'], $s['Agility'], $s['Stamina'], $s['Intellect'], $s['Spirit']]);

        foreach (DB::World()->select('SELECT * FROM player_race_stats ORDER BY `Race`') as $s)
            $data['races'][(int)$s['Race']] = array_map('intval', [$s['Strength'], $s['Agility'], $s['Stamina'], $s['Intellect'], $s['Spirit']]);

        if (DB::World()->selectCell('SHOW TABLES LIKE "mod_cityofheroes_class_level"'))
        {
            $names = array_column(self::classes()[self::WORLD_COH] ?? [], 'class_id', 'name');
            foreach (DB::World()->select('SELECT a.`DisplayName`, l.`MaxHitPoints` FROM mod_cityofheroes_class_level l JOIN mod_cityofheroes_archetype a ON a.`ClassName` = l.`ClassName` ORDER BY l.`ClassName`, l.`Level`') as $l)
                if (isset($names[$l['DisplayName']]))
                    $data['coh'][(int)$names[$l['DisplayName']]][] = round($l['MaxHitPoints'], 1);
        }

        // the server writes its build here at every start: says which rules the page shows
        $data['built'] = [(string)DB::World()->selectCell('SELECT `core_revision` FROM version LIMIT 1') ?: '?', (string)DB::World()->selectCell('SELECT CURDATE()')];
        $data['meta']  = self::metaGrid($data['levels'], $errors);

        return $data;
    }

    private static function metaGrid(array $levels, array &$errors) : array
    {
        $grid = array(
            'version' => (int)DB::World()->selectCell('SELECT `version` FROM mw_meta_grid ORDER BY `id` LIMIT 1'),
            'nodes'   => [],                                // [id, kind, x, y, start's role, roles 1 << (role - 1), name, flavor, [[stat, value]..], [[worlds, text]..], cost]
            'edges'   => [],                                // [node, node, shape, cx, cy]
            'stats'   => [],                                // stat => [[worlds (0: all), name, format]..]
            'caps'    => [],                                // stat => [max, min]
            'sources' => []                                 // names of the points that aren't from levels, of the levels a player can reach
        );

        if ($grid['version'] != self::GRID_VERSION)
            $errors[] = 'Meta grid version '.$grid['version'].' is not the one the builder knows ('.self::GRID_VERSION.')';

        $effects = $texts = $stats = [];
        foreach (DB::World()->select('SELECT * FROM mw_meta_stat_text ORDER BY `stat`, `worlds`') as $s)
            $grid['stats'][(int)$s['stat']][] = [(int)$s['worlds'], $s['name'], $s['format']];

        foreach (DB::World()->select('SELECT * FROM mw_meta_node_effect ORDER BY `node`, `idx`') as $e)
        {
            $effects[(int)$e['node']][] = [(int)$e['stat'], (float)$e['value']];
            if ($e['flags'])
                $errors[] = 'Meta node '.$e['node'].' has an effect with flags '.$e['flags'].', the builder knows none';
            if (!isset($grid['stats'][(int)$e['stat']]))
                $errors[] = 'Meta stat '.$e['stat'].' (node '.$e['node'].') has no text';
        }

        foreach (DB::World()->select('SELECT * FROM mw_meta_node_text ORDER BY `node`, `idx`') as $t)
            $texts[(int)$t['node']][] = [(int)$t['worlds'], $t['text']];

        foreach (DB::World()->select('SELECT * FROM mw_meta_node ORDER BY `id`') as $n)
        {
            $id = (int)$n['id'];
            if (!in_array($n['kind'], self::NODE_KINDS))
                $errors[] = 'Meta node '.$id.' is of the unknown kind '.$n['kind'];
            if ($n['exclusive_group'] || $n['world_tag'] != 255)
                $errors[] = 'Meta node '.$id.' has an exclusive group or a world tag, the builder knows neither';

            $grid['nodes'][] = [$id, (int)$n['kind'], (int)$n['x'], (int)$n['y'], (int)$n['start_role'], (int)$n['role_mask'], $n['name'], $n['flavor'], $effects[$id] ?? [], $texts[$id] ?? [], (int)$n['cost']];
        }

        foreach (DB::World()->select('SELECT * FROM mw_meta_edge ORDER BY `a`, `b`') as $e)
        {
            if (!in_array($e['shape'], self::EDGE_SHAPES))
                $errors[] = 'Meta edge '.$e['a'].' - '.$e['b'].' is of the unknown shape '.$e['shape'];

            $grid['edges'][] = [(int)$e['a'], (int)$e['b'], (int)$e['shape'], (int)$e['cx'], (int)$e['cy']];
        }

        foreach (DB::World()->select('SELECT * FROM mw_meta_cap') as $c)
        {
            $c = array_values($c);
            $grid['caps'][(int)$c[0]] = [$c[1] === null ? null : (float)$c[1], $c[2] === null ? null : (float)$c[2]];
        }

        foreach (DB::World()->select('SELECT `name`, `points`, `world`, `class_level` FROM mw_meta_point_source ORDER BY `id`') as $s)
            if ($s['class_level'] <= ($levels[(int)$s['world']] ?? 0))
                $grid['sources'][] = [$s['name'], (int)$s['points']];

        if (!$grid['nodes'])
            $errors[] = 'the Meta grid is empty';

        return $grid;
    }

    // names of the set bits of a role or alignment mask, $which: 'roles' or 'alignments' (Lang::builder)
    public static function maskNames(int $mask, string $which) : array
    {
        return array_values(array_filter(Lang::builder($which), fn($id) => $mask & (1 << $id), ARRAY_FILTER_USE_KEY));
    }
}

?>
