// COHWOW: the City of Heroes menus.  Loaded on every page between locale_<xx>.js (whose mn_* arrays may be changed here) and global.js,
// which sets the missing URLs and sorts.  An empty list adds nothing.

// Database > Zones: the zone categories Game::COH_ZONE_CAT_*, before the "Continents" of Warcraft
var g_cohZoneCats = [[3901, 'Paragon City'], [3902, 'Rogue Isles'], [3903, 'Praetoria'], [3904, 'Shared Zones'], [3905, 'Event Maps']];

if (typeof mn_zones != 'undefined') {
    (function() {
        var at = mn_zones.length;
        for (var i = 0; i < mn_zones.length; ++i)
            if (mn_zones[i][0] === 0) {                     // Eastern Kingdoms, behind its heading
                at = i - 1;
                break;
            }
        mn_zones.splice.apply(mn_zones, [Math.max(at, 0), 0, [, 'City of Heroes']].concat(g_cohZoneCats));
    })();
}

if (typeof g_zone_categories != 'undefined') {
    for (var i = 0; i < g_cohZoneCats.length; ++i)
        g_zone_categories[g_cohZoneCats[i][0]] = g_cohZoneCats[i][1];
    g_zone_categories[3906] = 'Mission Maps';
}

// Database > Items > City of Heroes Items (g_mwBuildItemMenus in global.js; the item filter's game of origin eqi=5)
// The kinds are CityOfHeroes::CATEGORIES (?_coh_item.category), the item filter's criterion 326
var mn_cohitems = [];

(function() {
    var kinds = [
        [100, 'Enhancements', [[101, 'Training'], [102, 'Dual Origin'], [103, 'Single Origin'], [104, 'Invention'], [105, 'Invention Sets'], [106, 'Attuned Sets'], [107, 'Superior Sets'], [108, 'Special']]],
        [200, 'Recipes',      [[201, 'Common Inventions'], [202, 'Invention Sets']]],
        [300, 'Salvage',      [[301, 'Common'], [302, 'Uncommon'], [303, 'Rare'], [304, 'Very Rare']]],
        [400, 'Inspirations']
    ];
    var url  = function(id) { return '?items&filter=eqi=5;cr=326;crs=' + id + ';crv=0'; };
    var drop = [];                                          // the filter's dropdown

    for (var i = 0; i < kinds.length; ++i) {
        var k = kinds[i], item = [k[0], k[1], url(k[0])];
        drop.push([null, k[1]], [k[0], k[2] ? 'Any ' + k[1].toLowerCase() : k[1]]);
        if (k[2]) {
            item.push([]);
            for (var j = 0; j < k[2].length; ++j) {
                item[3].push([k[2][j][0], k[2][j][1], url(k[2][j][0])]);
                drop.push([k[2][j][0], k[1] + ': ' + k[2][j][1]]);
            }
        }
        mn_cohitems.push(item);
    }

    if (typeof LANG != 'undefined' && LANG.fidropdowns && LANG.fiitems) {
        LANG.fidropdowns.cohcategory = drop;
        LANG.fiitems.sepcityofheroes = 'City of Heroes';
        LANG.fiitems.cohcategory     = 'Kind of item';
    }
})();

// Database > City of Heroes Badges: CohBadges::CATEGORIES (includes/components/COH/CohBadges.class.php)
var mn_cohbadges = [];

(function() {
    var kinds = ['Exploration', 'History', 'Accomplishment', 'Achievement', 'Accolade', 'Gladiator', 'Veteran', 'PvP', 'Invention', 'Defeat', 'Event', 'Ouroboros', 'Consignment', 'Day Job', 'Architect'];
    for (var i = 0; i < kinds.length; ++i)
        mn_cohbadges.push([i + 1, kinds[i], '?coh-badges=' + (i + 1)]);

    if (typeof mn_database != 'undefined')
        for (var j = 0; j < mn_database.length; ++j)
            if (mn_database[j][0] === 9) {                  // behind Warcraft's achievements
                mn_database.splice(j + 1, 0, [106, 'City of Heroes Badges', '?coh-badges', mn_cohbadges]);
                break;
            }
})();

// Database > City of Heroes Archetypes: CohArchetypes::IDS (includes/components/COH/CohArchetypes.class.php)
var mn_coharchetypes = [];

(function() {
    var groups = [
        ['Heroes',          [[1, 'Blaster'], [3, 'Controller'], [5, 'Defender'], [8, 'Scrapper'], [11, 'Tanker']]],
        ['Villains',        [[2, 'Brute'], [4, 'Corruptor'], [6, 'Dominator'], [7, 'Mastermind'], [10, 'Stalker']]],
        ['Epic archetypes', [[14, 'Arachnos Soldier'], [15, 'Arachnos Widow'], [12, 'Peacebringer'], [13, 'Warshade']]]
    ];
    for (var i = 0; i < groups.length; ++i) {
        mn_coharchetypes.push([, groups[i][0]]);
        for (var j = 0; j < groups[i][1].length; ++j)
            mn_coharchetypes.push([groups[i][1][j][0], groups[i][1][j][1], '?coh-archetype=' + groups[i][1][j][0]]);
    }

    if (typeof mn_database != 'undefined')
        for (var k = 0; k < mn_database.length; ++k)
            if (mn_database[k][0] === 12) {                 // behind Warcraft's classes
                mn_database.splice(k + 1, 0, [107, 'City of Heroes Archetypes', '?coh-archetypes', mn_coharchetypes]);
                break;
            }
})();

// Database > City of Heroes Contacts, City of Heroes Missions
(function() {
    if (typeof mn_database != 'undefined')
        for (var i = 0; i < mn_database.length; ++i)
            if (mn_database[i][0] === 4) {                  // behind the NPCs
                mn_database.splice(i + 1, 0, [108, 'City of Heroes Contacts', '?coh-contacts'], [109, 'City of Heroes Missions', '?coh-missions']);
                break;
            }
})();
