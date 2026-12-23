/*
    MergedWorlds - character builder: the trees of single classes: EverQuest alternate abilities (AAs), Warcraft talents and glyphs

    AAs:     g_mw_builder.aa[class][tree]: {name, tierPoints, tiers, abilities: [{id, name, description, ranks, icon, active, tier, column, prereqId, prereqRanks}..]}
    talents: ?data=talents&class=<id> (setup/tools/filegen/talentcalc.ss.php): [{n: name, t: [{n, m: ranks, d: [text..], x, y, r: [needed talent, its ranks], iconname}..]}..]
    glyphs:  ?data=glyphs, g_glyphs[item] = {name, description, type: 1 major, 2 minor, classs, level}
*/

/* ---------- one tree of icons, for both ---------- */

// cells: [{row, column, icon, ranks, rank, refusal, tooltip(), change(by)}..]
MWB.drawTree = function(parent, title, points, rows, columns, cells) {
    var box = MWB.add(parent, 'div', 'mwb-tree'), head = MWB.add(box, 'h4', '', title), t = MWB.add(box, 'table'), at = {};
    MWB.add(head, 'span', 'mwb-count', String(points));

    cells.forEach(function(c) { at[c.row + '.' + c.column] = c; });

    for (var y = 0; y < rows; ++y) {
        var tr = MWB.add(t, 'tr');
        for (var x = 0; x < columns; ++x) {
            var td = MWB.add(tr, 'td'), c = at[y + '.' + x];
            if (!c)
                continue;

            (function(c) {
                var a = MWB.add(td, 'a', 'mwb-icon' + (c.rank ? ' mwb-on' : '') + (c.rank == c.ranks ? ' mwb-full' : '') + (!c.rank && c.refusal ? ' mwb-locked' : ''));
                a.href = 'javascript:;';
                a.style.backgroundImage = 'url(' + g_staticUrl + '/images/wow/icons/medium/' + c.icon + '.jpg)';
                MWB.add(a, 'span', '', c.rank + '/' + c.ranks);
                MWB.tooltip(a, c.tooltip);
                a.onclick = function(e) {
                    c.change((e || event).shiftKey ? c.ranks : 1);
                };
                a.oncontextmenu = function(e) {
                    c.change((e || event).shiftKey ? -c.ranks : -1);
                    return false;
                };
            })(c);
        }
    }

    return box;
};

// the tree's rule both games share: a row opens with so many points in the rows above it, and an ability may need ranks of another.
// abilities: [{key, row, ranks, needs: [key, ranks] or null}..], held: {key: rank}
MWB.treeRefusal = function(abilities, held, perRow, a, name) {
    var above = 0;
    abilities.forEach(function(o) {
        if (o.row < a.row)
            above += held[o.key] || 0;
    });

    if (above < perRow * a.row)
        return MWB.format(g_builder.needsPoints, perRow * a.row);
    if (a.needs && (held[a.needs[0]] || 0) < a.needs[1])
        return MWB.format(g_builder.needsRanks, name(a.needs[0]), a.needs[1]);

    return '';
};

// raises or lowers by up to so many ranks, as far as the rules let it
MWB.changeRank = function(abilities, held, perRow, a, by, left, name) {
    var step = by > 0 ? 1 : -1;
    for (; by; by -= step) {
        var rank = held[a.key] || 0;
        if (step > 0 && (rank >= a.ranks || left() < 1 || MWB.treeRefusal(abilities, held, perRow, a, name)))
            return;
        if (step < 0 && !rank)
            return;

        held[a.key] = rank + step;
        if (step < 0 && abilities.some(function(o) { return held[o.key] && MWB.treeRefusal(abilities, held, perRow, o, name); })) {
            held[a.key] = rank;                             // another one still needs it
            return;
        }
        if (!held[a.key])
            delete held[a.key];
    }
};

// a link's ranks: only what could be learned, row by row
MWB.cleanRanks = function(abilities, wanted, perRow, name) {
    var held = {}, dropped = false;
    for (var again = true; again; ) {
        again = false;
        abilities.forEach(function(a) {
            while ((held[a.key] || 0) < Math.min(a.ranks, wanted[a.key] || 0) && !MWB.treeRefusal(abilities, held, perRow, a, name)) {
                held[a.key] = (held[a.key] || 0) + 1;
                again = true;
            }
        });
    }
    abilities.forEach(function(a) { dropped = dropped || (wanted[a.key] || 0) > (held[a.key] || 0); });
    if (dropped)
        MWB.notes.push(g_builder.linkRanks);

    return held;
};

MWB.sum = function(o) {
    var s = 0;
    for (var k in o)
        s += o[k];

    return s;
};

