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
        [SC_JS_FILE,  '?data=builder'],
        [SC_JS_FILE,  '?data=ro-builder'],
        [SC_JS_FILE,  '?data=glyphs'],
        [SC_JS_FILE,  'js/builder/core.js'],
        [SC_JS_FILE,  'js/builder/meta.js'],
        [SC_JS_FILE,  'js/builder/abilities.js'],
        [SC_JS_FILE,  'js/builder/stats.js'],
        [SC_JS_FILE,  'js/RoBuilder.js'],
        [SC_CSS_FILE, 'css/robuilder.css'],
        [SC_CSS_FILE, 'css/builder.css']
    );

    public function __construct($pageCall, $__)
    {
        parent::__construct($pageCall, $__);

        $this->name = Lang::builder('title');
    }

    protected function generateContent()
    {
        $this->addScript([SC_JS_STRING, 'var g_builder = '.Util::toJSON(Lang::builder()).';']);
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
