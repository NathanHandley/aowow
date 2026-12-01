<?php

// EQWOW - EverQuest loot groups of a creature
//
// The converter writes an EQ loot table twice: flattened into creature_loot_template (one row per item, its
// chance = "at least one per kill"), which is what the Drops tab lists, and with its real structure into
// mod_everquest_creature_loot (one row per item, the group fields repeated). mod-everquest rolls the latter
// (EverQuestMod::RollLootTableIntoCounts / RollLootGroupIntoCounts, EQEmu NPC::AddLootTable):
//
//   per group, GroupMultiplier passes: the first GroupMultiplierMin are certain, the rest happen with
//   GroupProbability %; GroupProbability <= 0 never rolls. Each pass is either
//     - DropLimit = 0 and MinDrop = 0: every item rolls on its own at Chance %, ItemMultiplier times
//     - else up to DropLimit picks (at least MinDrop; 10 if over 100 entries and no limit). The first MinDrop
//       picks are certain, every later one happens with 1 - prod(1 - Chance / 100), or always if an item has
//       Chance >= 100. A pick takes exactly one item, weighted Chance / sum(Chance), repeats possible.
//
// This class puts that structure next to the Drops tab rows: group, rule and each item's share of a pick.

if (!defined('AOWOW_REVISION'))
    die('illegal access');


abstract class EQLoot
{
    private const TBL_LOOT = 'mod_everquest_creature_loot';

    private static $hasTable = null;

    /*  [groupId => [
            'items'       => [itemId => ['chance' => %, 'share' => % of a pick | null, 'perKill' => % at least one per kill]],
            'independent' => bool,
            'picks'       => [min, max]  (pick groups),
            'pickChance'  => % that a pick after the certain ones happens,
            'passes'      => [certain, total, probability %],
            'perPass'     => % that one roll of the group drops anything,
            'perKill'     => % that the group drops anything
        ]]
    */
    public static function getGroups(int $npcId) : array
    {
        if (self::$hasTable === null)
            self::$hasTable = !!DB::World()->selectCell('SHOW TABLES LIKE "'.self::TBL_LOOT.'"');

        if (!self::$hasTable)
            return [];

        $rows = DB::World()->select(
           'SELECT   `LootGroupID`, `GroupMultiplier`, `GroupMultiplierMin`, `GroupProbability`, `DropLimit`, `MinDrop`, `ItemTemplateID`, `Chance`, `ItemMultiplier`
            FROM     '.self::TBL_LOOT.'
            WHERE    `CreatureTemplateID` = ?d
            ORDER BY `LootGroupID`, `ID`', $npcId
        );

        $groups = [];
        foreach ($rows as $r)
        {
            $gId = $r['LootGroupID'];
            if (!isset($groups[$gId]))
                $groups[$gId] = ['def' => $r, 'entries' => []];

            $groups[$gId]['entries'][] = $r;
        }

        $result = [];
        foreach ($groups as $gId => ['def' => $def, 'entries' => $entries])
        {
            // passes of the group
            $total   = max(1, $def['GroupMultiplier']);
            $certain = min($total, $def['GroupMultiplierMin']);
            $gProb   = $def['GroupProbability'] <= 0 ? 0.0 : min(100.0, $def['GroupProbability']) / 100;
            if ($gProb >= 1.0)
                $certain = $total;
            if ($gProb <= 0)
                $certain = 0;

            $independent = !$def['DropLimit'] && !$def['MinDrop'];

            $sum    = array_sum(array_column($entries, 'Chance'));
            $noLoot = 1.0;
            $bypass = false;
            foreach ($entries as $e)
            {
                if ($e['Chance'] >= 100)
                    $bypass = true;
                else
                    $noLoot *= (100 - $e['Chance']) / 100;
            }

            $dropLimit = $def['DropLimit'];
            if (count($entries) > 100 && !$dropLimit)
                $dropLimit = 10;
            $dropLimit = max($dropLimit, $def['MinDrop']);
            $minDrop   = min($def['MinDrop'], $dropLimit);
            $pickProb  = $bypass ? 1.0 : 1 - $noLoot;

            // P(item missing after one pass) -> after all passes
            $missPass = function (float $qPass) use ($total, $certain, $gProb) : float
            {
                return pow($qPass, $certain) * pow(1 - $gProb * (1 - $qPass), $total - $certain);
            };

            $items       = [];
            $groupMissPass = 1.0;                           // nothing at all from one pass
            foreach ($entries as $e)
            {
                if ($independent)
                {
                    $q     = pow(1 - min(100, max(0, $e['Chance'])) / 100, max(1, $e['ItemMultiplier']));
                    $share = null;
                    $groupMissPass *= $q;
                }
                else
                {
                    $w     = $sum > 0 ? $e['Chance'] / $sum : 0;
                    $q     = pow(1 - $w, $minDrop) * pow(1 - $pickProb * $w, $dropLimit - $minDrop);
                    $share = $w * 100;
                }

                // the same item twice in one group simply adds up
                $itemId = $e['ItemTemplateID'];
                if (isset($items[$itemId]))
                {
                    $items[$itemId]['q']      *= $q;
                    $items[$itemId]['chance'] += $e['Chance'];
                    if ($share !== null)
                        $items[$itemId]['share'] += $share;
                }
                else
                    $items[$itemId] = ['chance' => $e['Chance'], 'share' => $share, 'q' => $q];
            }

            if (!$independent)
                $groupMissPass = $sum > 0 ? ($minDrop ? 0.0 : pow(1 - $pickProb, $dropLimit)) : 1.0;

            foreach ($items as &$i)
            {
                $i['perKill'] = (1 - $missPass($i['q'])) * 100;
                unset($i['q']);
            }
            unset($i);

            $result[$gId] = array(
                'items'       => $items,
                'independent' => $independent,
                'picks'       => [$minDrop, $dropLimit],
                'pickChance'  => $pickProb * 100,
                'passes'      => [$certain, $total, $gProb * 100],
                'perPass'     => (1 - $groupMissPass) * 100,
                'perKill'     => (1 - $missPass($groupMissPass)) * 100
            );
        }

        return $result;
    }

