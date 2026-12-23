Listview.templates.cohmission = {
    sort: [1],
    searchable: 1,
    filtrable: 1,

    columns: [
        {
            id: 'name',
            name: LANG.name,
            type: 'text',
            align: 'left',
            value: 'name'
        },
        {
            id: 'kind',
            name: LANG.type,
            type: 'text',
            width: '14%',
            value: 'kind'
        },
        {
            id: 'level',
            name: LANG.level,
            type: 'range',
            width: '8%',
            getMinValue: function(mission) { return mission.minlevel; },
            getMaxValue: function(mission) { return mission.maxlevel; },
            compute: function(mission, td) {
                if (mission.maxlevel)
                    return mission.minlevel == mission.maxlevel ? mission.minlevel : mission.minlevel + ' - ' + mission.maxlevel;
            },
            sortFunc: function(a, b) {
                return $WH.strcmp(a.minlevel, b.minlevel) || $WH.strcmp(a.maxlevel, b.maxlevel);
            }
        },
        {
            id: 'side',
            name: 'For',
            type: 'text',
            width: '12%',
            value: 'side'
        },
        {
            id: 'steps',
            name: 'Steps',
            type: 'num',
            width: '6%',
            value: 'steps'
        },
        {
            id: 'merits',
            name: 'Reward Merits',
            type: 'num',
            width: '9%',
            value: 'merits',
            compute: function(mission, td) {
                if (mission.merits)
                    return mission.merits;
            }
        },
        {
            id: 'contacts',
            name: 'Contact',
            type: 'text',
            width: '20%',
            compute: function(mission, td) {
                var shown = mission.contacts.slice(0, 3);
                $WH.array_walk(shown, function(contact, _, __, i) {
                    if (i)
                        $WH.ae(td, $WH.ct(', '));
                    var a = $WH.ce('a');
                    a.className = 'q1';
                    a.href = '?coh-contact=' + contact[0];
                    $WH.ae(a, $WH.ct(contact[1]));
                    $WH.ae(td, a);
                });
                if (mission.contacts.length > shown.length)
                    $WH.ae(td, $WH.ct(' and ' + (mission.contacts.length - shown.length) + ' more'));
            },
            getVisibleText: function(mission) {
                var names = [];
                $WH.array_walk(mission.contacts, function(contact) { names.push(contact[1]); });
                return names.join(', ');
            },
            sortFunc: function(a, b) {
                return $WH.strcmp(this.getVisibleText(a), this.getVisibleText(b));
            }
        }
    ]
}
