<?php $this->brick('header'); ?>

    <div class="main" id="main">
        <div class="main-precontents" id="main-precontents"></div>
        <div class="main-contents" id="main-contents">

<?php
    $this->brick('announcement');

    $this->brick('pageTemplate');

    $this->brick('infobox');
?>

            <div class="text">
<?php $this->brick('redButtons'); ?>

                <h1><?=$this->name; ?></h1>
<?php
if ($this->unavailable):
?>
	<div class="pad"></div>
    <b style="color: red"><?=Lang::item('_unavailable'); ?></b>
	<div class="pad"></div>
<?php
endif;

    $this->brick('tooltip');

    $this->brick('article');

if (!empty($this->transfer)):
    echo "    <div class=\"pad\"></div>\n    ".$this->transfer."\n";
endif;

if (!empty($this->subItems)):
?>
                <div class="clear"></div>
                <h3><?=Lang::item('_rndEnchants'); ?></h3>

                <div class="random-enchantments" style="margin-right: 25px">
                    <ul>
<?php
        foreach ($this->subItems['data'] as $k => $i):
            if ($k < (count($this->subItems['data']) / 2)):
                $eText = [];
                foreach ($i['enchantment'] as $eId => $txt):
                    $eText[] = '<a style="text-decoration:none; color:#CCCCCC;" href="?enchantment='.$eId.'">'.$txt.'</a>';
                endforeach;

                echo '                        <li><div><span title="ID'.Lang::main('colon').$this->subItems['randIds'][$k].'" class="tip q'.$this->subItems['quality'].'">...'.$i['name'].'</span>';
                echo '                        <small class="q0">'.sprintf(Lang::item('_chance'), $i['chance']).'</small><br />'.implode(', ', $eText).'</div></li>';
            endif;
        endforeach;
?>
                    </ul>
                </div>
<?php
    if (count($this->subItems) > 1):
?>
                <div class="random-enchantments" style="margin-right: 25px">
                    <ul>
<?php
        foreach ($this->subItems['data'] as $k => $i):
            if ($k >= (count($this->subItems['data']) / 2)):
                $eText = [];
                foreach ($i['enchantment'] as $eId => $txt):
                    $eText[] = '<a style="text-decoration:none; color:#CCCCCC;" href="?enchantment='.$eId.'">'.$txt.'</a>';
                endforeach;

                echo '                        <li><div><span title="ID'.Lang::main('colon').$this->subItems['randIds'][$k].'" class="tip q'.$this->subItems['quality'].'">...'.$i['name'].'</span>';
                echo '                        <small class="q0">'.sprintf(Lang::item('_chance'), $i['chance']).'</small><br />'.implode(', ', $eText).'</div></li>';
            endif;
        endforeach;
?>
                    </ul>
                </div>
<?php
    endif;
endif;

$this->brick('book');

// COHWOW begin - which villains give it: by rank and level (?_coh_drop)
if ($this->cohDrops):
    $hasWho = array_filter(array_column($this->cohDrops, 'groups')) || array_filter(array_column($this->cohDrops, 'origins'));
?>

                <h3 class="clear">Dropped by</h3>
                <div>City of Heroes villains drop things <b>by rank and level, not per character</b>: any villain of the rank and level can give this. The chance is the best average for one defeat; it can be lower at other levels.</div>
                <div class="pad"></div>
                <table class="grid" style="width: auto">
                    <tr><th>Rank</th><th>Villain level</th><th>Chance, at best</th><?=$hasWho ? '<th>Only</th>' : ''; ?></tr>
<?php
    foreach ($this->cohDrops as $d)
    {
        $who = [];
        if ($d['origins'])
            $who[] = 'heroes of '.$d['origins'].' origin'.($d['groups'] ? ', or anyone from: ' : '');
        if ($d['groups'])
            $who[] = $d['groups'];
        echo '                    <tr><td>'.$d['rank'].'</td><td>'.$d['minLevel'].($d['minLevel'] == $d['maxLevel'] ? '' : ' - '.$d['maxLevel']).'</td><td>'.$d['chance'].'</td>'.($hasWho ? '<td>'.Util::htmlEscape(implode('', $who)).'</td>' : '')."</tr>\n";
    }
?>
                </table>
<?php
endif;
// COHWOW end
?>

                <h2 class="clear"><?=Lang::main('related'); ?></h2>
            </div>

<?php
    $this->brick('lvTabs', ['relTabs' => true]);

    $this->brick('contribute');
?>

            <div class="clear"></div>
        </div><!-- main-contents -->
    </div><!-- main -->

<?php $this->brick('footer'); ?>
