<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

if (!CLI)
    die('not in cli mode');


/*
    EQWOW: aowow_reverse_lookup - every non-zero value of the spell and item columns pages search across (ReverseLookup::SOURCES:
    effect1-12CreateItemId, effect1-12TriggerSpell, effect1-12MiscValue, reagent1-8 of ?_spell; spellId1-5 of ?_items) with the
    id of its row, so "which spells create item X" and the like read an index instead of the whole table.
    Built from ?_spell and ?_items, set based (one pass per kind, no rows through PHP), by every full --sql.
*/

CLISetup::registerSetup("sql", new class extends SetupScript
{
    protected $info = array(
        'reverselookup' => [[], CLISetup::ARGV_PARAM, 'Compiles the reverse lookups over spell effects, reagents and item spells from aowow_spell and aowow_items.']
    );

    protected $setupAfter = [['spell', 'items'], []];

    public function generate(array $ids = []) : bool
    {
        DB::Aowow()->query(
           'CREATE TABLE IF NOT EXISTS ?_reverse_lookup (
                `kind`  TINYINT UNSIGNED NOT NULL,
                `value` INT NOT NULL,
                `id`    INT UNSIGNED NOT NULL,
                PRIMARY KEY (`kind`, `value`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        DB::Aowow()->query('TRUNCATE ?_reverse_lookup');

        foreach (ReverseLookup::SOURCES as $kind => [$table, $column, $n])
        {
            // one pass over the table: each row joined with the numbers 1..n, the n-th column picked by CASE
            $case = $nums = [];
            for ($i = 1; $i <= $n; $i++)
            {
                $case[] = 'WHEN '.$i.' THEN t.`'.sprintf($column, $i).'`';
                $nums[] = $i == 1 ? 'SELECT 1 AS `i`' : 'SELECT '.$i;
            }

            DB::Aowow()->query(
               'INSERT INTO ?_reverse_lookup (`kind`, `value`, `id`)
                SELECT DISTINCT ?d, x.`value`, x.`id`
                FROM   (SELECT CASE n.`i` '.implode(' ', $case).' END AS `value`, t.`id` FROM '.$table.' t JOIN ('.implode(' UNION ALL ', $nums).') n) x
                WHERE  x.`value` <> 0',
                $kind
            );
        }

        $counts = DB::Aowow()->selectCol('SELECT `kind` AS ARRAY_KEY, COUNT(*) FROM ?_reverse_lookup GROUP BY `kind`');
        CLI::write('[reverselookup] '.array_sum($counts).' rows ('.implode(', ', array_map(fn($k, $c) => $k.': '.$c, array_keys($counts), $counts)).')', CLI::LOG_BLANK, true, true);

        return true;
    }
});

?>
