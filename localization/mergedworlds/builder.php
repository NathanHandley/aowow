<?php

if (!defined('AOWOW_REVISION'))
    die('illegal access');


// MergedWorlds - the character builder (?character-builder): Lang::builder().  static/js/builder/ gets the whole block

return array(
    'title'           => "Character Builder",
    'intro'           => "Plan a character: choose two roles and an alignment, then a Primary and a Secondary class, and spend what they get. The address of this page always holds the whole build, so it can be shared as a link.",

    // who
    'stepWho'         => "1. Role and alignment",
    'primaryRole'     => "Primary role",
    'secondaryRole'   => "Secondary role",
    'alignment'       => "Alignment",
    'gender'          => "Gender",
    'race'            => "Race",
    'anyRace'         => "(any)",
    'roles'           => [1 => "Heavy", 2 => "Light", 3 => "Caster", 4 => "Support"],
    'alignments'      => [1 => "Good", 2 => "Neutral", 3 => "Evil"],
    'genders'         => [1 => "Male", 2 => "Female"],
    'sameRole'        => "The two roles must be different.",

    // classes
    'stepClasses'     => "2. Classes",
    'primary'         => "Primary",
    'secondary'       => "Secondary",
    'noSecondary'     => "No Secondary",
    'level'           => "Level",
    'showClasses'     => "Choose another",
    'hideClasses'     => "Hide the list",
    'worlds'          => [0 => "World of Warcraft", 1 => "Ragnarok Online", 2 => "City of Heroes", 5 => "EverQuest"],
    'decideFirst'     => "Choose two roles and an alignment first.",
    'primaryFirst'    => "Choose a Primary first.",
    'sameClass'       => "A class can't be both your Primary and your Secondary.",
    'closedGender'    => "Not open to this gender.",
    'closedAlignment' => "Not open to %s characters.",
    'closedRole'      => "Neither %s nor %s is a role of this class.",
    'closedWorld'     => "%s classes can't be together with %s classes.",
    'secondaryLeft'   => "%s can't be the Secondary of that Primary and was taken out.",
    'classLeft'       => "%s was taken out: %s",
    'bonus'           => "Bonus class:",
    'bonusWhy'        => "(a %s with an EverQuest Secondary has it too, at the Primary's level)",
    'epicNote'        => "Epic archetypes have to be unlocked on your account first.",

    // tabs and points
    'tabMeta'         => "Meta Progression",
    'tabAA'           => "%s AAs",
    'tabTalents'      => "%s talents",
    'reset'           => "Reset",
    'rank'            => "Rank %s of %s",
    'nextRank'        => "Next rank:",
    'loading'         => "Loading...",
    'needsPoints'     => "Needs %s points in the rows above.",
    'needsRanks'      => "Needs %s rank %s.",
    'treeHelp'        => "Click to add a rank, right-click to take one back. With Shift: as many as possible.",
    'metaKinds'       => ['start' => "Start", 'minor' => "Node", 'notable' => "Notable", 'keystone' => "Keystone"],
    'metaPoints'      => "%s of %s Meta Points spent",
    'metaPointsFrom'  => "(%s from the Primary's level, %s from achievements)",
    'metaSources'     => "Points from achievements",
    'metaSearch'      => "Search the grid",
    'metaFit'         => "Whole grid",
    'metaHelp'        => "The grid opens at the starts of your two roles. Click a node to take it with the shortest way to it, click it again to give it back. Drag to move, wheel to zoom.",
    'metaStart'       => "Where a role begins. It costs nothing; your two roles have theirs.",
    'metaNeeded'      => "Other nodes depend on that one.",
    'metaNoWay'       => "There is no way to that node.",
    'metaNoPoints'    => "That takes %s Meta Points, %s are left.",
    'metaNothing'     => "Does nothing for these classes",
    'metaTaken'       => "Taken. Click to give it back.",
    'metaTakeOne'     => "Click to take it (1 point).",
    'metaTake'        => "Click to take it with the way to it (%s points).",
    'metaLeft'        => "%s Meta nodes no longer hang together with the starts of your roles and were left out.",
    'aaPoints'        => "%s points spent",
    'aaLevels'        => "(%s come with the levels, any more from experience)",
    'aaMore'          => "(%s come with the levels, %s from experience)",
    'aaActive'        => "used like a spell",
    'aaPassive'       => "always on",
    'talentPoints'    => "%s of %s talent points spent",
    'talentSecondary' => "(a Secondary has a build of its own, at most at the Primary's level)",
    'glyphMajor'      => "Major glyph",
    'glyphMinor'      => "Minor glyph",
    'glyphNone'       => "(none)",
    'glyphLevel'      => "(from level %s)",

    // the panel at the side
    'yourCharacter'   => "Your character",
    'who'             => "%s and %s, %s",
    'built'           => "Rules of server build %s, read %s",
    'nothingYet'      => "Choose a class and its numbers appear here.",
    'bonusShort'      => "Bonus",
    'points'          => "Points spent",
    'overspent'       => "More is spent than these levels give. Take points back or raise the level.",
    'roStats'         => "%s status points",
    'roSkills'        => "%s skill points",
    'baseStats'       => "%s %s, without gear or buffs",
    'baseNote'        => "With the health and mana of Meta Progression. AAs, talents and glyphs are not in these numbers, they are listed below.",
    'baseNoteCoh'     => "With the health of Meta Progression, without powers and enhancements.",
    'baseNoteRo'      => "Without gear, cards or buffs. Meta Progression's STR to LUK are in it, its percentages are not.",
    'health'          => "Health",
    'mana'            => "Mana",
    'attributes'      => ["Strength", "Agility", "Stamina", "Intellect", "Spirit"],
    'fromMeta'        => "From Meta Progression",
    'fromClass'       => "%s: chosen",

    // link
    'link'            => "Link to this build",
    'startOver'       => "Start over",
    'linkUnknown'     => "This link is of a kind this page doesn't know, so it starts with an empty build.",
    'linkClass'       => "The link names a class that doesn't exist, it was left out.",
    'linkCopied'      => "Link copied",
    'linkRanks'       => "The link has ranks that can't be learned that way, they were left out.",
    'linkOld'         => "This link of the old calculators has no class that can be played here.",
    'linkForwarded'   => "The Character Builder has replaced the old calculators and took this build over. Roles and alignment are only a first guess, change them as you like.",
    'linkGrid'        => "The link was made with another version of the Meta Progression grid. Nodes that are gone or no longer connected were left out."
);

?>
