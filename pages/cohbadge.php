<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

require_once 'includes/components/COH/CohBadges.class.php';


// COHWOW - one City of Heroes badge: ?coh-badge=<BadgeIndex>
// menuId 106: City of Heroes Badges  g_initPath() (static/js/coh-menus.js)
//  tabId   0: Database               g_initHeader()
class CohbadgePage extends GenericPage
{
    protected $tpl           = 'list-page-generic';
    protected $path          = [0, 106];
    protected $tabId         = 0;
    protected $mode          = CACHE_TYPE_NONE;
    protected $lvTabs        = [];
    protected $extraHTML     = null;

    private   $badge         = null;

    public function __construct($pageCall, $id)
    {
        parent::__construct($pageCall, $id);

        $this->badge = is_numeric($id) ? (CohBadges::all()[intVal($id)] ?? null) : null;
        if (!$this->badge)
            $this->notFound('City of Heroes Badge', 'This badge doesn\'t exist.');

        $this->name = Util::htmlEscape($this->badge['name']);
    }

    protected function generatePath()
    {
        $this->path[] = $this->badge['cat'];
    }

    protected function generateTitle()
    {
        array_unshift($this->title, $this->name, 'City of Heroes Badge');
    }

    // a hero's text and a villain's, once if they are the same
    private function sides(string $key) : string
    {
        $hero    = Util::htmlEscape($this->badge[$key.'H']);
        $villain = Util::htmlEscape($this->badge[$key.'V']);
        if ($hero === '' || $villain === '' || !strcasecmp($hero, $villain))
            return $hero ?: $villain;

        return '<b>Hero:</b> '.$hero.'<br><b>Villain:</b> '.$villain;
    }

    protected function generateContent()
    {
        $b      = $this->badge;
        $places = CohBadges::places($b);
        $needs  = CohBadges::needs($b);
        $rows   = [['Kind', '<a href="?coh-badges='.$b['cat'].'">'.CohBadges::CATEGORIES[$b['cat']][1].'</a>']];

        if ($_ = $this->sides('text'))
            $rows[] = ['Description', $_];
        if ($_ = $this->sides('hint'))
            $rows[] = ['Hint', $_];
        if ($places)
            $rows[] = [count($places) > 1 ? 'Zones' : 'Zone', implode(', ', array_map(fn($id, $p) => '<a href="?zone='.$id.'">'.Util::htmlEscape($p['name']).'</a>', array_keys($places), $places))];
        if ($needs)
            $rows[] = ['Counts', count($needs).' other badge'.(count($needs) > 1 ? 's' : '').', listed below'];
        if (trim($b['requires']) === '0')
            $rows[] = ['Earned from', 'A mission, an event or a similar deed. It isn\'t counted up.'];
        if ($_ = CohBadges::rewards($b))
            $rows[] = ['Reward', implode('<br>', $_)];

        $h = '<div class="pad"></div><table class="infobox" style="float: none; width: auto; max-width: 780px"><tbody>';
        foreach ($rows as [$k, $v])
            $h .= '<tr><th style="text-align: left; padding-right: 1em; white-space: nowrap; vertical-align: top">'.$k.'</th><td style="text-align: left">'.$v.'</td></tr>';
        $h .= '</tbody></table><div class="pad"></div>';

        // one map for each zone with its pins.  The mapper brick is for pages with a type
        foreach ($places as $zoneId => $p)
        {
            if (!$p['points'])
                continue;

            $coords = array_map(fn($xy) => [$xy[0], $xy[1], ['tooltip' => [$b['name'] => ['info' => ['Badge']]]]], $p['points']);
            $h .= (count($places) > 1 ? '<h3>'.Util::htmlEscape($p['name']).'</h3>' : '').'<div id="mapper-badge-'.$zoneId.'"></div><div style="clear: left"></div>'.
                  '<script type="text/javascript">//<![CDATA['."\n".'new Mapper('.Util::toJSON(['parent' => 'mapper-badge-'.$zoneId, 'zone' => $zoneId, 'coords' => $coords]).');'."\n".'//]]></script><div class="pad"></div>';
        }

        $this->extraHTML = $h;

        if ($needs)
            $this->lvTabs[] = CohBadges::listTab('needs', strpos($b['requires'], '||') === false ? 'Needs these badges' : 'Counts these badges', $needs);
        if ($_ = CohBadges::neededBy($b))
            $this->lvTabs[] = CohBadges::listTab('needed-by', 'Counts for', $_);
    }
}

?>
