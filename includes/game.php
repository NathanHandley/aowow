<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');


class Game
{
    public static $resistanceFields         = array(
        null,           'resHoly',      'resFire',      'resNature',    'resFrost',     'resShadow',    'resArcane'
    );

    public static $rarityColorStings        = array(        // zero-indexed
        '9d9d9d',       'ffffff',       '1eff00',       '0070dd',       'a335ee',       'ff8000',       'e5cc80',       'e6cc80'
    );

    public static $specIconStrings          = array(
        -1 =>  'inv_misc_questionmark',
         0 =>  'spell_nature_elementalabsorption',
         6 => ['spell_deathknight_bloodpresence', 'spell_deathknight_frostpresence', 'spell_deathknight_unholypresence' ],
        11 => ['spell_nature_starfall',           'ability_racial_bearform',         'spell_nature_healingtouch'        ],
         3 => ['ability_hunter_beasttaming',      'ability_marksmanship',            'ability_hunter_swiftstrike'       ],
         8 => ['spell_holy_magicalsentry',        'spell_fire_firebolt02',           'spell_frost_frostbolt02'          ],
         2 => ['spell_holy_holybolt',             'spell_holy_devotionaura',         'spell_holy_auraoflight'           ],
         5 => ['spell_holy_wordfortitude',        'spell_holy_holybolt',             'spell_shadow_shadowwordpain'      ],
         4 => ['ability_rogue_eviscerate',        'ability_backstab',                'ability_stealth'                  ],
         7 => ['spell_nature_lightning',          'spell_nature_lightningshield',    'spell_nature_magicimmunity'       ],
         9 => ['spell_shadow_deathcoil',          'spell_shadow_metamorphosis',      'spell_shadow_rainoffire'          ],
         1 => ['ability_rogue_eviscerate',        'ability_warrior_innerrage',       'ability_warrior_defensivestance'  ]
    );

    public static $questClasses             = array(
        -2 =>  [    0],
         0 =>  [    1,     3,     4,     8,     9,    10,    11,    12,    25,    28,    33,    36,    38,    40,    41,    44,    45,    46,    47,    51,    85,   130,   132,   139,   154,   267,  1497,  1519,  1537,  2257,  3430,  3431,  3433,  3487,  4080,  4298],
         1 =>  [   14,    15,    16,    17,   141,   148,   188,   215,   220,   331,   357,   361,   363,   400,   405,   406,   440,   490,   493,   618,  1377,  1637,  1638,  1657,  1769,  3524,  3525,  3526,  3557],
         2 =>  [  206,   209,   491,   717,   718,   719,   721,   722,   796,  1176,  1196,  1337,  1477,  1581,  1583,  1584,  1941,  2017,  2057,  2100,  2366,  2367,  2437,  2557,  3535,  3562,  3688,  3713,  3714,  3715,  3716,  3717,  3789,  3790,  3791,  3792,  3842,  3847,  3848,  3849,  3905,  4100,  4131,  4196,  4228,  4264,  4265,  4272,  4277,  4415,  4416,  4494,  4522,  4723,  4809,  4813,  4820],
         3 =>  [ 1977,  2159,  2677,  2717,  3428,  3429,  3456,  3457,  3606,  3607,  3805,  3836,  3845,  3923,  3959,  4075,  4273,  4493,  4500,  4603,  4722,  4812,  4987],
         4 =>  [ -372,  -263,  -262,  -261,  -162,  -161,  -141,   -82,   -81,   -61],
         5 =>  [ -373,  -371,  -324,  -304,  -264,  -201,  -182,  -181,  -121,  -101,   -24],
         6 =>  [  -25,  2597,  3277,  3358,  3820,  4384,  4710],
         7 =>  [-1010,  -368,  -367,  -365,  -344,  -241,    -1],
         8 =>  [ 3483,  3518,  3519,  3520,  3521,  3522,  3523,  3679,  3703],
         9 =>  [-1005, -1003, -1002, -1001,  -376,  -375,  -374,  -370,  -369,  -366,  -364,   -41,   -22],  // 22: seasonal
        10 =>  [   65,    66,    67,   210,   394,   495,  2817,  3537,  3711,  4024,  4197,  4395,  4742],
        // EQWOW: EverQuest continents (categories = continent map ids, zones from mod_everquest_viewer_zone/aowow_zones)
       895 =>  [5103, 5105, 5124, 5136, 5122, 5129, 5104, 5143, 5146, 5147, 5149, 5150, 5153, 5161, 5185, 5164, 5165, 5167, 5111, 5170, 5202, 5171, 5173, 5175, 5174, 5176, 5137, 5190, 5178, 5177, 5180, 5181, 5186, 5130, 5148, 5100, 5187, 5191, 5193, 5194, 5145, 5195, 5201, 5189, 5206, 5204, 5192, 5203, 5102, 5131, 5215, 5116, 5138, 5188],
       896 =>  [5128, 5126, 5127, 5160, 5184, 5208, 5151, 5220, 5213],
       897 =>  [5101, 5107, 5169, 5117, 5110, 5218, 5141, 5159, 5166, 5157, 5132, 5182, 5156, 5133, 5207],
       898 =>  [5113, 5114, 5108, 5125, 5135, 5139, 5112, 5155, 5158, 5162, 5163, 5179, 5196, 5198, 5205, 5121, 5106, 5119, 5120, 5134, 5183, 5212, 5214, 5216, 5221, 5109],
       899 =>  [5115, 5118, 5172, 5123, 5152, 5211, 5154, 5144, 5168, 5197, 5199, 5200, 5209, 5142, 5210, 5140, 5217, 5219, 5222],
       891 =>  [5550, 5573, 5549, 5559, 5563, 5562, 5574, 5556, 5564, 5565, 5557, 5548, 5555, 5571, 5561, 5547, 5558, 5599, 5551, 5570, 5560, 5553, 5567, 5569, 5552, 5568, 5572, 5566, 5554],
    );

