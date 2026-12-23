<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

require_once 'includes/components/COH/CohContacts.class.php';
require_once 'includes/components/COH/CohMissions.class.php';


// COHWOW - one contact of City of Heroes: ?coh-contact=<creature id>
// menuId 108: City of Heroes Contacts  g_initPath() (static/js/coh-menus.js)
//  tabId   0: Database                 g_initHeader()
class CohcontactPage extends GenericPage
{
    protected $tpl           = 'list-page-generic';
    protected $path          = [0, 108];
    protected $tabId         = 0;
    protected $mode          = CACHE_TYPE_NONE;
    protected $lvTabs        = [];
    protected $extraHTML     = null;

    private   $contactId     = 0;
    private   $contact       = null;

    public function __construct($pageCall, $id)
    {
        parent::__construct($pageCall, $id);

        $this->contactId = is_numeric($id) ? intVal($id) : 0;
        $this->contact   = CohContacts::all()[$this->contactId] ?? null;
        if (!$this->contact)
            $this->notFound('City of Heroes Contact', 'This contact doesn\'t exist.');

        $this->name = $this->contact['name'];
    }

    protected function generatePath() {}

    protected function generateTitle()
    {
        array_unshift($this->title, $this->name, 'City of Heroes Contact');
    }

    protected function generateContent()
    {
        $c    = $this->contact;
        $rows = [];
        if ($c['profession'])
            $rows[] = ['Profession', Util::htmlEscape($c['profession'])];
        $rows[] = ['Talks to', $c['side']];
        if ($c['maxLevel'])
            $rows[] = ['Levels', $c['minLevel'] == $c['maxLevel'] ? $c['minLevel'] : $c['minLevel'].' - '.$c['maxLevel']];
        if ($c['zones'])
            $rows[] = ['Location', implode(', ', array_map(fn($id, $name) => '<a href="?zone='.$id.'">'.Util::htmlEscape($name).'</a>', array_keys($c['zones']), $c['zones']))];
        $rows[] = ['Tasks', $c['tasks'] ? $c['tasks'].' ('.CohContacts::taskWords($c).')' : 'None'];
        if ($size = CohContacts::taskForceSize($this->contactId))
            $rows[] = ['Task force', $size > 1 ? 'for a team of at least '.$size : 'can be done alone'];
        $rows[] = ['In the world', '<a href="?npc='.$this->contactId.'">'.Util::htmlEscape($c['name']).'</a>'];

        $h = '<div class="pad"></div>';
        if ($text = CohContacts::description($this->contactId))
            $h .= '<p>'.Util::htmlEscape($text).'</p>';

        $h .= '<table class="infobox" style="float: none; width: 100%; box-sizing: border-box"><tbody>';
        foreach ($rows as [$k, $v])
            $h .= '<tr><th style="text-align: left; padding-right: 1em; white-space: nowrap; vertical-align: top">'.$k.'</th><td style="white-space: normal">'.$v.'</td></tr>';
        $h .= '</tbody></table><div class="pad"></div>';

        $places = CohContacts::places($this->contactId);
        foreach ($places as $zoneId => $points)
        {
            $coords = array_map(fn($xy) => [$xy[0], $xy[1], ['tooltip' => [$c['name'] => ['info' => ['Contact']]]]], $points);
            $h .= (count($places) > 1 ? '<h3>'.Util::htmlEscape($c['zones'][$zoneId] ?? '').'</h3>' : '').'<div id="mapper-contact-'.$zoneId.'"></div><div style="clear: left"></div>'.
                  '<script type="text/javascript">//<![CDATA['."\n".'new Mapper('.Util::toJSON(['parent' => 'mapper-contact-'.$zoneId, 'zone' => $zoneId, 'coords' => $coords]).');'."\n".'//]]></script><div class="pad"></div>';
        }

        $this->extraHTML = $h;

        if ($c['tasks'])
            $this->lvTabs[] = CohMissions::listTab('tasks', 'Tasks', $this->contactId);
    }
}

?>
