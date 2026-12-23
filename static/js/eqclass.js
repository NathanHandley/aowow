// EQWOW: the alternate abilities on ?everquest-class=<id> (rows: EQAltAbilities::listviewData, texts: localization/mergedworlds/eqclass.php)
Listview.templates.eqaa = {
    sort: [1],
    searchable: 1,
    filtrable: 1,

    columns: [
        {
            id: 'name',
            name: LANG.name,
            type: 'text',
            align: 'left',
            value: 'name',
            span: 2,
            width: '25%',
            compute: function(aa, td, tr) {
                var url = aa.spell ? '?spell=' + aa.spell : null;

                var i = $WH.ce('td');
                i.style.width = '1px';
                i.style.padding = '0';
                i.style.borderRight = 'none';
                $WH.ae(i, Icon.create(aa.icon, 0, null, url));
                $WH.ae(tr, i);
                td.style.borderLeft = 'none';

                var name = $WH.ce(url ? 'a' : 'span');
                name.style.fontFamily = 'Verdana, sans-serif';
                if (url)
                    name.href = url;
                else
                    name.className = 'q1';
                $WH.ae(name, $WH.ct(aa.name));
                $WH.ae(td, name);
            }
        },
        {
            id: 'description',
            name: g_eqclass.lvDescription,
            type: 'text',
            align: 'left',
            value: 'description',
            compute: function(aa, td) {
                td.className = 'small';
                td.style.lineHeight = '1.4';
                $WH.ae(td, $WH.ct(aa.description));

                if (aa.needs) {
                    var d = $WH.ce('div');
                    d.className = 'q0';
                    $WH.ae(d, $WH.ct(g_eqclass[aa.needs[1] > 1 ? 'lvNeedsRanks' : 'lvNeeds'].replace('%s', aa.needs[0]).replace('%d', aa.needs[1])));
                    $WH.ae(td, d);
                }
            }
        },
        {
            id: 'tree',
            name: g_eqclass.lvTree,
            type: 'text',
            width: '12%',
            value: 'tree'
        },
        {
            id: 'tier',
            name: g_eqclass.lvTier,
            width: '6%',
            value: 'tier'
        },
        {
            id: 'ranks',
            name: g_eqclass.lvRanks,
            width: '6%',
            value: 'ranks'
        },
        {
            id: 'active',
            name: g_eqclass.lvType,
            type: 'text',
            width: '8%',
            compute: function(aa, td) {
                $WH.ae(td, $WH.ct(aa.active ? g_eqclass.lvActive : g_eqclass.lvPassive));
            },
            getVisibleText: function(aa) {
                return aa.active ? g_eqclass.lvActive : g_eqclass.lvPassive;
            },
            sortFunc: function(a, b) {
                return a.active - b.active || $WH.strcmp(a.name, b.name);
            }
        }
    ],

    getItemLink: function(aa) {
        return aa.spell ? '?spell=' + aa.spell : 'javascript:;';
    }
};