    // zoneorsort for quests need updating
    // partially points non-instanced area with identical name for instance quests
    public static $questSortFix             = array(
        -221 => 440,                                        // Treasure Map => Tanaris
        -284 => 0,                                          // Special => Misc (some quests get shuffled into seasonal)
        151  => 0,                                          // Designer Island => Misc
        22   => 0,                                          // Programmer Isle
        35   => 33,                                         // Booty Bay => Stranglethorn Vale
        131  => 132,                                        // Kharanos => Coldridge Valley
        24   => 9,                                          // Northshire Abbey => Northshire Valley
        279  => 36,                                         // Dalaran Crater => Alterac Mountains
        4342 => 4298,                                       // Acherus: The Ebon Hold => The Scarlet Enclave
        2079 => 15,                                         // Alcaz Island => Dustwallow Marsh
        1939 => 440,                                        // Abyssal Sands => Tanaris
        393  => 363,                                        // Darkspeer Strand => Valley of Trials
        702  => 141,                                        // Rut'theran Village => Teldrassil
        221  => 220,                                        // Camp Narache => Red Cloud Mesa
        1116 => 357,                                        // Feathermoon Stronghold => Feralas
        236  => 209,                                        // Shadowfang Keep
        4769 => 4742,                                       // Hrothgar's Landing => Hrothgar's Landing
        4613 => 4395,                                       // Dalaran City => Dalaran
        4522 => 210,                                        // Icecrown Citadell => Icecrown
        3896 => 3703,                                       // Aldor Rise => Shattrath City
        3696 => 3522,                                       // The Barrier Hills => Blade's Edge Mountains
        2839 => 2597,                                       // Alterac Valley
        19   => 1977,                                       // Zul'Gurub
        4445 => 4273,                                       // Ulduar
        2300 => 1941,                                       // Caverns of Time
        3545 => 3535,                                       // Hellfire Citadel
        2562 => 3457,                                       // Karazhan
        3840 => 3959,                                       // Black Temple
        1717 => 491,                                        // Razorfen Kraul
        978  => 1176,                                       // Zul'Farrak
        133  => 721,                                        // Gnomeregan
        3607 => 3905,                                       // Serpentshrine Cavern
        3845 => 3842,                                       // Tempest Keep
        1517 => 1337,                                       // Uldaman
        1417 => 1477                                        // Sunken Temple
    );

    public static $questSubCats             = array(
        1    => [132],                                      // Dun Morogh: Coldridge Valley
        12   => [9],                                        // Elwynn Forest: Northshire Valley
        141  => [188],                                      // Teldrassil: Shadowglen
        3524 => [3526],                                     // Azuremyst Isle: Ammen Vale

        14   => [363],                                      // Durotar: Valley of Trials
        85   => [154],                                      // Tirisfal Glades: Deathknell
        215  => [220],                                      // Mulgore: Red Cloud Mesa
        3430 => [3431],                                     // Eversong Woods: Sunstrider Isle

        46   => [25],                                       // Burning Steppes: Blackrock Mountain
        361  => [1769],                                     // Felwood: Timbermaw Hold
        3519 => [3679],                                     // Terokkar: Skettis
        3535 => [3562, 3713, 3714],                         // Hellfire Citadel
        3905 => [3715, 3716, 3717],                         // Coilfang Reservoir
        3688 => [3789, 3790, 3792],                         // Auchindoun
        1941 => [2366, 2367, 4100],                         // Caverns of Time
        3842 => [3847, 3848, 3849],                         // Tempest Keep
        4522 => [4809, 4813, 4820]                          // Icecrown Citadel
    );

