<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');


// MergedWorlds - one EverQuest class: ?everquest-class=<EQ class id 1-15> - the alignments and roles it is open to (mw_class), its spells by
// school (?_everquest_spell_learn), its alternate abilities (EQAltAbilities) and the items it may use (?_everquest_item.eqClassMask, as the
// item filter's "Usable by" EverQuest rows)
// menuId 105: EverQuest Classes  g_initPath()
//  tabId   0: Database           g_initHeader()
class EverquestclassPage extends GenericPage
{
    protected $tpl           = 'list-page-generic';
    protected $path          = [0, 105];
    protected $tabId         = 0;
    protected $mode          = CACHE_TYPE_NONE;
    protected $lvTabs        = [];
    protected $extraHTML     = null;

    private   $classId       = 0;

    private const SCHOOL_MIN = 810;                         // the skill lines of EverQuest's schools and instruments
    private const SCHOOL_MAX = 820;

    public function __construct($pageCall, $id)
    {
        parent::__construct($pageCall, $id);

        $this->classId = is_numeric($id) ? intVal($id) : 0;
        if ($this->classId < 1 || $this->classId > 15 || !Lang::game('eqcl', $this->classId))
            $this->notFound(Lang::eqclass('class'), Lang::eqclass('notFound'));

        $this->name = Lang::game('eqcl', $this->classId);
    }

    public static function classLink(int $eqClass) : string
    {
        return '<a href="?everquest-class='.$eqClass.'">'.Util::htmlEscape(Lang::game('eqcl', $eqClass)).'</a>';
    }

    // [label, names] of the alignments and of the roles the class is open to (mw_class); empty without the table
    public static function openTo(int $eqClass) : array
    {
        if (!($c = CharacterBuilder::getClass(CharacterBuilder::WORLD_EQ, $eqClass)))
            return [];

        $out = [];
        foreach (['alignment' => 'alignments', 'role' => 'roles'] as $one => $many)
        {
            $names = CharacterBuilder::maskNames((int)$c[$one.'_mask'], $many);
            $out[] = [Lang::eqclass(count($names) == 1 ? $one : $many), $names];
        }

        return $out;
    }

    protected function generatePath()
    {
        $this->path[] = $this->classId;
    }

    protected function generateTitle()
    {
        array_unshift($this->title, $this->name, Lang::eqclass('class'));
    }

    protected function generateContent()
    {
        $id = $this->classId;

        /* whom the class is open to */
        $h = '<div class="pad"></div>';
        foreach (self::openTo($id) as [$label, $names])
            $h .= '<div style="line-height: 1.6">'.$label.': <b class="q1">'.Util::htmlEscape(implode(', ', $names)).'</b></div>';
        $this->extraHTML = $h.'<div class="pad"></div>';

        $this->addSpellTabs($id);

        /* alternate abilities */
        if ($aas = EQAltAbilities::listviewData($id))
        {
            $this->addScript(
                [SC_JS_STRING, 'var g_eqclass = '.Util::toJSON(array_filter(Lang::eqclass(), fn($k) => substr($k, 0, 2) == 'lv', ARRAY_FILTER_USE_KEY)).';'],
                [SC_JS_FILE,   'js/eqclass.js']
            );
            $this->lvTabs[] = ['eqaa', array(
                'data' => $aas,
                'name' => Lang::eqclass('aas'),
                'sort' => ['tree', 'tier', 'name'],
                'note' => sprintf(Lang::eqclass('aaNote'), EQAltAbilities::trees()[$id][1]['tierPoints'])
            )];
        }

        /* usable items (as the item filter's "Usable by" EverQuest row) */
        $itemIds = DB::Aowow()->selectCol('SELECT `id` FROM ?_everquest_item WHERE `eqClassMask` & ?d', 1 << ($id - 1));
        if ($itemIds)
        {
            $conditions = [['i.id', $itemIds], Cfg::get('SQL_LIMIT_DEFAULT')];
            if (!User::isInGroup(U_GROUP_EMPLOYEE))
                $conditions[] = [['cuFlags', CUSTOM_EXCLUDE_FOR_LISTVIEW, '&'], 0];

            $items = new ItemList($conditions, ['calcTotal' => true]);
            if (!$items->error)
            {
                $this->extendGlobalData($items->getJSGlobals());
                $tab = array(
                    'data' => array_values($items->getListviewData()),
                    'id'   => 'items',
                    'name' => Lang::eqclass('items')
                );
                if ($items->getMatches() > Cfg::get('SQL_LIMIT_DEFAULT'))
                {
                    $tab['note']       = sprintf(Util::$filterResultString, '?items&filter=ubr=1.0.'.$id);
                    $tab['_truncated'] = 1;
                }
                $this->lvTabs[] = [ItemList::$brickFile, $tab];
            }
        }
    }

    // one tab per EverQuest school (the skill line each spell is learned under, 810 - 820), in alphabetical order, the few without one last;
    // level is the class' learn level (from spell scrolls), as ?spells=-15.<id> shows them
    private function addSpellTabs(int $id) : void
    {
        $eqLearn = DB::Aowow()->selectCol('SELECT `spellId` AS ARRAY_KEY, `learnLevel` FROM ?_everquest_spell_learn WHERE `eqClass` = ?d', $id);
        if (!$eqLearn)
            return;

        $spells = new SpellList(array(['s.id', array_keys($eqLearn)], Cfg::get('SQL_LIMIT_NONE')));
        if ($spells->error)
            return;

        $this->extendGlobalData($spells->getJSGlobals(GLOBALINFO_SELF | GLOBALINFO_RELATED));
        $schools  = DB::Aowow()->selectCol('SELECT `id` AS ARRAY_KEY, `name_loc0` FROM ?_skillline WHERE `id` BETWEEN ?d AND ?d ORDER BY `name_loc0`', self::SCHOOL_MIN, self::SCHOOL_MAX);
        $bySchool = array_fill_keys(array_keys($schools), []) + [0 => []];
        $lines    = DB::Aowow()->selectCol('SELECT `id` AS ARRAY_KEY, `skillLine1` FROM ?_spell WHERE `id` IN (?a)', array_keys($eqLearn));

        foreach ($spells->getListviewData() as $spellId => $row)
        {
            $row['level'] = $eqLearn[$spellId] ?? $row['level'] ?? 0;
            $bySchool[isset($schools[$lines[$spellId] ?? 0]) ? $lines[$spellId] : 0][] = $row;
        }

        foreach ($bySchool as $school => $rows)
            if ($rows)
                $this->lvTabs[] = [SpellList::$brickFile, array(
                    'data'        => $rows,
                    'id'          => 'spells-'.($school ? strtolower($schools[$school]) : 'other'),
                    'name'        => $school ? $schools[$school] : Lang::eqclass('otherSpells'),
                    'sort'        => ['level', 'name'],
                    'visibleCols' => ['level', 'schools'],
                    'hiddenCols'  => ['skill']
                )];
    }
}

?>
