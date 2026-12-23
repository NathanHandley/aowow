<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

require_once 'includes/components/COH/CohArchetypes.class.php';
require_once 'includes/components/COH/CohBadges.class.php';


// COHWOW - one City of Heroes archetype: ?coh-archetype=<CohArchetypes::IDS>
// menuId 107: City of Heroes Archetypes  g_initPath() (static/js/coh-menus.js)
//  tabId   0: Database                   g_initHeader()
class CoharchetypePage extends GenericPage
{
    protected $tpl           = 'list-page-generic';
    protected $path          = [0, 107];
    protected $tabId         = 0;
    protected $mode          = CACHE_TYPE_NONE;
    protected $lvTabs        = [];
    protected $extraHTML     = null;

    private   $archetypeId   = 0;
    private   $archetype     = null;

    // category => [tab id, tab name]
    private const TABS = array(
        'Primary'   => ['primary',   'Primary powers'],
        'Secondary' => ['secondary', 'Secondary powers'],
        'Pool'      => ['pools',     'Power pools'],
        'Epic'      => ['epic',      'Epic and patron powers'],
        'Inherent'  => ['inherent',  'Inherent powers']
    );

    public function __construct($pageCall, $id)
    {
        parent::__construct($pageCall, $id);

        $this->archetypeId = is_numeric($id) ? intVal($id) : 0;
        $this->archetype   = CohArchetypes::all()[$this->archetypeId] ?? null;
        if (!$this->archetype)
            $this->notFound('City of Heroes Archetype', 'This archetype doesn\'t exist.');

        $this->name = $this->archetype['name'];
    }

    protected function generatePath()
    {
        $this->path[] = $this->archetypeId;
    }

    protected function generateTitle()
    {
        array_unshift($this->title, $this->name, 'City of Heroes Archetype');
    }

    // one row per power, from its spell
    private function powerTab(string $category, array $powers) : array
    {
        $bySpell = [];
        $noSpell = [];
        foreach ($powers as $p)
        {
            if ($p['spell'])
                $bySpell[$p['spell']] = $p;
            else
                $noSpell[] = $p['name'].' ('.CohArchetypes::setName($p['set']).')';
        }
        if (!$bySpell)
            return [];

        $spells = new SpellList(array(['s.id', array_keys($bySpell)], Cfg::get('SQL_LIMIT_NONE')));
        if ($spells->error)
            return [];

        $this->extendGlobalData($spells->getJSGlobals(GLOBALINFO_SELF | GLOBALINFO_RELATED));
        $rows = $spells->getListviewData();
        $data = [];
        foreach ($bySpell as $spellId => $p)
        {
            if (!isset($rows[$spellId]))
                continue;

            $data[] = array(
                'cohset'   => CohArchetypes::setName($p['set']).($p['patron'] ? ' (patron)' : ''),
                'cohlevel' => $p['level'] ?: '',
                'cohslots' => $p['slots'] ?: '',
                'cohneeds' => $p['level'] && !$p['free'] ? $p['needs'] : ($p['needs'] ? 'Comes with '.$p['needs'] : 'Comes by itself'),
                'cohorder' => count($data)
            ) + $rows[$spellId];
        }
        if (!$data)
            return [];

        $tab = array(
            'data'       => $data,
            'id'         => self::TABS[$category][0],
            'name'       => self::TABS[$category][1],
            'extraCols'  => array(
                "\$Listview.funcBox.createSimpleCol('cohset', 'Power set', '18%', 'cohset')",
                "\$Listview.funcBox.createSimpleCol('cohlevel', 'From level', '9%', 'cohlevel')",
                "\$Listview.funcBox.createSimpleCol('cohslots', 'Enhancement slots', '10%', 'cohslots')",
                "\$Listview.funcBox.createSimpleCol('cohneeds', 'Needs', '26%', 'cohneeds')"
            ),
            'hiddenCols' => ['level', 'reagents', 'skill', 'classes', 'school', 'schools'],
            'sort'       => ['cohorder']
        );

        $notes  = [];
        $sets   = array_values(array_unique(array_column($powers, 'set')));
        $closed = $category == 'Pool' ? CohArchetypes::closedSets($sets, 'BuyRequires') : CohArchetypes::closedSets($sets, 'SpecializeRequires');
        if (count($closed) > 1)
            $notes[] = 'Only one of these sets: '.implode(', ', $closed).'.';
        if ($noSpell)
            $notes[] = 'Without a spell here: '.implode(', ', array_unique($noSpell)).'.';
        if ($notes)
            $tab['note'] = implode(' ', $notes);

        return [SpellList::$brickFile, $tab];
    }

    protected function generateContent()
    {
        $a = $this->archetype;
        [, $side, $unlock] = CohArchetypes::SIDES[$a['side']];

        $byCategory = [];
        foreach (CohArchetypes::powers($this->archetypeId) as $p)
            $byCategory[$p['cat']][] = $p;

        $setNames = fn($cat) => implode(', ', array_unique(array_map(fn($p) => CohArchetypes::setName($p['set']), $byCategory[$cat] ?? [])));

        $rows = [['Side', $side], ['Origins', str_replace(',', ', ', $a['origins'])]];
        if ($a['health'])
            $rows[] = ['Health', round($a['health'][1]).' at level 1, '.number_format(round($a['health'][50])).' at level 50'];
        $rows[] = ['Primary sets', $setNames('Primary')];
        $rows[] = ['Secondary sets', $setNames('Secondary')];
        if ($unlock)
            $rows[] = ['Unlocked by', 'a '.$unlock.' of level '.CohArchetypes::EPIC_UNLOCK_LEVEL.' on the same account'];

        if (array_filter($byCategory['Epic'] ?? [], fn($p) => $p['patron']))
            if ($badges = array_keys(array_filter(CohBadges::all(), fn($b) => in_array($b['key'], CohArchetypes::PATRON_BADGES))))
                $rows[] = ['Patron sets', 'open with one of the badges '.implode(', ', array_map(fn($id) => CohBadges::link($id), $badges))];

        $h = '<div class="pad"></div><table class="infobox" style="float: none; width: 100%; box-sizing: border-box"><tbody>';
        foreach ($rows as [$k, $v])
            $h .= '<tr><th style="text-align: left; padding-right: 1em; white-space: nowrap; vertical-align: top">'.$k.'</th><td style="white-space: normal">'.$v.'</td></tr>';
        $this->extraHTML = $h.'</tbody></table><div class="pad"></div>';

        foreach (self::TABS as $category => $_)
            if (!empty($byCategory[$category]) && ($tab = $this->powerTab($category, $byCategory[$category])))
                $this->lvTabs[] = $tab;
    }
}

?>