    /*  why:
        Because petSkills (and ranged weapon skills) are the only ones with more than two skillLines attached. Because Left Joining ?_spell with ?_skillLineability  causes more trouble than it has uses.
        Because this is more or less the only reaonable way to fit all that information into one database field, so..
        .. the indizes of this array are bits of skillLine2OrMask in ?_spell if skillLineId1 is negative
    */
    public static $skillLineMask            = array(        // idx => [familyId, skillLineId]
        -1 => array(                                        // Pets (Hunter)
            [ 1, 208],          [ 2, 209],          [ 3, 203],          [ 4, 210],          [ 5, 211],          [ 6, 212],          [ 7, 213],  // Wolf,       Cat,          Spider,       Bear,        Boar,      Crocolisk,    Carrion Bird
            [ 8, 214],          [ 9, 215],          [11, 217],          [12, 218],          [20, 236],          [21, 251],          [24, 653],  // Crab,       Gorilla,      Raptor,       Tallstrider, Scorpid,   Turtle,       Bat
            [25, 654],          [26, 655],          [27, 656],          [30, 763],          [31, 767],          [32, 766],          [33, 765],  // Hyena,      Bird of Prey, Wind Serpent, Dragonhawk,  Ravager,   Warp Stalker, Sporebat
            [34, 764],          [35, 768],          [37, 775],          [38, 780],          [39, 781],          [41, 783],          [42, 784],  // Nether Ray, Serpent,      Moth,         Chimaera,    Devilsaur, Silithid,     Worm
            [43, 786],          [44, 785],          [45, 787],          [46, 788]                                                               // Rhino,      Wasp,         Core Hound,   Spirit Beast
        ),
        -2 => array(                                        // Pets (Warlock)
            [15, 189],          [16, 204],          [17, 205],          [19, 207],          [23, 188],          [29, 761]                       // Felhunter,  Voidwalker,   Succubus,     Doomguard,   Imp,       Felguard
        ),
        -3 => array(                                        // Ranged Weapons
            [null, 45],         [null, 46],         [null, 226]                                                                                 // Bow,         Gun,         Crossbow
        )
    );

    public static $trainerTemplates         = array(        // TYPE => Id => templateList
        Type::CHR_CLASS => array(
              1 => [-200001, -200002],                      // Warrior
              2 => [-200003, -200004, -200020, -200021],    // Paladin
              3 => [-200013, -200014],                      // Hunter
              4 => [-200015, -200016],                      // Rogue
              5 => [-200011, -200012],                      // Priest
              6 => [-200019],                               // DK
              7 => [-200017, -200018],                      // Shaman (HighlevelAlly Id missing..?)
              8 => [-200007, -200008],                      // Mage
              9 => [-200009, -200010],                      // Warlock
             11 => [-200005, -200006]                       // Druid
        ),
        Type::SKILL => array(
            171 => [-201001, -201002, -201003],             // Alchemy
            164 => [-201004, -201005, -201006, -201007, -201008],// Blacksmithing
            333 => [-201009, -201010, -201011],             // Enchanting
            202 => [-201012, -201013, -201014, -201015, -201016, -201017], // Engineering
            182 => [-201018, -201019, -201020],             // Herbalism
            773 => [-201021, -201022, -201023],             // Inscription
            755 => [-201024, -201025, -201026],             // Jewelcrafting
            165 => [-201027, -201028, -201029, -201030, -201031, -201032], // Leatherworking
            186 => [-201033, -201034, -201035],             // Mining
            393 => [-201036, -201037, -201038],             // Skinning
            197 => [-201039, -201040, -201041, -201042],    // Tailoring
            356 => [-202001, -202002, -202003],             // Fishing
            185 => [-202004, -202005, -202006],             // Cooking
            129 => [-202007, -202008, -202009],             // First Aid
            762 => [-202010, -202011, -202012]              // Riding
        )
    );

    public static $sockets                  = array(        // jsStyle Strings
        'meta',                         'red',                          'yellow',                       'blue'
    );

    public static $class2SpellFamily        = array(
    //  null    Warrior Paladin Hunter  Rogue   Priest  DK      Shaman  Mage    Warlock null    Druid
        null,   4,      10,     9,      8,      6,      15,     11,     3,      5,      null,   7
    );

    // EQWOW begin - id => name lists used to extend the hardcoded stock-WoW filter dropdowns
    // (template/bricks/filter.tpl.php) and enum whitelists (Filter::__construct) with EverQuest data
    public static function eqFilterZones() : array
    {
        static $zones = null;
        if ($zones === null)
            $zones = DB::Aowow()->selectCol('SELECT `id` AS ARRAY_KEY, `name_loc0` FROM ?_zones WHERE `id` >= 5100 AND `id` < ?d AND `parentArea` = 0 ORDER BY `name_loc0`', self::RO_AREA_MIN);   // ROWOW: RO areas start at RO_AREA_MIN

        return $zones;
    }

    // ROWOW begin - Ragnarok Online content as the MergedWorlds converter numbers it (Ragnarok\ConfigurationRagnarok.cs:
    // RO_DBCID_MAP_ID_START/END, RO_DBCID_AREATABLE_ID_START/END, RO_SQL_ITEM_TEMPLATE_ENTRY_END). Every RO map is an area of its
    // own; sqlgen/zones lists them as zones (parentArea 0) in two categories, Midgard (the maps stitched into the Midgard world
    // map) and the RO maps on WoW maps of their own (dungeon levels, interiors, instances)
    public const RO_MAP_MIN          = 1500;
    public const RO_MAP_MAX          = 2999;
    public const RO_AREA_MIN         = 10000;
    public const RO_AREA_MAX         = 12999;
    public const RO_MIDGARD_MAP      = 2453;                // the stitched Midgard world map, also its zone category
    public const RO_ZONE_CAT_WORLD   = 2453;
    public const RO_ZONE_CAT_INDOORS = 1500;                // not a Map.dbc id
    public const RO_ITEM_ID_MAX      = 239999;
    public const RO_CREATURE_ID_MIN  = 100000;              // MergedWorlds: the converter's RO_SQL_CREATURETEMPLATE_ENTRY_LOW / HIGH (RO monsters and NPCs)
    public const RO_CREATURE_ID_MAX  = 149999;

