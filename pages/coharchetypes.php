<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

require_once 'includes/components/COH/CohArchetypes.class.php';


// COHWOW - City of Heroes archetypes: ?coh-archetypes
// menuId 107: City of Heroes Archetypes  g_initPath() (static/js/coh-menus.js)
//  tabId   0: Database                   g_initHeader()
class CoharchetypesPage extends GenericPage
{
    protected $tpl           = 'list-page-generic';
    protected $path          = [0, 107];
    protected $tabId         = 0;
    protected $mode          = CACHE_TYPE_NONE;
    protected $lvTabs        = [];
    protected $extraHTML     = null;

    public function __construct($pageCall, $pageParam)
    {
        parent::__construct($pageCall, $pageParam);

        $this->name = 'City of Heroes Archetypes';
    }

    protected function generateContent()
    {
        $all = CohArchetypes::all();
        if (!$all)
        {
            $this->extraHTML = '<div class="pad"></div><p>No City of Heroes data.</p>';
            return;
        }

        $sets = [];
        foreach (DB::World()->select('SELECT DISTINCT `ClassName` AS `c`, `Category` AS `k`, `PowerSet` AS `s` FROM mod_cityofheroes_archetype_power WHERE `Category` IN ("Primary", "Secondary") ORDER BY `PowerSet`') as $r)
            $sets[$r['c']][$r['k']][] = CohArchetypes::setName($r['s']);

        $h = '<div class="pad"></div><p>The archetypes are the classes of City of Heroes. A character picks one primary and one secondary power set, adds power pools from level 4 and an epic or patron set from level 35.</p>';

        foreach (array_unique(array_column(CohArchetypes::SIDES, 0)) as $group)
        {
            $h .= '<h2 class="clear">'.$group.'</h2><table class="listview-mode-default" style="width: 100%"><thead><tr>'.
                  '<th style="text-align: left">Archetype</th><th>Health at level 1</th><th>Health at level 50</th><th style="text-align: left">Primary sets</th><th style="text-align: left">Secondary sets</th></tr></thead><tbody>';

            foreach ($all as $id => $a)
                if (CohArchetypes::SIDES[$a['side']][0] == $group)
                    $h .= '<tr><td style="text-align: left"><b>'.CohArchetypes::link($id).'</b></td><td>'.round($a['health'][1] ?? 0).'</td><td>'.round($a['health'][50] ?? 0).'</td>'.
                          '<td style="text-align: left">'.implode(', ', $sets[$a['class']]['Primary'] ?? []).'</td><td style="text-align: left">'.implode(', ', $sets[$a['class']]['Secondary'] ?? []).'</td></tr>';

            $h .= '</tbody></table>';
        }

        $this->extraHTML = $h;
    }

    protected function generateTitle()
    {
        array_unshift($this->title, $this->name);
    }

    protected function generatePath() {}
}

?>