    // "12.5", "0.25", "100"
    public static function fmtPct(float $pct) : string
    {
        $pct = round($pct, 2);
        $out = Lang::nf($pct, $pct == (int)$pct ? 0 : ($pct >= 10 ? 1 : 2));
        return (strpos($out, '.') !== false ? rtrim(rtrim($out, '0'), '.') : $out).'%';
    }

    // the open world's % column format (npcEQWorldDropCols): whole numbers as they are, else 2 decimals (3 below 1%)
    public static function fmtPctRoll(float $pct) : string
    {
        $out = number_format($pct, $pct < 1 ? 3 : 2, '.', '');
        return rtrim(rtrim($out, '0'), '.').'%';
    }

    /*  The open world copy rolls the whole loot table $rolls times per kill (EQWorldBoss). An item at $perRoll % per roll:
        "5% per roll, rolled 2 times: 9.75% to get at least one (0.25% from both rolls)"; '' when it always or never drops.
        At least one is rounded like EQWorldBoss::scaleLootRows, so it matches the % column.
    */
    public static function rollNote(float $perRoll, int $rolls, bool $tail = false) : string
    {
        $p = min(1.0, max(0.0, $perRoll / 100));
        if ($rolls <= 1 || $p <= 0 || $p >= 1)
            return '';

        $atLeastOne = round((1 - pow(1 - $p, $rolls)) * 100, 3);
        $moreThanOne = (1 - pow(1 - $p, $rolls) - $rolls * $p * pow(1 - $p, $rolls - 1)) * 100;
        $more = $moreThanOne >= 0.01 ? self::fmtPctRoll($moreThanOne) : rtrim(sprintf('%.2g', $moreThanOne), '.').'%';

        return sprintf(Lang::npc(($tail ? 'eqLootRollsTail' : 'eqLootRolls').($rolls == 2 ? '2' : 'N')), self::fmtPctRoll($perRoll), $rolls, self::fmtPctRoll($atLeastOne), $more);
    }

    // the group lines for the open world tab: single item groups get their roll note (the item's chance is the group's)
    public static function worldLines(array $groups, int $rolls) : array
    {
        $lines = [];
        foreach ($groups as $gId => $g)
        {
            $line = self::describe($gId, $g);
            if (count($g['items']) == 1 && ($_ = self::rollNote(round($g['perKill'], 3), $rolls, true)))
                $line .= '; '.$_;
            $lines[] = $line;
        }

        return $lines;
    }