    public static function roFilterZones() : array
    {
        static $zones = null;
        if ($zones === null)
            $zones = DB::Aowow()->selectCol('SELECT `id` AS ARRAY_KEY, `name_loc0` FROM ?_zones WHERE `id` BETWEEN ?d AND ?d AND `parentArea` = 0 AND (`cuFlags` & ?d) = 0 ORDER BY `name_loc0`',
                self::RO_AREA_MIN, self::RO_AREA_MAX, CUSTOM_EXCLUDE_FOR_LISTVIEW);

        return $zones;
    }

    // item id range occupied by Ragnarok Online items: from the first item of mod_rowow_item (WoW item id <-> RO item id)
    // to the converter's RO item range end, so the RO companion carriers (not in mod_rowow_item) count too.
    // [min, max], or null when the mod tables are absent
    public static function roItemIdRange() : ?array
    {
        static $range = false;
        if ($range === false)
        {
            $range = null;
            if (DB::World()->selectCell('SHOW TABLES LIKE "mod_rowow_item"'))
                if ($min = DB::World()->selectCell('SELECT MIN(`ItemTemplateID`) FROM mod_rowow_item'))
                    $range = [(int)$min, max(self::RO_ITEM_ID_MAX, (int)DB::World()->selectCell('SELECT MAX(`ItemTemplateID`) FROM mod_rowow_item'))];
        }

        return $range;
    }
    // ROWOW end

    // COHWOW begin - City of Heroes content as the MergedWorlds converter numbers it (CityOfHeroes\ConfigurationCityOfHeroes.cs:
    // COH_DBCID_MAP_ID, COH_DBCID_AREATABLE_ID, COH_SQL_CREATURETEMPLATE_ENTRY and _ENTRY_2, COH_SQL_ITEM_TEMPLATE_ENTRY).  The creatures
    // are in two blocks: mod-vanilla-naxxramas has 250000-250097.  sqlgen/cityofheroes sorts the zones into the categories
    public const COH_AREA_MIN           = 13000;
    public const COH_AREA_MAX           = 15999;
    public const COH_CREATURE_ID_RANGES = [[200000, 249999], [251000, 299999]];
    public const COH_ITEM_ID_MIN        = 240000;
    public const COH_ITEM_ID_MAX        = 999999;
    public const COH_ZONE_CAT_HERO      = 3901;             // not Map.dbc ids; the names: Lang::coh('zoneCats'), static/js/coh-menus.js
    public const COH_ZONE_CAT_VILLAIN   = 3902;
    public const COH_ZONE_CAT_PRAETORIA = 3903;
    public const COH_ZONE_CAT_SHARED    = 3904;
    public const COH_ZONE_CAT_EVENT     = 3905;
    public const COH_ZONE_CAT_MISSION   = 3906;             // never listed, only reached by links

    public static function cohFilterZones() : array
    {
        static $zones = null;
        if ($zones === null)
            $zones = DB::Aowow()->selectCol('SELECT `id` AS ARRAY_KEY, `name_loc0` FROM ?_zones WHERE `id` BETWEEN ?d AND ?d AND `parentArea` = 0 AND (`cuFlags` & ?d) = 0 ORDER BY `name_loc0`, `id`',
                self::COH_AREA_MIN, self::COH_AREA_MAX, CUSTOM_EXCLUDE_FOR_LISTVIEW);

        return $zones;
    }

    public static function isCohCreature(int $id) : bool
    {
        foreach (self::COH_CREATURE_ID_RANGES as [$min, $max])
            if ($id >= $min && $id <= $max)
                return true;

        return false;
    }

    public static function isCohItem(int $id) : bool
    {
        return $id >= self::COH_ITEM_ID_MIN && $id <= self::COH_ITEM_ID_MAX;
    }
    // COHWOW end

    // MergedWorlds: the last id of each type that Warcraft itself has; what is above it, of whichever world, is unknown to other Warcraft
    // sites.  Types not named here are Warcraft's own
    private const WOW_LAST_IDS = array(
        Type::NPC         => 44999,
        Type::OBJECT      => 269999,
        Type::ITEM        => 56806,
        Type::QUEST       => 29999,
        Type::SPELL       => 80864,
        Type::ZONE        => 5099,
        Type::FACTION     => 1199,
        Type::ACHIEVEMENT => 4999,
        Type::CHR_RACE    => 99,
        Type::SKILL       => 809,
        Type::SOUND       => 21999,
        Type::CURRENCY    => 341
    );

    public static function isWarcraftId(int $type, int $id) : bool
    {
        return $id <= (self::WOW_LAST_IDS[$type] ?? $id);
    }

    public static function eqFilterFactions() : array
    {
        static $factions = null;
        if ($factions === null)
            $factions = DB::Aowow()->selectCol('SELECT `id` AS ARRAY_KEY, `name_loc0` FROM ?_factions WHERE `parentFactionId` = 1200 ORDER BY `name_loc0`');

        return $factions;
    }

