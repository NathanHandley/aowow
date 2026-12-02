<?php

// EQWOW - pregenerated reverse lookups
//
// MergedWorlds spells have 12 effects (and 8 reagents), items 5 spell slots. Pages that ask "which spells create item X /
// trigger spell X / use item X as a reagent / have X as an effect's misc value" or "which items use spell X" OR across all of
// those columns, which no index can serve: every such list was a full scan of ?_spell (~0.4 s) or ?_items (~0.2 s).
// sqlgen reverselookup (run by every `php aowow --sql`) writes each non-zero value of those columns with the id of its row into
// ?_reverse_lookup. A page narrows its own, unchanged, condition to the ids listed there: same rows, read by primary key.
// Without the table (a database that has not had --sql since) the condition is left as it was.

if (!defined('AOWOW_REVISION'))
    die('illegal access');


abstract class ReverseLookup
{
    // kind => [table, columns, how many]; value = the column's content, id = the row's id
    public const CREATE_ITEM   = 1;                         // ?_spell effect1-12CreateItemId
    public const TRIGGER_SPELL = 2;                         // ?_spell effect1-12TriggerSpell
    public const MISC_VALUE    = 3;                         // ?_spell effect1-12MiscValue
    public const REAGENT       = 4;                         // ?_spell reagent1-8
    public const ITEM_SPELL    = 5;                         // ?_items spellId1-5

    public const SOURCES = array(
        self::CREATE_ITEM   => ['?_spell', 'effect%dCreateItemId', MAX_SPELL_EFFECTS],
        self::TRIGGER_SPELL => ['?_spell', 'effect%dTriggerSpell', MAX_SPELL_EFFECTS],
        self::MISC_VALUE    => ['?_spell', 'effect%dMiscValue',    MAX_SPELL_EFFECTS],
        self::REAGENT       => ['?_spell', 'reagent%d',            8],
        self::ITEM_SPELL    => ['?_items', 'spellId%d',            5]
    );

    private static $ready = null;

    // ids of the rows that have $value (one or a list) in one of $kind's columns; null if the table is not there
    public static function ids(int $kind, int|array $value) : ?array
    {
        $value = array_map('intVal', (array)$value);
        if (!$value || in_array(0, $value))                 // 0 is not in the table
            return null;

        if (self::$ready === null)                          // prefix + reverse_lookup (sqlgen reverselookup), with rows
            self::$ready = DB::Aowow()->selectCell('SHOW TABLES LIKE ?', '%reverse_lookup') && DB::Aowow()->selectCell('SELECT 1 FROM ?_reverse_lookup LIMIT 1');

        if (!self::$ready)
            return null;

        return DB::Aowow()->selectCol('SELECT DISTINCT `id` FROM ?_reverse_lookup WHERE `kind` = ?d AND `value` IN (?a) ORDER BY `id` ASC', $kind, $value);
    }

    // $conditions (a list's condition array) narrowed to the rows ids() finds, and $also; they stay as they were if there is no lookup
    public static function narrow(int $kind, int|array $value, array $conditions, array $also = [], string $idField = 'id') : array
    {
        $ids = self::ids($kind, $value);
        if ($ids === null)
            return $conditions;

        if ($also)
            $ids = array_values(array_unique(array_merge($ids, array_map('intVal', $also))));

        // $conditions becomes a sub group: it needs its link, and a limit in it stays on the outside
        $outer = array_values(array_filter($conditions, 'is_int'));
        $inner = array_values(array_filter($conditions, fn($c) => !is_int($c)));
        if (!in_array('OR', $inner, true) && !in_array('AND', $inner, true))
            array_unshift($inner, 'AND');

        // an empty list must match nothing: ['id', []] would be dropped from the query and match everything
        $outer[] = $ids ? [$idField, $ids] : ['0'];
        $outer[] = $inner;

        return $outer;
    }
}

?>