    // one line: how often the group is rolled and what a roll gives
    public static function describe(int $groupId, array $g) : string
    {
        [$certain, $total, $prob] = $g['passes'];
        $n = count($g['items']);

        if ($total <= 1)
            $when = $certain ? Lang::npc('eqLootAlways') : sprintf(Lang::npc('eqLootChance'), self::fmtPct($prob));
        else if ($certain == $total)
            $when = sprintf(Lang::npc('eqLootTimes'), $total);
        else if ($certain)
            $when = sprintf(Lang::npc('eqLootTimesFirst'), $total, $certain, self::fmtPct($prob));
        else
            $when = sprintf(Lang::npc('eqLootTimesChance'), $total, self::fmtPct($prob));

        if ($n == 1)
            $what = $g['perPass'] >= 100 ? Lang::npc('eqLootSingleAlways') : sprintf(Lang::npc('eqLootSingle'), self::fmtPct($g['perPass']));
        else if ($g['independent'])
            $what = sprintf(Lang::npc('eqLootIndependent'), $n);
        else
        {
            [$min, $max] = $g['picks'];
            if ($min == $max)
                $what = sprintf(Lang::npc($max == 1 ? 'eqLootPickOne' : 'eqLootPickN'), $max, $n);
            else
                $what = sprintf(Lang::npc($min ? 'eqLootPickMinMax' : 'eqLootPickUpTo'), $max, $n, $min, self::fmtPct($g['pickChance']));
        }

        return sprintf(Lang::npc('eqLootGroup'), $groupId).Lang::main('colon').$when.', '.$what;
    }

    // short text for the listview cell, e.g. "1 of 5"
    public static function shortRule(array $g) : string
    {
        [$min, $max] = $g['picks'];
        if (count($g['items']) == 1)
            $out = Lang::npc('eqLootShortSingle');
        else if ($g['independent'])
            $out = Lang::npc('eqLootShortEach');
        else
            $out = $min == $max ? sprintf(Lang::npc('eqLootShortPick'), $max, count($g['items'])) : sprintf(Lang::npc('eqLootShortUpTo'), $max, count($g['items']));
        if ($g['passes'][1] > 1)
            $out .= ' &times;'.$g['passes'][1];
        if ($g['passes'][2] < 100)
            $out .= ' @'.self::fmtPct($g['passes'][2]);

        return $out;
    }

    /*  The Drops tab rows regrouped: one row per item and group (an item in two groups gets two rows), with
        eqGroup / eqRule / eqRuleNote / eqShare, percent = this group's chance per kill. Rows of the creature's loot
        template that no group explains are kept as they are, under group 0 ("other").
        $lvRows: the Loot::getResult() rows (keyed by item id for non-staff, but only 'id' is trusted)
        Returns [rows, group description lines]
    */
    public static function regroupRows(array $groups, array $lvRows) : array
    {
        $byItem = [];
        foreach ($lvRows as $row)
            if (isset($row['id']) && !isset($byItem[$row['id']]))
                $byItem[$row['id']] = $row;

        $rows  = [];
        $lines = [];
        $seen  = [];
        foreach ($groups as $gId => $g)
        {
            $rule = self::shortRule($g);
            $note = self::describe($gId, $g);
            $lines[] = $note;

            foreach ($g['items'] as $itemId => $i)
            {
                if (!isset($byItem[$itemId]))           // not in the loot template / no such item
                    continue;

                $seen[$itemId] = true;
                $row = $byItem[$itemId];
                unset($row['pctstack']);                // the template's count spread is for all groups together

                $row['percent']    = round($i['perKill'], 3);
                $row['eqGroup']    = $gId;
                $row['eqRule']     = $rule;
                $row['eqRuleNote'] = $note;
                if ($i['share'] !== null && count($g['items']) > 1)
                    $row['eqShare'] = round($i['share'], 2);

                $rows[] = $row;
            }
        }

        foreach ($byItem as $itemId => $row)
        {
            if (isset($seen[$itemId]))
                continue;

            $row['eqGroup']    = 0;
            $row['eqRule']     = Lang::npc('eqLootShortOther');
            $row['eqRuleNote'] = Lang::npc('eqLootOther');
            $rows[] = $row;
        }

        return [$rows, $lines];
    }
}

?>
