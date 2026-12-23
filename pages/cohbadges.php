<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

require_once 'includes/components/COH/CohBadges.class.php';


// COHWOW - City of Heroes badges: ?coh-badges, ?coh-badges=<CohBadges::CATEGORIES>
// menuId 106: City of Heroes Badges  g_initPath() (static/js/coh-menus.js)
//  tabId   0: Database               g_initHeader()
class CohbadgesPage extends GenericPage
{
    protected $tpl           = 'list-page-generic';
    protected $path          = [0, 106];
    protected $tabId         = 0;
    protected $mode          = CACHE_TYPE_NONE;
    protected $lvTabs        = [];
    protected $extraHTML     = null;

    private   $badgeCat      = 0;

    public function __construct($pageCall, $pageParam)
    {
        parent::__construct($pageCall, $pageParam);

        $this->name = 'City of Heroes Badges';
        if ($pageParam)
        {
            $this->badgeCat = is_numeric($pageParam) ? intVal($pageParam) : 0;
            if (!isset(CohBadges::CATEGORIES[$this->badgeCat]))
                $this->notFound('City of Heroes Badges', 'This kind of badge doesn\'t exist.');

            $this->name = CohBadges::CATEGORIES[$this->badgeCat][1].' Badges';
        }
    }

    protected function generateContent()
    {
        if (!CohBadges::all())
        {
            $this->extraHTML = '<div class="pad"></div><p>No City of Heroes data.</p>';
            return;
        }

        $this->extraHTML = '<div class="pad"></div><p>Badges are what City of Heroes has in place of achievements. A hero or villain earns them in the City of Heroes class, and some give a power, an item or experience.</p>';

        $ids = $this->badgeCat ? array_keys(array_filter(CohBadges::all(), fn($b) => $b['cat'] == $this->badgeCat)) : null;
        $this->lvTabs[] = CohBadges::listTab('badges', 'Badges', $ids, $this->badgeCat ? ['category'] : []);
    }

    protected function generateTitle()
    {
        array_unshift($this->title, $this->name);
    }

    protected function generatePath()
    {
        if ($this->badgeCat)
            $this->path[] = $this->badgeCat;
    }
}

?>
