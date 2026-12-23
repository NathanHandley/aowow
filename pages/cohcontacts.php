<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

require_once 'includes/components/COH/CohContacts.class.php';


// COHWOW - the contacts of City of Heroes: ?coh-contacts
// menuId 108: City of Heroes Contacts  g_initPath() (static/js/coh-menus.js)
//  tabId   0: Database                 g_initHeader()
class CohcontactsPage extends GenericPage
{
    protected $tpl           = 'list-page-generic';
    protected $path          = [0, 108];
    protected $tabId         = 0;
    protected $mode          = CACHE_TYPE_NONE;
    protected $lvTabs        = [];
    protected $extraHTML     = null;

    public function __construct($pageCall, $pageParam)
    {
        parent::__construct($pageCall, $pageParam);

        $this->name = 'City of Heroes Contacts';
    }

    protected function generateContent()
    {
        if (!CohContacts::all())
        {
            $this->extraHTML = '<div class="pad"></div><p>No City of Heroes data.</p>';
            return;
        }

        $this->extraHTML = '<div class="pad"></div><p>Contacts give the tasks and story arcs of City of Heroes. Listed here are the ones that stand somewhere in the world; tips, the police radio and letters have no place.</p>';
        $this->lvTabs[]  = CohContacts::listTab('contacts', 'Contacts');
    }

    protected function generateTitle()
    {
        array_unshift($this->title, $this->name);
    }

    protected function generatePath() {}
}

?>
