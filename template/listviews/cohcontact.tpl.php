Listview.templates.cohcontact = {
    sort: [1],
    searchable: 1,
    filtrable: 1,

    columns: [
        {
            id: 'name',
            name: LANG.name,
            type: 'text',
            align: 'left',
            width: '22%',
            value: 'name',
            compute: function(contact, td) {
                var a = $WH.ce('a');
                a.className = 'q1';
                a.href = this.getItemLink(contact);
                $WH.ae(a, $WH.ct(contact.name));
                $WH.ae(td, a);
            },
            getVisibleText: function(contact) {
                return contact.name;
            }
        },
        {
            id: 'profession',
            name: 'Profession',
            type: 'text',
            align: 'left',
            value: 'profession'
        },
        {
            id: 'side',
            name: 'Talks to',
            type: 'text',
            width: '14%',
            value: 'side'
        },
        {
            id: 'level',
            name: LANG.level,
            type: 'range',
            width: '9%',
            getMinValue: function(contact) { return contact.minlevel; },
            getMaxValue: function(contact) { return contact.maxlevel; },
            compute: function(contact, td) {
                if (contact.maxlevel)
                    return contact.minlevel == contact.maxlevel ? contact.minlevel : contact.minlevel + ' - ' + contact.maxlevel;
            },
            sortFunc: function(a, b) {
                return $WH.strcmp(a.minlevel, b.minlevel) || $WH.strcmp(a.maxlevel, b.maxlevel);
            }
        },
        {
            id: 'zones',
            name: LANG.location,
            type: 'text',
            width: '19%',
            compute: function(contact, td) {
                $WH.array_walk(contact.zones || [], function(zone, _, __, i) {
                    if (i)
                        $WH.ae(td, $WH.ct(', '));
                    var a = $WH.ce('a');
                    a.className = 'q1';
                    a.href = '?zone=' + zone[0];
                    $WH.ae(a, $WH.ct(zone[1]));
                    $WH.ae(td, a);
                });
            },
            getVisibleText: function(contact) {
                var names = [];
                $WH.array_walk(contact.zones || [], function(zone) { names.push(zone[1]); });
                return names.join(', ');
            },
            sortFunc: function(a, b) {
                return $WH.strcmp(this.getVisibleText(a), this.getVisibleText(b));
            }
        },
        {
            id: 'tasks',
            name: 'Tasks',
            type: 'num',
            width: '7%',
            value: 'tasks'
        }
    ],

    getItemLink: function(contact) {
        return '?coh-contact=' + contact.id;
    }
}
