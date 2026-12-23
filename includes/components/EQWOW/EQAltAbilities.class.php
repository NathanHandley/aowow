<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');


// EQWOW - the EverQuest alternate abilities (AAs) of a class, from mod_everquest_aa*: three trees per class, as the game shows them
class EQAltAbilities
{
    // mod_everquest_aa.kind of the abilities that are used (EverQuestAAKind ACTIVE, ACTIVE_SCRIPT, ACTIVE_TOGGLE); the others always work
    public const ACTIVE_KINDS = [4, 5, 6];

    // [eqClass => [tree => [name, tierPoints, tiers, abilities => [[id, name, description, ranks, icon, active, tier, column, prereqId, prereqRanks, spells]..]]]]
    // only what can be bought: enabled abilities with a place in one of the class' trees
    public static function trees() : array
    {
        static $trees = null;
        if ($trees !== null)
            return $trees;

        $trees = [];
        if (!DB::World()->selectCell('SHOW TABLES LIKE "mod_everquest_aa_tree_slot"'))
            return $trees;

        foreach (DB::World()->select('SELECT * FROM mod_everquest_aa_tree ORDER BY `eqclass`, `tree`') as $t)
            $trees[(int)$t['eqclass']][(int)$t['tree']] = array(
                'name'       => $t['name'],
                'tierPoints' => (int)$t['tier_points'],
                'tiers'      => (int)$t['tiers'],
                'abilities'  => []
            );

        $spells = [];                                       // [aa => [rank => spellId]]
        foreach (DB::World()->select('SELECT `aa_id`, `rank`, `spell_id` FROM mod_everquest_aa_rank WHERE `spell_id` <> 0 ORDER BY `aa_id`, `rank`') as $r)
            $spells[(int)$r['aa_id']][] = (int)$r['spell_id'];

        $rows = DB::World()->select(
           'SELECT   s.*, a.`ranks`, a.`kind`, a.`icon`, t.`name`, t.`description`
            FROM     mod_everquest_aa_tree_slot s
            JOIN     mod_everquest_aa a ON a.`id` = s.`aa_id`
            JOIN     mod_everquest_aa_text t ON t.`aa_id` = s.`aa_id`
            WHERE    a.`enabled` = 1
            ORDER BY s.`eqclass`, s.`tree`, s.`tier`, s.`column`'
        );
        foreach ($rows as $r)
            if (isset($trees[(int)$r['eqclass']][(int)$r['tree']]))
                $trees[(int)$r['eqclass']][(int)$r['tree']]['abilities'][] = array(
                    'id'          => (int)$r['aa_id'],
                    'name'        => $r['name'],
                    'description' => $r['description'],
                    'ranks'       => (int)$r['ranks'],
                    'icon'        => strtolower($r['icon']),
                    'active'      => in_array($r['kind'], self::ACTIVE_KINDS) ? 1 : 0,
                    'tier'        => (int)$r['tier'],
                    'column'      => (int)$r['column'],
                    'prereqId'    => (int)$r['prereq_aa'],
                    'prereqRanks' => (int)$r['prereq_ranks'],
                    'spells'      => $spells[(int)$r['aa_id']] ?? []
                );

        return $trees;
    }

    // rows for the listview template eqaa (static/js/eqclass.js)
    public static function listviewData(int $eqClass) : array
    {
        $data = [];
        foreach (self::trees()[$eqClass] ?? [] as $tree)
        {
            $names = array_column($tree['abilities'], 'name', 'id');
            foreach ($tree['abilities'] as $a)
            {
                $row = array(
                    'id'          => $a['id'],
                    'name'        => $a['name'],
                    'icon'        => $a['icon'],
                    'tree'        => $tree['name'],
                    'tier'        => $a['tier'],
                    'ranks'       => $a['ranks'],
                    'active'      => $a['active'],
                    'description' => $a['description']
                );
                if ($a['spells'])
                    $row['spell'] = $a['spells'][0];
                if ($a['prereqId'])
                    $row['needs'] = [$names[$a['prereqId']] ?? '', $a['prereqRanks']];

                $data[] = $row;
            }
        }

        return $data;
    }
}

?>
