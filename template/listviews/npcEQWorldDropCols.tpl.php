// EQWOW - the % column of the open world drops tab: the chance to get at least one, with two decimals (three
// below 1%) instead of one, and its chance per roll and roll count on hover (row.eqRollNote, EQLoot::rollNote)
Listview.extraCols.eqRollPercent = {
    id: 'percent',
    name: '%',
    value: 'percent',
    compute: function(row, td)
    {
        var value = Listview.extraCols.eqRollPercent.getVisibleText(row);
        if (!row.eqRollNote)
            return value;

        var sp = $WH.ce('span');
        sp.className = 'tip';
        g_addTooltip(sp, row.eqRollNote);
        $WH.ae(sp, $WH.ct(value));
        $WH.ae(td, sp);
    },
    getVisibleText: function(row)
    {
        if (row.count <= 0)
            return '??';

        return '' + parseFloat(row.percent.toFixed(row.percent < 1 ? 3 : 2));
    },
    sortFunc: Listview.extraCols.percent.sortFunc
};
