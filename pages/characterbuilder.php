<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');


// MergedWorlds - tool: the character builder for every game, kept in the URL hash
// tabId 1: Tools g_initHeader()
class CharacterbuilderPage extends GenericPage
{
    protected $tpl           = 'characterbuilder';
    protected $tabId         = 1;
    protected $path          = [1, 14];
    protected $mode          = CACHE_TYPE_NONE;
    protected $gDataKey      = true;
    protected $scripts       = array(
    );

    public function __construct($pageCall, $__)
    {
        parent::__construct($pageCall, $__);

        $this->name = Lang::builder('title');
    }

    protected function generateContent()
    {
    }

    protected function generateTitle()
    {
        array_unshift($this->title, $this->name);
    }

    protected function generatePath()
    {
    }
}

?>