    // item id range occupied by EverQuest items, published by the converter via
    // mod_everquest_systemconfigs - [min, max], or null when the mod tables are absent
    public static function eqItemIdRange() : ?array
    {
        static $range = false;
        if ($range === false)
        {
            $range = null;
            if (DB::World()->selectCell('SHOW TABLES LIKE "mod_everquest_systemconfigs"'))
            {
                $_ = DB::World()->selectCol('SELECT `Key` AS ARRAY_KEY, `Value` FROM mod_everquest_systemconfigs WHERE `Key` IN ("ItemTemplateIDMin", "ItemTemplateIDMax")');
                if (isset($_['ItemTemplateIDMin'], $_['ItemTemplateIDMax']))
                    $range = [(int)$_['ItemTemplateIDMin'], (int)$_['ItemTemplateIDMax']];
            }
        }

        return $range;
    }

    // MergedWorlds: creature template id range occupied by EverQuest creatures, published by the converter via mod_everquest_systemconfigs -
    // [min, max], or null when the mod tables are absent
    public static function eqCreatureIdRange() : ?array
    {
        static $range = false;
        if ($range === false)
        {
            $range = null;
            if (DB::World()->selectCell('SHOW TABLES LIKE "mod_everquest_systemconfigs"'))
            {
                $_ = DB::World()->selectCol('SELECT `Key` AS ARRAY_KEY, `Value` FROM mod_everquest_systemconfigs WHERE `Key` IN ("CreatureTemplateIDMin", "CreatureTemplateIDMax")');
                if (isset($_['CreatureTemplateIDMin'], $_['CreatureTemplateIDMax']))
                    $range = [(int)$_['CreatureTemplateIDMin'], (int)$_['CreatureTemplateIDMax']];
            }
        }

        return $range;
    }

    // primary (baked-in) EQ class per WoW class from mod_everquest_classmap - every WoW class
    // always is its eqclass_base, so "usable by <WoW class>" includes that EQ class' items
    // [wowClassId => eqClassId (1-15)], empty when the mod tables are absent
    public static function eqPrimaryClasses() : array
    {
        static $map = null;
        if ($map === null)
        {
            $map = [];
            if (DB::World()->selectCell('SHOW TABLES LIKE "mod_everquest_classmap"'))
                $map = DB::World()->selectCol('SELECT `wowclass` AS ARRAY_KEY, `eqclass_base` FROM mod_everquest_classmap');
        }

        return $map;
    }

    // all EverQuest area names (subzones included) plus the Norrath continent map ids (895+,
    // they double as category ids in listview notes) - merged into g_zones / g_quest_sorts
    // by template/bricks/head.tpl.php so location and quest category columns resolve everywhere
    public static function eqZoneNames() : array
    {
        static $names = null;
        if ($names === null)
        {
            $names = DB::Aowow()->selectCol('SELECT `id` AS ARRAY_KEY, `name_loc0` FROM ?_zones WHERE `id` >= 5100');

            if (DB::World()->selectCell('SHOW TABLES LIKE "mod_everquest_viewer_zone"'))
                $names += DB::World()->selectCol('SELECT `MapID` AS ARRAY_KEY, `DescriptiveName` FROM mod_everquest_viewer_zone WHERE `IsContinent` <> 0');
        }

        return $names;
    }
    // EQWOW end

    public static function getReputationLevelForPoints($pts)
    {
        if ($pts >= 41999)
            return REP_EXALTED;
        else if ($pts >= 20999)
            return REP_REVERED;
        else if ($pts >= 8999)
            return REP_HONORED;
        else if ($pts >= 2999)
            return REP_FRIENDLY;
        else if ($pts >= 0)
            return REP_NEUTRAL;
        else if ($pts >= -3000)
            return REP_UNFRIENDLY;
        else if ($pts >= -6000)
            return REP_HOSTILE;
        else
            return REP_HATED;
    }

    public static function getTaughtSpells(&$spell)
    {
        $extraIds = [-1];                                    // init with -1 to prevent empty-array errors
        $lookup   = [-1];
        switch (gettype($spell))
        {
            case 'object':
                if (get_class($spell) != 'SpellList')
                    return [];

                $lookup[] = $spell->id;
                foreach ($spell->canTeachSpell() as $idx)
                    $extraIds[] = $spell->getField('effect'.$idx.'TriggerSpell');

                break;
            case 'integer':
                $lookup[] = $spell;
                break;
            case 'array':
                $lookup = $spell;
                break;
            default:
                return [];
        }

        // EQWOW - AzerothCore dropped spell_learn_spell (gone from acore_world since the 2026-09-01 rebuild). selectCol()
        // returns false for a missing table, and array_merge(false, ...) threw on every spell page and on every item with
        // an on-use spell, which aowow renders as "Page not found". Only query the table if it exists; treat a failed query as empty.
        static $hasLearnSpellTable = null;
        if ($hasLearnSpellTable === null)
            $hasLearnSpellTable = (bool)DB::World()->selectCell('SHOW TABLES LIKE ?', 'spell_learn_spell');

        // note: omits required spell and chance in skill_discovery_template
        $data = array_merge(
            $hasLearnSpellTable ? (DB::World()->selectCol('SELECT spellId FROM spell_learn_spell WHERE entry IN (?a)', $lookup) ?: []) : [],
            DB::World()->selectCol('SELECT spellId FROM skill_discovery_template WHERE reqSpell IN (?a)', $lookup) ?: [],
            $extraIds
        );

        // return list of integers, not strings
        $data = array_map('intVal', $data);

        return $data;
    }

