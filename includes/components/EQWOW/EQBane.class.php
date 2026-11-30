<?php

// EQWOW - EverQuest bane damage on weapons
//
// A weapon's bane adds to each of its hits against a creature of one EQ body type or race (mod-everquest's
// EverQuestMod::GetWeaponBaneDamage).  The converter writes it to mod_everquest_item_template (BaneDamage,
// BaneEQBodyType, BaneEQRaceID, the amount on the WOW scale of the weapon's damage) and, for the game's tooltip,
// as a line of the item's description: "Bane: +<amount> damage against <targets>." (ItemTemplate.GetBaneDamageDescriptionLine).
// The game client shows that line under the damage per second line, with the damage per second against the
// targets, and leaves it out of the quoted description; the item tooltip here does the same.
//
// The "Bane against" item filter (cr=325) picks one of TARGETS: an EQ body type, or an EQ race at 1000 + its id.

if (!defined('AOWOW_REVISION'))
    die('illegal access');


abstract class EQBane
{
    public const RACE_KEY_OFFSET = 1000;

    // Every bane target the EQ items have, in the filter's order: key => [label, body types, race id]
    public const TARGETS = array(
          3 => ['Undead',               [3],          0],
         14 => ['Greater Akheva',       [14],         0],
         19 => ['Zek',                  [19],         0],
         12 => ['Vampire',              [12],         0],
          1 => ['Humanoid',             [1],          0],
         24 => ['Summoned',             [24, 27, 28], 0],
         18 => ['Draz Nurakk',          [18],         0],
          7 => ['Magical',              [7],          0],
         25 => ['Plant',                [25],         0],
          6 => ['Extraplanar',          [6],          0],
       1230 => ['Akheva',               [],           230],
       1202 => ['Grimling',             [],           202],
       1051 => ['Lizard Man',           [],           51],
       1236 => ['Lord Inquisitor Seru', [],           236],
       1217 => ['Shissar',              [],           217],
       1232 => ['Sonic Wolf',           [],           232],
       1060 => ['Skeleton',             [],           60],
       1206 => ['Owlbear',              [],           206],
       1039 => ['Gnoll',                [],           39],
       1208 => ['Vampyre',              [],           208],
       1220 => ['Stonegrabber',         [],           220],
       1020 => ['Doppleganger',         [],           20],
       1215 => ['Tegi',                 [],           215]
    );

    private const LINE_PREFIX         = 'Bane: +';
    private const LINE_TARGETS_PREFIX = ' damage against ';

    // [amount, targets, the description without the bane line] from an item's description, or null when it has no bane line.
    // The line starts the description or follows a "|n", and ends with a period before the next "|n" or the end
    public static function parse(?string $description) : ?array
    {
        if (!$description)
            return null;

        if (!preg_match('/(^|\|n)Bane: \+(\d+) damage against ([^|]+?)\.(?=\|n|$)/i', $description, $m, PREG_OFFSET_CAPTURE))
            return null;

        $amount  = (int)$m[2][0];
        $targets = $m[3][0];
        if ($amount <= 0)
            return null;

        // Cut the line and the line break that joined it to the rest
        $start = $m[0][1];
        $end   = $start + strlen($m[0][0]);
        if ($m[1][0] === '' && substr($description, $end, 2) === '|n')
            $end += 2;

        return [$amount, $targets, substr($description, 0, $start).substr($description, $end)];
    }

    // The item ids whose bane damage compares to $value by $op ('>', '>=', ...), from the world database
    public static function itemIdsByDamage(string $op, int $value) : array
    {
        return DB::World()->selectCol('SELECT `ItemTemplateID` FROM mod_everquest_item_template WHERE `BaneDamage` > 0 AND `BaneDamage` '.$op.' ?d', $value);
    }

    // The item ids with a bane against one of TARGETS
    public static function itemIdsByTarget(int $key) : array
    {
        if (!isset(self::TARGETS[$key]))
            return [];

        [, $bodyTypes, $raceId] = self::TARGETS[$key];
        if ($raceId)
            return DB::World()->selectCol('SELECT `ItemTemplateID` FROM mod_everquest_item_template WHERE `BaneDamage` > 0 AND `BaneEQRaceID` = ?d', $raceId);

        return DB::World()->selectCol('SELECT `ItemTemplateID` FROM mod_everquest_item_template WHERE `BaneDamage` > 0 AND `BaneEQBodyType` IN (?a)', $bodyTypes);
    }
}

?>