/* ---------- EverQuest: alternate abilities ---------- */

MWB.aa = {
    // [{name, perRow, abilities: [{key, row, column, ranks, needs, data}..]}..]
    trees: function(cls) {
        var r = [], t = g_mw_builder.aa[cls];
        for (var i in t)
            r.push({
                name:      t[i].name,
                rows:      t[i].tiers,
                perRow:    t[i].tierPoints,
                abilities: t[i].abilities.map(function(a) {
                    return { key: a.id, row: a.tier - 1, column: a.column - 1, ranks: a.ranks, needs: a.prereqId ? [a.prereqId, a.prereqRanks] : null, data: a };
                })
            });

        return r;
    },

    find: function(cls, id) {
        var found = null;
        MWB.aa.trees(cls).forEach(function(t) {
            t.abilities.forEach(function(a) {
                if (a.key == id)
                    found = a.data;
            });
        });

        return found;
    },

    // a point for every level gained; more come from experience (EverQuest_AltAdvancementEarning.cpp)
    levelPoints: function(level) {
        return level - 1;
    },

    // "Increases your Strength by 3/6/9/12/15%." at one rank: "Increases your Strength by 9%."
    text: function(a, rank) {
        return a.description.replace(/\d+(?:\.\d+)?(?:\/\d+(?:\.\d+)?)+/g, function(list) {
            var v = list.split('/');
            return v.length == a.ranks && rank ? v[rank - 1] : list;
        });
    }
};

MWB.tabs.push({
    id: 'aa',
    classes: function() { return MWB.activeClasses(MWB.EQ); },
    name: function(x) { return MWB.format(g_builder.tabAA, MWB.className(x[0])); },
    visible: function() { return true; },
    normalize: function() { },

    draw: function(div, x) {
        var cls = x[0][1], held = MWB.build.aa[cls] = MWB.build.aa[cls] || {}, spent = MWB.sum(held), free = MWB.aa.levelPoints(x[2]), bar = MWB.add(div, 'div', 'mwb-bar'), wrap = MWB.add(div, 'div', 'mwb-trees');

        MWB.add(bar, 'b', '', MWB.format(g_builder.aaPoints, spent));
        MWB.add(bar, 'span', 'q0', ' ' + (spent > free ? MWB.format(g_builder.aaMore, free, spent - free) : MWB.format(g_builder.aaLevels, free)));
        MWB.button(bar, g_builder.reset, false, '', function() {
            MWB.build.aa[cls] = {};
            MWB.drawTabs();
            MWB.changed();
        }, 'mwb-right');

        function name(id) {
            return MWB.aa.find(cls, id).name;
        }

        MWB.aa.trees(cls).forEach(function(t) {
            var points = 0, columns = 0;
            var cells = t.abilities.map(function(a) {
                var rank = held[a.key] || 0, refusal = MWB.treeRefusal(t.abilities, held, t.perRow, a, name);
                points += rank;
                columns = Math.max(columns, a.column + 1);

                return {
                    row: a.row, column: a.column, icon: a.data.icon, ranks: a.ranks, rank: rank, refusal: refusal,
                    tooltip: function() {
                        return '<b>' + MWB.escape(a.data.name) + '</b><br />' + MWB.format(g_builder.rank, rank, a.ranks) + ' <span class="q0">' + (a.data.active ? g_builder.aaActive : g_builder.aaPassive) + '</span>' +
                            (refusal ? '<br /><span class="q10">' + MWB.escape(refusal) + '</span>' : '') + '<br /><div class="q" style="max-width: 300px">' + MWB.escape(a.data.description) + '</div>';
                    },
                    change: function(by) {
                        MWB.changeRank(t.abilities, held, t.perRow, a, by, function() { return 1; }, name);
                        MWB.drawTabs();
                        MWB.changed();
                    }
                };
            });
            MWB.drawTree(wrap, t.name, points, t.rows, Math.max(4, columns), cells);
        });
        MWB.add(wrap, 'div', 'clear');
        MWB.add(div, 'div', 'mwb-note q0', g_builder.treeHelp);
    },

    save: function() {
        return MWB.activeClasses(MWB.EQ).map(function(x) {
            var held = MWB.build.aa[x[0][1]] || {}, r = [];
            for (var id in held)
                r.push(id + '.' + held[id]);

            return r.length ? 'a' + x[0][1] + ':' + r.join(',') : '';
        }).filter(function(s) { return s; });
    },

    load: function(key, text, cls) {
        if (key != 'a' || !g_mw_builder.aa[cls])
            return key == 'a';

        var wanted = {}, held = {}, unknown = false;
        text.split(',').forEach(function(s) {
            var v = s.split('.');
            if (v[1] > 0 && MWB.aa.find(cls, v[0]))
                wanted[v[0]] = parseInt(v[1], 10);
            else
                unknown = true;
        });
        if (unknown)
            MWB.notes.push(g_builder.linkRanks);
        MWB.aa.trees(cls).forEach(function(t) {
            var h = MWB.cleanRanks(t.abilities, wanted, t.perRow, String);
            for (var id in h)
                held[id] = h[id];
        });
        MWB.build.aa[cls] = held;

        return true;
    }
});

