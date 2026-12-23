            <script type="text/javascript">//<![CDATA[
<?php
// EQWOW begin - LANG.fidropdowns.zone / .faction in the static locale js only contain stock WoW
// entries; group them as "Azeroth" and append the EverQuest zones as an own "Norrath" optgroup
// ([null, label] starts a group), the EverQuest factions as an "EverQuest" optgroup
$eqZones    = array_map(null, array_keys(Game::eqFilterZones()),    array_values(Game::eqFilterZones()));
$eqFactions = array_map(null, array_keys(Game::eqFilterFactions()), array_values(Game::eqFilterFactions()));
$roZones    = array_map(null, array_keys(Game::roFilterZones()),    array_values(Game::roFilterZones()));   // ROWOW: Ragnarok Online maps as a "Midgard" optgroup
$cohZones   = array_map(null, array_keys(Game::cohFilterZones()),   array_values(Game::cohFilterZones()));  // COHWOW: a "City of Heroes" optgroup
echo "                (function (z, f, r, c) {\n";
echo "                    if (z.length || r.length || c.length) LANG.fidropdowns.zone.unshift([null, 'Azeroth']);\n";
echo "                    if (z.length) { LANG.fidropdowns.zone.push([null, 'Norrath']); LANG.fidropdowns.zone.push.apply(LANG.fidropdowns.zone, z); }\n";
echo "                    if (r.length) { LANG.fidropdowns.zone.push([null, 'Midgard']); LANG.fidropdowns.zone.push.apply(LANG.fidropdowns.zone, r); }\n";
echo "                    if (c.length) { LANG.fidropdowns.zone.push([null, 'City of Heroes']); LANG.fidropdowns.zone.push.apply(LANG.fidropdowns.zone, c); }\n";
echo "                    if (f.length) { LANG.fidropdowns.faction.push([null, 'EverQuest']); LANG.fidropdowns.faction.push.apply(LANG.fidropdowns.faction, f); }\n";
echo "                })(".Util::toJSON($eqZones).", ".Util::toJSON($eqFactions).", ".Util::toJSON($roZones).", ".Util::toJSON($cohZones).");\n";
// EQWOW end
?>
<?php if (isset($this->region) && isset($this->realm)): ?>
                pr_setRegionRealm($WH.ge('fi').firstChild, '<?=$this->region; ?>', '<?=$this->realm; ?>');
                pr_onChangeRace();
<?php
endif;

if (!empty($fi['init'])):
    echo "                fi_init('".$fi['init']."');\n";
elseif (!empty($fi['type'])):
    echo "                var fi_type = '".$fi['type']."'\n";
endif;

if (!empty($fi['sc'])):
    echo '                fi_setCriteria('.Util::toJSON($fi['sc']['cr'] ?: []).', '.Util::toJSON($fi['sc']['crs'] ?: []).', '.Util::toJSON($fi['sc']['crv'] ?: []).");\n";
endif;
if (!empty($fi['sw'])):
    echo '                fi_setWeights('.Util::toJSON($fi['sw']).", 0, 1, 1);\n";
endif;
if (!empty($fi['ec'])):
    echo '                fi_extraCols = '.Util::toJSON($fi['ec']).";\n";
endif;
?>
            //]]></script>
