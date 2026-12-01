<?php

// EQWOW - EverQuest melee specials of a creature (Flurry, Rampage, Area / Wild Rampage)
//
// The converter writes them from EQ npc_types.special_abilities into mod_everquest_creature; mod-everquest
// rolls them in EverQuestMod::UpdateCreatureSpecialAttacks. A per-creature value of 0 means "use the
// server default" (EverQuest.CombatSkills.* in mod-everquest's conf). The defaults are mirrored here as
// aowow config values (eqwow_combat_*, defaults = the mod's conf.dist) and must be kept in step with the
// server's Everquest.conf by hand. WorldScale comes from mod_everquest_systemconfigs like on the server.

if (!defined('AOWOW_REVISION'))
    die('illegal access');


abstract class EQCombatAbilities
{
    // mod-everquest defaults (conf.dist "EverQuest.CombatSkills.*"), used if the config rows are missing
    public const DEFAULT_FLURRY_CHANCE          = 20;
    public const DEFAULT_RAMPAGE_CHANCE         = 20;
    public const DEFAULT_RAMPAGE_RANGE          = 75;       // EQ units, scaled by WorldScale
    public const DEFAULT_WILDRAMPAGE_CHANCE     = 20;
    public const DEFAULT_WILDRAMPAGE_MAXTARGETS = 999;
    public const DEFAULT_WORLD_SCALE            = 0.29;
    public const MIN_ROUND_TIME_MS              = 1000;     // the mod never rolls faster than once a second

    private const TBL_CREATURE = 'mod_everquest_creature';
    private const TBL_CONFIG   = 'mod_everquest_systemconfigs';

    private static $hasTable   = null;
    private static $worldScale = null;

    // the config rows come from setup/updates, which the EQWOW update scripts never apply (see EQWorldBoss)
    private static function cfg(string $key, $default)
    {
        return Cfg::has($key) ? Cfg::get($key) : $default;
    }

    private static function worldScale() : float
    {
        if (self::$worldScale === null)
        {
            $scale = 0.0;
            if (DB::World()->selectCell('SHOW TABLES LIKE "'.self::TBL_CONFIG.'"'))
                $scale = floatVal(DB::World()->selectCell('SELECT `Value` FROM '.self::TBL_CONFIG.' WHERE `Key` = "WorldScale"'));

            self::$worldScale = $scale > 0 ? $scale : self::DEFAULT_WORLD_SCALE;
        }

        return self::$worldScale;
    }

    /*  null if the creature has none of them, else
        [
            'roundMs'     => attack round length (ms) the specials are rolled at,
            'flurry'      => null | ['chance' => %, 'default' => bool],
            'rampage'     => null | ['chance' => %, 'default' => bool, 'range' => yd, 'defaultRange' => bool, 'damage' => %],
            'wildRampage' => null | ['chance' => %, 'default' => bool, 'maxTargets' => n, 'defaultTargets' => bool, 'damage' => %]
        ]
    */
    public static function get(int $npcId) : ?array
    {
        if (self::$hasTable === null)
            self::$hasTable = !!DB::World()->selectCell('SHOW TABLES LIKE "'.self::TBL_CREATURE.'"');

        if (!self::$hasTable)
            return null;

        $row = DB::World()->selectRow(
           'SELECT `FlurryEnabled`, `FlurryChancePct`, `RampageEnabled`, `RampageChancePct`, `RampageRange`, `RampageDamagePct`,
                   `WildRampageEnabled`, `WildRampageChancePct`, `WildRampageMaxTargets`, `WildRampageDamagePct`, `AttackRoundTimeInMS`, IFNULL(ct.`BaseAttackTime`, 0) AS `BaseAttackTime`
            FROM      '.self::TBL_CREATURE.' ec
            LEFT JOIN creature_template ct ON ct.`entry` = ec.`CreatureTemplateID`
            WHERE     ec.`CreatureTemplateID` = ?d', $npcId
        );

        if (!$row || (!$row['FlurryEnabled'] && !$row['RampageEnabled'] && !$row['WildRampageEnabled']))
            return null;

        // same timer as the mod: the EQ attack delay if the converter set one, else the WoW main-hand swing time
        $roundMs = $row['AttackRoundTimeInMS'] > 0 ? $row['AttackRoundTimeInMS'] : $row['BaseAttackTime'];

        $result = array(
            'roundMs'     => max(self::MIN_ROUND_TIME_MS, $roundMs),
            'flurry'      => null,
            'rampage'     => null,
            'wildRampage' => null
        );

        if ($row['FlurryEnabled'] && self::cfg('EQWOW_COMBAT_FLURRY_ENABLED', 1))
            $result['flurry'] = array(
                'chance'  => $row['FlurryChancePct'] ?: intVal(self::cfg('EQWOW_COMBAT_FLURRY_CHANCE', self::DEFAULT_FLURRY_CHANCE)),
                'default' => !$row['FlurryChancePct']
            );

        // a per-creature range is already in yards (the converter scaled it), the default is in EQ units
        if ($row['RampageEnabled'] && self::cfg('EQWOW_COMBAT_RAMPAGE_ENABLED', 1))
            $result['rampage'] = array(
                'chance'       => $row['RampageChancePct'] ?: intVal(self::cfg('EQWOW_COMBAT_RAMPAGE_CHANCE', self::DEFAULT_RAMPAGE_CHANCE)),
                'default'      => !$row['RampageChancePct'],
                'range'        => $row['RampageRange'] ?: floatVal(self::cfg('EQWOW_COMBAT_RAMPAGE_RANGE', self::DEFAULT_RAMPAGE_RANGE)) * self::worldScale(),
                'defaultRange' => !$row['RampageRange'],
                'damage'       => $row['RampageDamagePct'] ?: 100
            );

        if ($row['WildRampageEnabled'] && self::cfg('EQWOW_COMBAT_WILDRAMPAGE_ENABLED', 1))
            $result['wildRampage'] = array(
                'chance'         => $row['WildRampageChancePct'] ?: intVal(self::cfg('EQWOW_COMBAT_WILDRAMPAGE_CHANCE', self::DEFAULT_WILDRAMPAGE_CHANCE)),
                'default'        => !$row['WildRampageChancePct'],
                'maxTargets'     => $row['WildRampageMaxTargets'] ?: intVal(self::cfg('EQWOW_COMBAT_WILDRAMPAGE_TARGETS', self::DEFAULT_WILDRAMPAGE_MAXTARGETS)),
                'defaultTargets' => !$row['WildRampageMaxTargets'],
                'damage'         => $row['WildRampageDamagePct'] ?: 100
            );

        if (!$result['flurry'] && !$result['rampage'] && !$result['wildRampage'])
            return null;

        // only one special per round, rolled in this order, so a later one only gets the rounds the earlier ones left
        $left = 1.0;
        foreach (['flurry', 'rampage', 'wildRampage'] as $k)
        {
            if (!$result[$k])
                continue;

            $p = min(100, $result[$k]['chance']) / 100;
            $result[$k]['effective'] = $left * $p * 100;
            $result[$k]['perMinute'] = $left * $p * 60000 / $result['roundMs'];
            $left *= 1 - $p;
        }

        return $result;
    }
}

?>
