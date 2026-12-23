<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');


/*  COHWOW - the contacts of City of Heroes: the persons who give tasks, sell and train

    read at page time from the world's tables: mod_cityofheroes_contact, _contact_string, _contact_task, _task, _story_npc; the place from ?_spawns.
    a contact is shown by its creature, so its id is the creature's. contacts without a person in the world (tips, the police radio, events' letters) have no page
*/
class CohContacts
{
    // contact.Alliance => who it talks to. the server refuses only the opposite side
    private const SIDES     = ['hero' => 'Heroes', 'villain' => 'Villains'];
    public  const EVERYBODY = 'Heroes and villains';

    // task.Type => [one, several]; the others are steps, and ContactIntroduction only sends on to another contact
    public const KINDS = array(
        'StoryArc'      => ['story arc', 'story arcs'],
        'Mission'       => ['mission',   'missions'],
        'Compound'      => ['task in several steps', 'tasks in several steps'],
        'KillX'         => ['task on the streets',   'tasks on the streets'],
        'VisitLocation' => ['patrol',    'patrols'],
        'DeliverItem'   => ['errand',    'errands']
    );

    // texts the game's data never filled in
    private const NO_TEXT = '/^(string|profession|this is the description of .*|fill in .*)$/i';

    private const LEVEL_MAX = 50;

    private static $list = null;

    // [creature id => [key, name, side, minLevel, maxLevel, profession, tasks, zones]]
    public static function all() : array
    {
        if (self::$list !== null)
            return self::$list;

        self::$list = [];
        if (!DB::World()->selectCell('SHOW TABLES LIKE "mod_cityofheroes_story_npc"'))
            return self::$list;

        $rows = DB::World()->select(
           'SELECT   n.`CreatureTemplateID` AS ARRAY_KEY, c.`ContactKey` AS `key`, c.`Name` AS `name`, c.`Alliance` AS `alliance`, c.`Universe` AS `universe`, c.`MinPlayerLevel` AS `minLevel`, c.`MaxPlayerLevel` AS `maxLevel`, c.`Flags` AS `flags`,
                     IFNULL(s.`Text`, "") AS `profession`
            FROM     mod_cityofheroes_story_npc n
            JOIN     mod_cityofheroes_contact c ON c.`ContactKey` = n.`ContactKey`
            LEFT JOIN mod_cityofheroes_contact_string s ON s.`ContactKey` = c.`ContactKey` AND s.`StringKey` = "ProfessionString"
            GROUP BY n.`CreatureTemplateID`
            ORDER BY c.`Name`, n.`CreatureTemplateID`'
        );
        if (!$rows)
            return self::$list;

        $tasks = DB::World()->selectCol(
           'SELECT   ct.`ContactKey` AS ARRAY_KEY, t.`Type` AS ARRAY_KEY2, COUNT(DISTINCT t.`TaskKey`)
            FROM     mod_cityofheroes_contact_task ct
            JOIN     mod_cityofheroes_task t ON t.`FileKey` = ct.`FileKey` AND t.`ParentKey` = ""
            WHERE    t.`Type` IN (?a) AND CONCAT(" ", t.`Flags`, " ") NOT LIKE "% taskflashbackonly %"
            GROUP BY ct.`ContactKey`, t.`Type`', array_keys(self::KINDS)
        );
        // the ones a contact speaks for ("SubContact0", ...) stand nowhere themselves: their tasks are its own (Positron's two task forces)
        $subs = DB::World()->select(
           'SELECT   s.`ContactKey` AS ARRAY_KEY, c.`ContactKey` AS ARRAY_KEY2, c.`Flags` AS `flags`
            FROM     mod_cityofheroes_contact_string s
            JOIN     mod_cityofheroes_contact c ON c.`ContactKey` = s.`Text`
            WHERE    s.`StringKey` REGEXP "^SubContact[0-9]$" AND c.`ContactKey` IN (?a)', array_keys($tasks)
        );
        $zones = DB::Aowow()->select(
           'SELECT DISTINCT s.`typeId`, z.`id`, z.`name_loc0` AS `name` FROM ?_spawns s JOIN ?_zones z ON z.`id` = s.`areaId` WHERE s.`type` = ?d AND s.`typeId` IN (?a) ORDER BY z.`name_loc0`', Type::NPC, array_keys($rows)
        );
        foreach ($rows as $id => $r)
        {
            $praetorian = $r['universe'] == 'Praetorian';
            $r['side']  = $praetorian ? 'Praetorians' : self::side($r['alliance']);

            [$r['minLevel'], $r['maxLevel']] = self::levels((int)$r['minLevel'], (int)$r['maxLevel']);
            $r['profession'] = self::plain($r['profession']);
            $r['taskKeys']   = [$r['key']];                 // itself, and the ones it speaks for
            $r['kinds']      = $tasks[$r['key']] ?? [];
            foreach ($subs[$r['key']] ?? [] as $subKey => $sub)
            {
                $r['taskKeys'][] = $subKey;
                $r['flags']     .= ' '.$sub['flags'];
                foreach ($tasks[$subKey] as $kind => $n)
                    $r['kinds'][$kind] = ($r['kinds'][$kind] ?? 0) + $n;
            }
            $r['tasks']      = array_sum($r['kinds']);
            $r['zones']      = [];
            self::$list[$id] = $r;
        }
        foreach ($zones as $z)
            self::$list[$z['typeId']]['zones'][$z['id']] = $z['name'];

        self::$list = array_filter(self::$list, fn($c) => $c['zones']); // one is never put into the world (Father Time)

        return self::$list;
    }