/* ---------- Warcraft: talents and glyphs ---------- */

MWB.talents = {
    PER_ROW: 5, ROWS: 11, COLUMNS: 4,
    GLYPHS: [[1, 15], [1, 30], [1, 80], [2, 15], [2, 50], [2, 70]],         // [1 major, 2 minor; level]: Player::InitGlyphsForLevel

    data: {},                                               // class => trees, once loaded
    asked: {},

    // Player::CalculateTalentsPoints
    points: function(level) {
        var r = g_mw_builder.rules;
        return Math.max(0, level - r.talentLevel + 1) * r.talentRate;
    },

    trees: function(cls) {
        return MWB.talents.data[cls].map(function(tree, n) {
            return {
                name:      tree.n,
                perRow:    MWB.talents.PER_ROW,
                abilities: tree.t.map(function(t, i) {
                    return { key: n + '.' + i, row: t.y, column: t.x, ranks: t.m, needs: t.r ? [n + '.' + t.r[0], t.r[1]] : null, data: t };
                })
            };
        });
    },

    find: function(cls, key) {
        var k = String(key).split('.');
        return MWB.talents.data[cls][k[0]].t[k[1]];
    },

    load: function(cls) {
        if (!MWB.talents.asked[cls]) {
            MWB.talents.asked[cls] = 1;
            $WH.g_ajaxIshRequest('?data=talents&class=' + cls + '&t=' + g_dataKey);
        }
    },

    // the ranks of a link wait here until the class' trees are there: {key: rank}, or a function giving them (an old page's link)
    waiting: {},

    applyWaiting: function(cls) {
        var T = MWB.talents, wanted = T.waiting[cls], held = {};
        if (!wanted || !T.data[cls])
            return;
        if (typeof wanted == 'function')
            wanted = wanted();

        T.trees(cls).forEach(function(t) {
            var h = MWB.cleanRanks(t.abilities, wanted, t.perRow, String);
            for (var k in h)
                held[k] = h[k];
        });
        MWB.build.talents[cls] = held;
        delete T.waiting[cls];
    },

    // may the glyph be in the slot (Player's glyph slots: kind and level; the item's own level and class)
    glyphFits: function(id, slot, cls, level) {
        var g = g_glyphs[id], s = MWB.talents.GLYPHS[slot];
        return !!g && g.classs == cls && g.type == s[0] && g.level <= level && level >= s[1];
    }
};

// what the talent datasets call when they are loaded
var $WowheadTalentCalculator = {
    registerClass: function(cls, data) {
        MWB.talents.data[cls] = data;
        MWB.talents.applyWaiting(cls);
        if (MWB.notes.length)
            MWB.drawNotes();
        MWB.drawTabs();
        MWB.changed();
    }
};