    public static function getPageText($ptId)
    {
        $pages = [];
        while ($ptId)
        {
            if ($row = DB::World()->selectRow('SELECT ptl.Text AS Text_loc?d, pt.* FROM page_text pt LEFT JOIN page_text_locale ptl ON pt.ID = ptl.ID AND locale = ? WHERE pt.ID = ?d', Lang::getLocale()->value, Lang::getLocale()->json(), $ptId))
            {
                $ptId = $row['NextPageID'];
                $pages[] = Util::parseHtmlText(Util::localizedString($row, 'Text'));
            }
            else
            {
                trigger_error('Referenced PageTextId #'.$ptId.' is not in DB', E_USER_WARNING);
                break;
            }
        }

        return $pages;
    }


    /*********************/
    /* World Pos. Checks */
    /*********************/

    private static $alphaMapCache = [];

    private static function alphaMapCheck(int $areaId, array &$set) : bool
    {
        $file = 'cache/alphaMaps/'.$areaId.'.png';
        if (!file_exists($file))                            // file does not exist (probably instanced area)
            return false;

        // invalid and corner cases (literally)
        if (!is_array($set) || empty($set['posX']) || empty($set['posY']) || $set['posX'] >= 100 || $set['posY'] >= 100)
        {
            $set = null;
            return true;
        }

        if (empty(self::$alphaMapCache[$areaId]))
            self::$alphaMapCache[$areaId] = imagecreatefrompng($file);

        // alphaMaps are 1000 x 1000, adapt points [black => valid point]
        if (!imagecolorat(self::$alphaMapCache[$areaId], $set['posX'] * 10, $set['posY'] * 10))
            $set = null;

        return true;
    }

    public static function checkCoords(array $points) : array
    {
        $result   = [];
        $capitals = array(                                  // capitals take precedence over their surroundings
            1497, 1637, 1638, 3487,                         // Undercity,      Ogrimmar,  Thunder Bluff, Silvermoon City
            1519, 1537, 1657, 3557,                         // Stormwind City, Ironforge, Darnassus,     The Exodar
            3703, 4395                                      // Shattrath City, Dalaran
        );

        foreach ($points as $res)
        {
            if (self::alphaMapCheck($res['areaId'], $res))
            {
                if (!$res)
                    continue;

                // some rough measure how central the spawn is on the map (the lower the number, the better)
                // 0: perfect center; 1: touches a border
                $q = abs( (($res['posX'] - 50) / 50) * (($res['posY'] - 50) / 50) );

                if (empty($result) || $result[0] > $q)
                    $result = [$q, $res];
            }
            else if (in_array($res['areaId'], $capitals))   // capitals (auto-discovered) and no hand-made alphaMap available
                return $res;
            else if (empty($result))                        // add with lowest quality if alpha map is missing
                $result = [1.0, $res];
        }

        // spawn does not really match on a map, but we need at least one result
        if (!$result)
        {
            usort($points, function ($a, $b) { return ($a['dist'] < $b['dist']) ? -1 : 1; });
            $result = [1.0, $points[0]];
        }

        return $result[1];
    }

    public static function getWorldPosForGUID(int $type, int ...$guids) : array
    {
        $result = [];

        switch ($type)
        {
            case Type::NPC:
                $result = DB::World()->select('SELECT `guid` AS ARRAY_KEY,              `id`, `map`        AS `mapId`, `position_x` AS `posX`, `position_y` AS `posY` FROM creature        WHERE `guid` IN (?a)', $guids);
                break;
            case Type::OBJECT:
                $result = DB::World()->select('SELECT `guid` AS ARRAY_KEY,              `id`, `map`         AS `mapId`, `position_x` AS `posX`, `position_y` AS `posY` FROM gameobject      WHERE `guid` IN (?a)', $guids);
                break;
            case Type::SOUND:
                $result = DB::AoWoW()->select('SELECT `id`   AS ARRAY_KEY, `soundId` AS `id`,                  `mapId`,                 `posX`,                 `posY` FROM ?_soundemitters WHERE `id`   IN (?a)', $guids);
                break;
            case Type::ZONE:
                $result = DB::Aowow()->select('SELECT -`id`  AS ARRAY_KEY,              `id`, `parentMapId` AS `mapId`, `parentX`    AS `posX`, `parentY`    AS `posY` FROM ?_zones         WHERE -`id`  IN (?a)', $guids);
                break;
            case Type::AREATRIGGER:
                $result = [];
                if ($base = array_filter($guids, function ($x) { return $x > 0; }))
                    $result = array_replace($result, DB::AoWoW()->select('SELECT `id`   AS ARRAY_KEY,          `id`,          `mapId`,                 `posX`,                 `posY` FROM ?_areatrigger   WHERE `id`   IN (?a)', $base));
                if ($endpoints = array_filter($guids, function ($x) { return $x < 0; }))
                    $result = array_replace($result, DB::World()->select(
                       'SELECT -`ID`          AS ARRAY_KEY, ID          AS `id`,    `target_map` AS `mapId`, `target_position_x` AS `posX`, `target_position_y` AS `posY` FROM areatrigger_teleport WHERE -`id`          IN (?a) UNION
                        SELECT -`entryorguid` AS ARRAY_KEY, entryorguid AS `id`, `action_param1` AS `mapId`, `target_x`          AS `posX`, `target_y`          AS `posY` FROM smart_scripts        WHERE -`entryorguid` IN (?a) AND `source_type` = ?d AND `action_type` = ?d',
                        $endpoints, $endpoints, SmartAI::SRC_TYPE_AREATRIGGER, SmartAction::ACTION_TELEPORT
                     ));
                break;
            default:
                trigger_error('Game::getWorldPosForGUID - instanced with unsupported TYPE #'.$type, E_USER_WARNING);
        }

        if ($diff = array_diff($guids, array_keys($result)))
            trigger_error('Game::getWorldPosForGUID - no spawn points for TYPE #'.$type.' GUIDS: '.implode(', ', $diff), E_USER_WARNING);

        return $result;
    }

