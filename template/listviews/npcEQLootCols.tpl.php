var _ = [
    {
        id: 'eqgroup',
        after: 'name',
        name: '<?=Lang::npc('eqLootGroupCol'); ?>',
        width: '12%',
        value: 'eqGroup',
        compute: function(item, td)
        {
            var s = $WH.ce('span');
            s.title = item.eqRuleNote;
            s.style.borderBottom = '1px dotted';
            s.style.cursor = 'help';
            s.innerHTML = (item.eqGroup ? '#' + item.eqGroup + ': ' : '') + item.eqRule;
            $WH.ae(td, s);
        },
        getVisibleText: function(item)
        {
            return item.eqRule;
        }
    },
    {
        id: 'eqshare',
        after: 'eqgroup',
        name: '<?=Lang::npc('eqLootShareCol'); ?>',
        width: '7%',
        value: 'eqShare',
        compute: function(item, td)
        {
            if (item.eqShare == null)
                return '';

            return item.eqShare + '%';
        },
        sortFunc: function(a, b)
        {
            return $WH.strcmp(a.eqShare || 0, b.eqShare || 0);
        }
    }
];
