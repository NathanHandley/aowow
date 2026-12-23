<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');

require_once 'includes/components/COH/CohContacts.class.php';


/*  COHWOW - the story arcs and tasks the contacts of City of Heroes give

    read at page time from the world's tables: mod_cityofheroes_contact_task, _task, _task_string, _story_merit.
    a task's own name is the game's internal one, so it goes by what a player reads: its title, or the line in the list of active tasks
*/
class CohMissions
{
    private static $list = null;

    // [[name, kind, minLevel, maxLevel, side, steps, merits, contacts], ...]; contacts are ids of CohContacts
    public static function all() : array
    {
        if (self::$list !== null)
            return self::$list;

        self::$list = [];
        $byKey = [];
        foreach (CohContacts::all() as $id => $c)
            foreach ($c['taskKeys'] as $key)
                $byKey[$key][] = $id;
        if (!$byKey)
            return self::$list;

        $files = [];
        foreach (DB::World()->select('SELECT `ContactKey` AS `c`, `FileKey` AS `f` FROM mod_cityofheroes_contact_task WHERE `ContactKey` IN (?a)', array_keys($byKey)) as $r)
            foreach ($byKey[$r['c']] as $id)
                $files[$r['f']][$id] = $id;

        $rows = DB::World()->select(
           'SELECT   `TaskKey` AS `key`, `ParentKey` AS `parent`, `FileKey` AS `file`, `Name` AS `name`, `Type` AS `type`, `Flags` AS `flags`, `MinLevel` AS `minLevel`, `MaxLevel` AS `maxLevel`, `Alliance` AS `alliance`
            FROM     mod_cityofheroes_task
            WHERE    `FileKey` IN (?a)
            ORDER BY `FileKey`, `SortOrder`', array_keys($files)
        );
        $texts = DB::World()->selectCol('SELECT `TaskKey` AS ARRAY_KEY, `StringKey` AS ARRAY_KEY2, `Text` FROM mod_cityofheroes_task_string WHERE `StringKey` IN ("TaskTitle", "ActiveTaskString")');
        $merits = array_change_key_case(DB::World()->selectCol('SELECT `ArcName` AS ARRAY_KEY, `Merits` FROM mod_cityofheroes_story_merit'));

        $children = [];
        foreach ($rows as $r)
            $children[$r['parent']][] = $r;

        foreach ($children[''] ?? [] as $r)
        {
            if (!isset(CohContacts::KINDS[$r['type']]) || strpos(' '.$r['flags'].' ', ' taskflashbackonly ') !== false)
                continue;

            $isArc = $r['type'] == 'StoryArc';
            $name  = $isArc ? self::plain($r['name']) : '';
            $name  = $name ?: self::firstText($r, 'TaskTitle', $children, $texts);
            if (!$name && ($name = self::firstText($r, 'ActiveTaskString', $children, $texts)) && $isArc)
                $name = 'Starts with: '.$name;              // the task forces have no title

            // GetArcLeafName of the server's module: the file's name without its folder and extension
            $leaf = strtolower(preg_replace('/^.*\/|\.[^.]*$/', '', $r['key']));

            // a task without a side of its own is for those its contacts talk to
            $side = CohContacts::side($r['alliance']);
            if ($side == CohContacts::EVERYBODY)
            {
                $sides = array_unique(array_map(fn($c) => CohContacts::all()[$c]['side'], $files[$r['file']]));
                if (count($sides) == 1)
                    $side = reset($sides);
            }
            $isTaskForce = $isArc && array_filter($files[$r['file']], fn($c) => CohContacts::isTaskForce($c));

            [$min, $max] = CohContacts::levels((int)$r['minLevel'], (int)$r['maxLevel']);
            self::$list[] = array(
                'name'     => $name ?: 'Without a name',
                'kind'     => $isTaskForce ? 'Task force' : ucfirst(CohContacts::KINDS[$r['type']][0]),
                'minLevel' => $min,
                'maxLevel' => $max,
                'side'     => $side,
                'steps'    => self::steps($r, $children),
                'merits'   => $isArc ? max(0, (int)($merits[$leaf] ?? 0)) : 0,
                'contacts' => array_values($files[$r['file']])
            );
        }

        return self::$list;
    }

    // a list tab: of one contact, or all
    public static function listTab(string $id, string $name, int $contactId = 0) : array
    {
        $data = [];
        foreach (self::all() as $i => $m)
            if (!$contactId || in_array($contactId, $m['contacts']))
                $data[] = array(
                    'id'       => $i + 1,
                    'name'     => $m['name'],
                    'kind'     => $m['kind'],
                    'minlevel' => $m['minLevel'],
                    'maxlevel' => $m['maxLevel'],
                    'side'     => $m['side'],
                    'steps'    => $m['steps'],
                    'merits'   => $m['merits'],
                    'contacts' => array_map(fn($c) => [$c, CohContacts::all()[$c]['name']], $m['contacts'])
                );

        return ['areatrigger', ['data' => $data, 'template' => 'cohmission', 'id' => $id, 'name' => $name, 'hiddenCols' => $contactId ? ['contacts'] : []], 'cohmission'];
    }

    // the missions and errands in it, one after the other
    private static function steps(array $task, array $children) : int
    {
        if (empty($children[$task['key']]))
            return 1;

        return array_sum(array_map(fn($c) => self::steps($c, $children), $children[$task['key']]));
    }

    // the text of the task, or of the first step that has one
    private static function firstText(array $task, string $stringKey, array $children, array $texts) : string
    {
        if ($text = self::plain($texts[$task['key']][$stringKey] ?? ''))
            return $text;

        foreach ($children[$task['key']] ?? [] as $c)
            if ($text = self::firstText($c, $stringKey, $children, $texts))
                return $text;

        return '';
    }

    // without markup; a name the game picks as it gives the task stands as dots
    private static function plain(string $text) : string
    {
        $text = preg_replace(['/\{HeroName\}/i', '/\{[^}]*\}(\s*\{[^}]*\})*/'], ['your character', '...'], $text);

        return trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('/<br\s*\/?>/i', ' ', $text))));
    }
}

?>