    public static function side(string $alliance) : string
    {
        return self::SIDES[strtolower($alliance)] ?? self::EVERYBODY;
    }

    // the levels as a player has them, [0, 0] without a limit, or for a minimum no character reaches: that one offers itself to nobody
    public static function levels(int $min, int $max) : array
    {
        return $min > self::LEVEL_MAX || !$max ? [0, 0] : [max(1, $min), min(self::LEVEL_MAX, $max)];
    }

    public static function link(int $id) : string
    {
        return '<a href="?coh-contact='.$id.'">'.Util::htmlEscape(self::all()[$id]['name']).'</a>';
    }

    // the contact's own description, '' without one
    public static function description(int $id) : string
    {
        return self::plain(self::text($id, 'DescriptionString'));
    }

    public static function isTaskForce(int $id) : bool
    {
        return strpos(' '.self::all()[$id]['flags'].' ', ' taskforcecontact ') !== false;
    }

    // the team a task force takes, 0: this contact leads no task force
    public static function taskForceSize(int $id) : int
    {
        return self::isTaskForce($id) ? ((int)self::text($id, 'MinTaskForceSize') ?: 8) : 0; // BEGIN_TASKFORCE_SIZE of the server's module
    }

    // "2 story arcs, 5 missions"
    public static function taskWords(array $contact) : string
    {
        $words = [];
        foreach (self::KINDS as $kind => $names)
            if ($n = $contact['kinds'][$kind] ?? 0)
                $words[] = $n.' '.$names[$n > 1];

        return implode(', ', $words);
    }

    // where it stands: [zone id => [[x, y], ...]]
    public static function places(int $id) : array
    {
        $places = [];
        foreach (DB::Aowow()->select('SELECT `areaId`, `posX`, `posY` FROM ?_spawns WHERE `type` = ?d AND `typeId` = ?d AND `posX` > 0', Type::NPC, $id) as $s)
            $places[$s['areaId']][] = [(float)$s['posX'], (float)$s['posY']];

        return $places;
    }

    // a list tab, all contacts without ids
    public static function listTab(string $id, string $name, ?array $ids = null, array $hiddenCols = []) : array
    {
        $data = [];
        foreach (self::all() as $creatureId => $c)
            if ($ids === null || in_array($creatureId, $ids))
                $data[] = array(
                    'id'         => $creatureId,
                    'name'       => $c['name'],
                    'profession' => $c['profession'],
                    'side'       => $c['side'],
                    'minlevel'   => $c['minLevel'],
                    'maxlevel'   => $c['maxLevel'],
                    'tasks'      => $c['tasks'],
                    'zones'      => array_map(null, array_keys($c['zones']), array_values($c['zones']))
                );

        return ['areatrigger', ['data' => $data, 'template' => 'cohcontact', 'id' => $id, 'name' => $name, 'hiddenCols' => $hiddenCols], 'cohcontact'];
    }

    private static function text(int $id, string $stringKey) : string
    {
        return (string)DB::World()->selectCell('SELECT `Text` FROM mod_cityofheroes_contact_string WHERE `ContactKey` IN (?a) AND `StringKey` = ? ORDER BY `ContactKey` = ? DESC, `ContactKey` LIMIT 1', self::all()[$id]['taskKeys'], $stringKey, self::all()[$id]['key']);
    }

    // a text without markup; "" for one that was never written, or that needs a player to be read ("{HeroName}")
    private static function plain(string $text) : string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('/<br\s*\/?>/i', ' ', $text))));

        return preg_match(self::NO_TEXT, $text) || strpos($text, '{') !== false ? '' : $text;
    }
}

?>
