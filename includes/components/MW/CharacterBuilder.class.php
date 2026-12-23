<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');


// MergedWorlds - the classes of every game as the server knows them (mw_class, core MWClasses)
class CharacterBuilder
{
    public const WORLD_WOW = 0;
    public const WORLD_RO  = 1;
    public const WORLD_COH = 2;
    public const WORLD_EQ  = 5;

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

    // names of the set bits of a role or alignment mask, $which: 'roles' or 'alignments' (Lang::builder)
    public static function maskNames(int $mask, string $which) : array
    {
        return array_values(array_filter(Lang::builder($which), fn($id) => $mask & (1 << $id), ARRAY_FILTER_USE_KEY));
    }
}

?>