    public static function worldPosToZonePos(int $mapId, float $posX, float $posY, int $areaId = 0, int $floor = -1) : array
    {
        if (!$mapId < 0)
            return [];

        $query =
           'SELECT
                x.`id`,
                x.`areaId`,
                IF(x.`defaultDungeonMapId` < 0, x.`floor` + 1, x.`floor`) AS `floor`,
                IF(dm.`id` IS NOT NULL OR x.`defaultDungeonMapId` < 0, 1, 0) AS `multifloor`,
                ROUND((x.`maxY` - ?d) * 100 / (x.`maxY` - x.`minY`), 1) AS `posX`,
                ROUND((x.`maxX` - ?d) * 100 / (x.`maxX` - x.`minX`), 1) AS `posY`,
                SQRT(POWER(ABS((x.`maxY` - ?d) * 100 / (x.`maxY` - x.`minY`) - 50), 2) +
                     POWER(ABS((x.`maxX` - ?d) * 100 / (x.`maxX` - x.`minX`) - 50), 2)) AS `dist`
            FROM
                (SELECT 0 AS `id`, `areaId`,     `mapId`, `right` AS `minY`, `left` AS `maxY`, `top` AS `maxX`, `bottom` AS `minX`, 0 AS `floor`, 0 AS `worldMapAreaId`, `defaultDungeonMapId` FROM ?_worldmaparea wma UNION
                 SELECT   dm.`id`, `areaId`, wma.`mapId`,            `minY`,           `maxY`,          `maxX`,             `minX`,      `floor`,      `worldMapAreaId`, `defaultDungeonMapId` FROM ?_worldmaparea wma
                 JOIN   ?_dungeonmap dm ON dm.`mapId` = wma.`mapId` WHERE wma.`mapId` NOT IN (0, 1, 530, 571) OR wma.`areaId` = 4395) x
            LEFT JOIN
                ?_dungeonmap dm ON dm.`mapId` = x.`mapId` AND dm.`worldMapAreaId` = x.`worldMapAreaId` AND dm.`floor` <> x.`floor` AND dm.`worldMapAreaId` > 0
            WHERE
                x.`mapId` = ?d AND IF(?d, x.`areaId` = ?d, x.`areaId` <> 0){ AND x.`floor` = ?d - IF(x.`defaultDungeonMapId` < 0, 1, 0)}
            GROUP BY
                x.`id`, x.`areaId`
            HAVING
                (`posX` BETWEEN 0.1 AND 99.9 AND `posY` BETWEEN 0.1 AND 99.9)
            ORDER BY
                `multifloor` DESC, `dist` ASC';

        // dist BETWEEN 0 (center) AND 70.7 (corner)
        $points = DB::Aowow()->select($query, $posY, $posX, $posY, $posX, $mapId, $areaId, $areaId, $floor < 0 ? DBSIMPLE_SKIP : $floor);
        if (!$points)                                       // retry: pre-instance subareas belong to the instance-maps but are displayed on the outside. There also cases where the zone reaches outside it's own map.
            $points = DB::Aowow()->select($query, $posY, $posX, $posY, $posX, $mapId, 0, 0, DBSIMPLE_SKIP);
        if (!is_array($points))
        {
            trigger_error('Game::worldPosToZonePos - dbc query failed', E_USER_ERROR);
            return [];
        }

        return $points;
    }

