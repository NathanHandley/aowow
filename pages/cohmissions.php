<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

require_once 'includes/components/COH/CohMissions.class.php';


// COHWOW - the story arcs and tasks of City of Heroes: ?coh-missions
// menuId 109: City of Heroes Missions  g_initPath() (static/js/coh-menus.js)
//  tabId   0: Database                 g_initHeader()
class CohmissionsPage extends GenericPage
{
    protected $tpl           = 'list-page-generic';
    protected $path          = [0, 109];
    protected $tabId         = 0;
    protected $mode          = CACHE_TYPE_NONE;
    protected $lvTabs        = [];
    protected $extraHTML     = null;

    public function __construct($pageCall, $pageParam)
    {
        parent::__construct($pageCall, $pageParam);

        $this->name = 'City of Heroes Missions';
    }

    protected function generateContent()
    {
        if (!CohMissions::all())
        {
            $this->extraHTML = '<div class="pad"></div><p>No City of Heroes data.</p>';
            return;
        }

        $this->extraHTML = '<div class="pad"></div><p>The story arcs, missions and errands the contacts of City of Heroes give. Dots stand for a name that is picked when the task is given.</p>';
        $this->lvTabs[]  = CohMissions::listTab('missions', 'Missions');
    }

    protected function generateTitle()
    {
        array_unshift($this->title, $this->name);
    }

    protected function generatePath() {}
}

?>
