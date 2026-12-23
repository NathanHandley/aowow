Listview.templates.cohbadge = {
    sort: [1],
    searchable: 1,
    filtrable: 1,

    columns: [
        {
            id: 'name',
            name: LANG.name,
            type: 'text',
            align: 'left',
            width: '24%',
            value: 'name',
            compute: function(badge, td) {
                var a = $WH.ce('a');
                a.className = 'q1';
                a.href = this.getItemLink(badge);
                $WH.ae(a, $WH.ct(badge.name));
                $WH.ae(td, a);
            },
            getVisibleText: function(badge) {
                return badge.name;
            }
        },
        {
            id: 'category',
            name: LANG.type,
            type: 'text',
            width: '11%',
            value: 'category'
        },
        {
            id: 'zones',
            name: LANG.location,
            type: 'text',
            width: '15%',
            compute: function(badge, td) {
                $WH.array_walk(badge.zones || [], function(zone, _, __, i) {
                    if (i)
                        $WH.ae(td, $WH.ct(', '));
                    var a = $WH.ce('a');
                    a.className = 'q1';
                    a.href = '?zone=' + zone[0];
                    $WH.ae(a, $WH.ct(zone[1]));
                    $WH.ae(td, a);
                });
            },
            getVisibleText: function(badge) {
                var names = [];
                $WH.array_walk(badge.zones || [], function(zone) { names.push(zone[1]); });
                return names.join(', ');
            },
            sortFunc: function(a, b) {
                return $WH.strcmp(this.getVisibleText(a), this.getVisibleText(b));
            }
        },
        {
            id: 'how',
            name: 'How to earn it',
            type: 'text',
            align: 'left',
            value: 'how'
        }
    ],

    getItemLink: function(badge) {
        return '?coh-badge=' + badge.id;
    }
}