    public static function getQuotesForCreature(int $creatureId, bool $asHTML = false, string $talkSource = '') : array
    {
        $nQuotes  = 0;
        $quotes   = [];
        $soundIds = [];

        $quoteSrc = DB::World()->select('
            SELECT
                ct.GroupID AS ARRAY_KEY, ct.ID as ARRAY_KEY2,
                ct.`Type` AS `talkType`,
                ct.TextRange AS `range`,
                IFNULL(bct.`LanguageID`, ct.`Language`) AS lang,
                IFNULL(NULLIF(bct.MaleText, ""), IFNULL(NULLIF(bct.FemaleText, ""), IFNULL(ct.`Text`, ""))) AS text_loc0,
               {IFNULL(NULLIF(bctl.MaleText, ""), IFNULL(NULLIF(bctl.FemaleText, ""), IFNULL(ctl.Text, ""))) AS text_loc?d,}
                IF(bct.SoundEntriesID > 0, bct.SoundEntriesID, ct.Sound) AS soundId
            FROM
                creature_text ct
           {LEFT JOIN
                creature_text_locale ctl ON ct.CreatureID = ctl.CreatureID AND ct.GroupID = ctl.GroupID AND ct.ID = ctl.ID AND ctl.Locale = ?}
            LEFT JOIN
                broadcast_text bct ON ct.BroadcastTextId = bct.ID
           {LEFT JOIN
                broadcast_text_locale bctl ON ct.BroadcastTextId = bctl.ID AND bctl.locale = ?}
            WHERE
                ct.CreatureID = ?d',
            Lang::getLocale()->value ?: DBSIMPLE_SKIP,
            Lang::getLocale()->value ? Lang::getLocale()->json() : DBSIMPLE_SKIP,
            Lang::getLocale()->value ? Lang::getLocale()->json() : DBSIMPLE_SKIP,
            $creatureId
        );

        foreach ($quoteSrc as $grp => $text)
        {
            $group = [];
            foreach ($text as $t)
            {
                if ($t['soundId'])
                    $soundIds[] = $t['soundId'];

                $msg = Util::localizedString($t, 'text');
                if (!$msg)
                    continue;

                // fixup .. either set %s for emotes or dont >.<
                if (in_array($t['talkType'], [2, 16]) && strpos($msg, '%s') === false)
                    $msg = '%s '.$msg;

                // fixup: bad case-insensitivity
                $msg = Util::parseHtmlText(str_replace('%S', '%s', htmlentities($msg)), !$asHTML);

                if ($talkSource)
                    $msg = sprintf($msg, $talkSource);

                // make type css compatible
                switch ($t['talkType'])
                {
                    case  1:                                // yell:
                    case 14: $t['talkType'] = 1; break;     // - dark red
                    case  2:                                // emote:
                    case 16:                                // "
                    case  3:                                // boss emote:
                    case 41: $t['talkType'] = 4; break;     // - orange
                    case  4:                                // whisper:
                    case 15:                                // "
                    case  5:                                // boss whisper:
                    case 42: $t['talkType'] = 3; break;     // - pink-ish
                    default: $t['talkType'] = 2;            // [type: 0, 12] say: yellow-ish

                }

                // prefix
                $pre = '';
                if ($t['talkType'] != 4)
                    $pre = ($talkSource ?: '%s').' '.Lang::npc('textTypes', $t['talkType']).Lang::main('colon').($t['lang'] ? '['.Lang::game('languages', $t['lang']).'] ' : null);

                if ($asHTML)
                    $msg = '<div><span class="s'.$t['talkType'].'">%s'.($t['range'] ? sprintf(Util::$dfnString, Lang::npc('textRanges', $t['range']), $msg) : $msg).'</span></div>';
                else
                    $msg = '[div][span class=s'.$t['talkType'].']%s'.html_entity_decode($msg).'[/span][/div]';

                $line = array(
                    'range'  => $t['range'],
                    'text'   => $msg,
                    'prefix' => $pre
                );


                $nQuotes++;
                $group[] = $line;
            }

            if ($group)
                $quotes[$grp] = $group;
        }

        return [$quotes, $nQuotes, $soundIds];
    }

    public static function getBreakpointsForSkill(int $skillId, int $reqLevel) : array
    {
        if ($skillId == SKILL_FISHING)
            return array(
                round(sqrt(.25) * $reqLevel),               //  25% valid catches
                round(sqrt(.50) * $reqLevel),               //  50% valid catches
                round(sqrt(.75) * $reqLevel),               //  75% valid catches
                $reqLevel                                   // 100% valid catches
            );

        switch ($skillId)
        {
            case SKILL_SKINNING:
                $reqLevel /= 5;                             // we pass creature level * 5 (so, skill value), but formula depends on actual creature level
                if ($reqLevel < 10)
                    $reqLevel = 0;
                else if ($reqLevel < 20)
                    $reqLevel = ($reqLevel - 10) * 10;
                else
                    $reqLevel *= 5;
            case SKILL_HERBALISM:
            case SKILL_LOCKPICKING:
            case SKILL_JEWELCRAFTING:
            case SKILL_INSCRIPTION:
            case SKILL_MINING:
            case SKILL_ENGINEERING:
                $points = [$reqLevel];                      // red/orange

                if ($reqLevel + 25 <= MAX_SKILL)            // orange/yellow
                    $points[] = $reqLevel + 25;

                if ($reqLevel + 50 <= MAX_SKILL)            // yellow/green
                    $points[] = $reqLevel + 50;

                if ($reqLevel + 100 <= MAX_SKILL)           // green/grey
                    $points[] = $reqLevel + 100;

                return $points;
            default:
                return [$reqLevel];
        }
    }
}