MWB.tabs.push({
    id: 'talents',
    classes: function() { return MWB.activeClasses(MWB.WOW); },
    name: function(x) { return MWB.format(g_builder.tabTalents, MWB.className(x[0])); },
    visible: function() { return true; },
    normalize: function() {
        MWB.activeClasses(MWB.WOW).forEach(function(x) {
            var cls = x[0][1], slots = MWB.build.glyphs[cls] || [];
            MWB.talents.load(cls);
            MWB.talents.applyWaiting(cls);
            for (var i = 0; i < slots.length; ++i)
                if (slots[i] && (!MWB.talents.glyphFits(slots[i], i, cls, x[2]) || slots.indexOf(slots[i]) != i))
                    slots[i] = 0;
        });
    },

    draw: function(div, x) {
        var T = MWB.talents, cls = x[0][1], held = MWB.build.talents[cls] = MWB.build.talents[cls] || {}, all = T.points(x[2]), spent = MWB.sum(held);

        if (!T.data[cls]) {
            MWB.add(div, 'div', 'mwb-note', g_builder.loading);
            return;
        }

        var bar = MWB.add(div, 'div', 'mwb-bar'), wrap = MWB.add(div, 'div', 'mwb-trees');
        MWB.add(bar, 'b', spent > all ? 'q10' : '', MWB.format(g_builder.talentPoints, spent, all));
        if (x[1] == 1)
            MWB.add(bar, 'span', 'q0', ' ' + g_builder.talentSecondary);
        MWB.button(bar, g_builder.reset, false, '', function() {
            MWB.build.talents[cls] = {};
            MWB.drawTabs();
            MWB.changed();
        }, 'mwb-right');

        function name(key) {
            return T.find(cls, key).n;
        }

        T.trees(cls).forEach(function(t) {
            var points = 0;
            var cells = t.abilities.map(function(a) {
                var rank = held[a.key] || 0, refusal = MWB.treeRefusal(t.abilities, held, t.perRow, a, name);
                points += rank;

                return {
                    row: a.row, column: a.column, icon: a.data.iconname, ranks: a.ranks, rank: rank, refusal: refusal,
                    tooltip: function() {
                        var html = '<b>' + a.data.n + '</b><br />' + MWB.format(g_builder.rank, rank, a.ranks) + (refusal ? '<br /><span class="q10">' + MWB.escape(refusal) + '</span>' : '') +
                            '<br /><div class="q" style="max-width: 300px">' + a.data.d[Math.max(rank, 1) - 1] + '</div>';
                        if (rank && rank < a.ranks)
                            html += g_builder.nextRank + '<br /><div class="q" style="max-width: 300px">' + a.data.d[rank] + '</div>';
                        return html;
                    },
                    change: function(by) {
                        MWB.changeRank(t.abilities, held, t.perRow, a, by, function() { return all - MWB.sum(held); }, name);
                        MWB.drawTabs();
                        MWB.changed();
                    }
                };
            });
            MWB.drawTree(wrap, t.name, points, T.ROWS, T.COLUMNS, cells);
        });
        MWB.add(wrap, 'div', 'clear');

        this.drawGlyphs(MWB.add(div, 'div', 'mwb-glyphs'), cls, x[2]);

        MWB.add(div, 'div', 'mwb-note q0', g_builder.treeHelp);
    },

    drawGlyphs: function(div, cls, level) {
        var slots = MWB.build.glyphs[cls] = MWB.build.glyphs[cls] || [0, 0, 0, 0, 0, 0];

        MWB.talents.GLYPHS.forEach(function(g, i) {
            var opts = [];
            for (var id in g_glyphs)
                if (MWB.talents.glyphFits(id, i, cls, level) && (slots[i] == id || slots.indexOf(parseInt(id, 10)) == -1))
                    opts.push([id, g_glyphs[id].name]);
            opts.sort(function(a, b) { return a[1] < b[1] ? -1 : 1; });
            opts.unshift([0, level < g[1] ? MWB.format(g_builder.glyphLevel, g[1]) : g_builder.glyphNone]);

            var l = MWB.add(div, 'label', '', g[0] == 1 ? g_builder.glyphMajor : g_builder.glyphMinor), sel = MWB.select(opts, slots[i], function(v) {
                slots[i] = parseInt(v, 10);
                MWB.drawTabs();
                MWB.changed();
            });
            sel.disabled = level < g[1];
            if (g_glyphs[slots[i]])
                MWB.tooltip(sel, '<b>' + g_glyphs[slots[i]].name + '</b><br /><div class="q" style="max-width: 300px">' + g_glyphs[slots[i]].description + '</div>');
            $WH.ae(l, sel);
        });
    },

    save: function() {
        var r = [];
        MWB.activeClasses(MWB.WOW).forEach(function(x) {
            var cls = x[0][1], held = MWB.talents.waiting[cls] || MWB.build.talents[cls] || {}, trees = ['', '', ''], glyphs = MWB.build.glyphs[cls];
            for (var n = 0; n < 3; ++n) {
                for (var i = 0; i < 40; ++i)
                    trees[n] += held[n + '.' + i] || 0;
                trees[n] = trees[n].replace(/0+$/, '');
            }
            if (trees.join(''))
                r.push('t' + cls + ':' + trees.join('-').replace(/-+$/, ''));
            if (glyphs && MWB.sum(glyphs))
                r.push('g' + cls + ':' + glyphs.join('.'));
        });

        return r;
    },

    load: function(key, text, cls) {
        if (key == 't' && MWB.getClass(MWB.WOW, cls)) {
            var wanted = {};
            text.split('-').forEach(function(ranks, n) {
                for (var i = 0; i < ranks.length; ++i)
                    if (ranks.charAt(i) > 0)
                        wanted[n + '.' + i] = parseInt(ranks.charAt(i), 10);
            });
            MWB.talents.waiting[cls] = wanted;
        }
        if (key == 'g' && MWB.getClass(MWB.WOW, cls))
            MWB.build.glyphs[cls] = MWB.talents.GLYPHS.map(function(g, i) { return parseInt(text.split('.')[i], 10) || 0; });

        return key == 't' || key == 'g';
    }
});
