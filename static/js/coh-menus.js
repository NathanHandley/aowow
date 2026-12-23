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
var mn_cohitems = [];
