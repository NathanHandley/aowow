/*
    MergedWorlds - character builder: the panel at the side: what the choices add up to, without gear and buffs, and the Ragnarok tab's frame

    Numbers are shown only where the server's own formula for them is known here; everything else is said in words.
*/

MWB.stats = {
    HEALTH_FLAT: 32, HEALTH_PCT: 1, MANA_FLAT: 34, MANA_PCT: 2, COH_HEALTH_PCT: 33, COH_POWER_FLAT: 37,

    // {stat: total} of the held Meta nodes, within the grid's limits (Player::_BuildMetaBonus)
    metaTotals: function() {
        var sum = {}, caps = g_mw_builder.meta.caps, stat;
        for (var id in MWB.build.meta)
            MWB.meta.node(id).effects.forEach(function(e) { sum[e[0]] = (sum[e[0]] || 0) + e[1]; });

        for (stat in sum)
            if (caps[stat]) {
                if (caps[stat][0] !== null)
                    sum[stat] = Math.min(sum[stat], caps[stat][0]);
                if (caps[stat][1] !== null)
                    sum[stat] = Math.max(sum[stat], caps[stat][1]);
            }

        return sum;
    },

    // one total, 0 where the class' world doesn't have the stat
    meta: function(stat) {
        var texts = g_mw_builder.meta.stats[stat] || [], worlds = MWB.meta.worlds();
        if (!texts.some(function(t) { return !t[0] || (t[0] & worlds); }))
            return 0;

        return MWB.stats.metaTotals()[stat] || 0;
    },

    // Player::GetClassBaseMana: the Primary's, else that of a Warcraft Secondary at its level, else the Paladin's; null if no active class uses mana
    baseMana: function() {
        var c = MWB.build.classes[0], level = MWB.build.levels[0], of = function(cls, lvl) { return ((g_mw_builder.stats[cls] || [])[lvl - 1] || [0, 0])[1]; }, mana;
        if (!MWB.activeClasses().some(function(x) { return x[0][7]; }))
            return null;

        mana = of(c[6], level);
        MWB.activeClasses(MWB.WOW).forEach(function(x) { mana = mana || of(x[0][1], x[2]); });

        return mana || of(2, level);
    },

    // [[name, value]..] of the Primary.  Warcraft and EverQuest: Player::UpdateMaxHealth, UpdateMaxPower
    base: function() {
        var S = MWB.stats, b = MWB.build, c = b.classes[0], level = b.levels[0], r = [], row;

        if (c[0] == MWB.WOW || c[0] == MWB.EQ) {
            row = (g_mw_builder.stats[c[6]] || [])[level - 1];
            if (!row)
                return r;

            var race = g_mw_builder.races[b.race] || [0, 0, 0, 0, 0], attr = [];
            for (var i = 0; i < 5; ++i)
                attr[i] = row[2 + i] + race[i];

            var health = row[0] + Math.min(20, attr[2]) + Math.max(0, attr[2] - 20) * 10, mana = S.baseMana();
            r.push([g_builder.health, Math.floor((health + S.meta(S.HEALTH_FLAT)) * (1 + S.meta(S.HEALTH_PCT) / 100))]);
            if (mana !== null)
                r.push([g_builder.mana, Math.floor((mana + Math.min(20, attr[3]) + Math.max(0, attr[3] - 20) * 15 + S.meta(S.MANA_FLAT)) * (1 + S.meta(S.MANA_PCT) / 100))]);
            for (i = 0; i < 5; ++i)
                r.push([g_builder.attributes[i], attr[i]]);
        }
        else if (c[0] == MWB.COH) {
            row = g_mw_builder.coh[c[1]];
            if (row && row[level - 1])
                r.push([g_builder.health, Math.round(row[level - 1] * (1 + S.meta(S.COH_HEALTH_PCT) / 100))]);
        }

        return r;
    }
};

MWB.drawStats = function() {
    var div = MWB.el.stats, b = MWB.build, classes = MWB.activeClasses(), box, i;
    $WH.ee(div);

    function section(title) {
        box = MWB.add(div, 'div', 'mwb-box');
        MWB.add(box, 'h3', '', title);
    }

    function table(rows) {
        var t = MWB.add(box, 'table');
        rows.forEach(function(r) {
            var tr = MWB.add(t, 'tr');
            MWB.add(tr, 'th', '', r[0]);
            MWB.add(tr, 'td', r[2] || '', String(r[1]));
        });
    }

    function lines(list, className) {
        list.forEach(function(l) { MWB.add(box, 'div', className || '', l); });
    }

    section(g_builder.yourCharacter);
    if (MWB.isDecided())
        lines([MWB.format(g_builder.who, g_builder.roles[b.roles[0]], g_builder.roles[b.roles[1]], g_builder.alignments[b.alignment])], 'q0');
    if (classes.length)
        table(classes.map(function(x) { return [[g_builder.primary, g_builder.secondary, g_builder.bonusShort][x[1]], MWB.className(x[0]) + ' ' + x[2]]; }));
    else
        lines([g_builder.nothingYet], 'q0');

    var link = MWB.add(box, 'div', 'mwb-links');
    MWB.el.link = MWB.add(link, 'a', '', g_builder.link);
    MWB.el.link.onclick = function() {
        var a = this;
        if (navigator.clipboard)
            navigator.clipboard.writeText(location.href).then(function() {
                $WH.ee(a);
                $WH.ae(a, $WH.ct(g_builder.linkCopied));
            });
        return false;
    };
    $WH.ae(link, $WH.ct(' | '));
    var over = MWB.add(link, 'a', '', g_builder.startOver);
    over.href = 'javascript:;';
    over.onclick = function() {
        MWB.build  = MWB.newBuild();
        MWB.folded = [false, false];
        MWB.refresh();
    };

    MWB.add(box, 'div', 'mwb-note q0', MWB.format(g_builder.built, g_mw_builder.built[0], g_mw_builder.built[1]));

    if (!classes.length)
        return;

    // what is spent of what there is
    var p = MWB.meta.points(), rows = [], over100 = function(n, of) { return n > of ? 'q10' : ''; };
    rows.push([g_builder.tabMeta, MWB.meta.spent() + ' / ' + (p[0] + p[1]), over100(MWB.meta.spent(), p[0] + p[1])]);
    classes.forEach(function(x) {
        var cls = x[0][1], n;
        if (x[0][0] == MWB.EQ)
            rows.push([MWB.format(g_builder.tabAA, MWB.className(x[0])), MWB.sum(b.aa[cls] || {})]);
        if (x[0][0] == MWB.WOW) {
            n = MWB.sum(b.talents[cls] || {});
            rows.push([MWB.format(g_builder.tabTalents, MWB.className(x[0])), n + ' / ' + MWB.talents.points(x[2]), over100(n, MWB.talents.points(x[2]))]);
        }
        if (x[0][0] == MWB.RO) {
            rb_use(cls, x[2]);
            rows.push([MWB.format(g_builder.roStats, MWB.className(x[0])), rb_statPointsSpent() + ' / ' + rb_statPointsTotal(), over100(rb_statPointsSpent(), rb_statPointsTotal())]);
            rows.push([MWB.format(g_builder.roSkills, MWB.className(x[0])), rb_skillPointsSpent(rb_state.skills) + ' / ' + rb_skillPointsTotal(), over100(rb_skillPointsSpent(rb_state.skills), rb_skillPointsTotal())]);
        }
    });
    section(g_builder.points);
    table(rows);
    if (rows.some(function(r) { return r[2]; }))
        lines([g_builder.overspent], 'mwb-note q10');

    var base = b.classes[0] ? MWB.stats.base() : [];
    if (base.length) {
        section(MWB.format(g_builder.baseStats, MWB.className(b.classes[0]), b.levels[0]));
        table(base);
        lines([b.classes[0][0] == MWB.COH ? g_builder.baseNoteCoh : g_builder.baseNote], 'mwb-note q0');
    }

    MWB.activeClasses(MWB.RO).forEach(function(x) {
        rb_use(x[0][1], x[2]);
        var st = rb_status();
        section(MWB.className(x[0]) + ' ' + x[2]);
        table([['Max HP', st.hp], ['Max SP', st.sp], ['ATK', st.atk + ' + weapon'], ['MATK', st.matkMin + ' ~ ' + st.matkMax], ['HIT', st.hit], ['FLEE', st.flee + ' + ' + st.flee2], ['Critical', st.crit], ['ASPD', st.aspd === null ? 'n/a' : st.aspd]]);
        lines([g_builder.baseNoteRo], 'mwb-note q0');
    });

    // Meta: the totals, then the nodes that do something of their own
    var totals = MWB.stats.metaTotals(), worlds = MWB.meta.worlds(), list = [], own = [];
    for (i in totals) {
        var line = MWB.meta.statLine(i, totals[i], worlds);
        if (line && totals[i])
            list.push(line);
    }
    for (i in b.meta) {
        var n = MWB.meta.node(i), t = n.texts.filter(function(x) { return !x[0] || (x[0] & worlds); });
        if (t.length)
            own.push([n.name, t.map(function(x) { return x[1]; }).join('. ')]);
    }
    if (list.length || own.length) {
        section(g_builder.fromMeta);
        lines(list);
        own.forEach(function(o) {
            var d = MWB.add(box, 'div', 'mwb-own');
            MWB.add(d, 'b', 'mwb-keystone', o[0]);
            MWB.add(d, 'div', 'q', o[1]);
        });
    }

    classes.forEach(function(x) {
        var cls = x[0][1], held, id;
        list = [];
        if (x[0][0] == MWB.EQ) {
            held = b.aa[cls] || {};
            for (id in held) {
                var a = MWB.aa.find(cls, id);
                list.push([a.name + ' ' + held[id], MWB.aa.text(a, held[id])]);
            }
        }
        if (x[0][0] == MWB.WOW && MWB.talents.data[cls]) {
            held = b.talents[cls] || {};
            for (id in held) {
                var talent = MWB.talents.find(cls, id);
                list.push([talent.n + ' ' + held[id], talent.d[held[id] - 1]]);
            }
            (b.glyphs[cls] || []).forEach(function(g) {
                if (g_glyphs[g])
                    list.push([g_glyphs[g].name, g_glyphs[g].description]);
            });
        }
        if (!list.length)
            return;

        section(MWB.format(g_builder.fromClass, MWB.className(x[0])));
        list.forEach(function(l) {
            var d = MWB.add(box, 'div', 'mwb-own');
            MWB.add(d, 'b', '', l[0]);
            MWB.add(d, 'div', 'q').innerHTML = l[1];
        });
    });
};

/* ---------- Ragnarok: RoBuilder.js draws it ---------- */

MWB.tabs.push({
    id: 'ro',
    classes: function() { return MWB.activeClasses(MWB.RO); },
    name: function(x) { return MWB.className(x[0]); },
    visible: function() { return true; },
    normalize: function() { },

    draw: function(div, x) {
        rb_use(x[0][1], x[2]);
        rb_draw(div);
    },

    // RoBuilder.js works with one class at a time, the panel and the link went through all: back to the one shown
    after: function() {
        MWB.activeClasses(MWB.RO).forEach(function(x) {
            if (MWB.tab == 'ro' + x[0][1])
                rb_use(x[0][1], x[2]);
        });
    },

    save: function() {
        return MWB.activeClasses(MWB.RO).map(function(x) {
            rb_use(x[0][1], x[2]);
            return 'r' + x[0][1] + ':' + rb_save().replace(/\//g, '~');
        });
    },

    load: function(key, text) {
        if (key != 'r')
            return false;

        var s = rb_load(text.replace(/~/g, '/'));
        if (s)
            MWB.build.ro[s[0]] = s[1];

        return true;
    }
});

/* ---------- links of the two pages this one replaced ---------- */

// ?talent#<build>:<glyphs> and ?rocalc#<build> come here with &from= (index.php); the browser keeps the part after #
MWB.readOldLink = function() {
    var from = $WH.g_getGets().from, hash = location.hash.substr(1), c = null, b = MWB.build, load;
    try { hash = decodeURIComponent(hash); }
    catch (e) { hash = '?'; }                               // a broken % in it: no build of the old pages
    if (from === undefined)
        return false;

    history.replaceState(null, '', '?character-builder');
    if (!hash)
        return false;

    if (from == 'rocalc') {
        var s = rb_load(hash);
        if (s) {
            c = MWB.getClass(MWB.RO, s[0]);
            load = function() {
                b.ro[s[0]]  = s[1];
                b.levels[0] = Math.min(s[1].base, MWB.topLevel(MWB.RO));
                MWB.tab     = 'ro' + s[0];
            };
        }
    }
    else if (from == 'talent') {
        var old = MWB.oldTalents(hash);
        if (old) {
            c = MWB.getClass(MWB.WOW, old.cls);
            load = function() {
                MWB.talents.waiting[old.cls] = old.ranks;
                b.glyphs[old.cls]            = old.glyphs;
                MWB.tab                      = 'talents' + old.cls;
            };
        }
    }

    if (!c) {
        MWB.notes.push(g_builder.linkOld);
        return false;
    }

    // the old pages knew no roles and no alignment: the first ones the class has
    for (var i = 1; i < 5; ++i)
        if (c[3] & (1 << i) && !b.roles[0])
            b.roles[0] = i;
    for (i = 1; i < 5; ++i)
        if (i != b.roles[0] && (c[3] & (1 << i) || !(c[3] & ~(1 << b.roles[0]))) && !b.roles[1])
            b.roles[1] = i;
    for (i = 1; i < 4; ++i)
        if (c[4] & (1 << i) && !b.alignment)
            b.alignment = i;

    b.classes[0]  = c;
    b.levels[0]   = MWB.topLevel(c[0]);
    MWB.folded[0] = true;
    load();
    MWB.notes.push(g_builder.linkForwarded);
    MWB.refresh();

    return true;
};

// TalentCalc.js's links (getWhBuild, getWhGlyphs): {cls, ranks(), glyphs}, null for anything else
MWB.oldTalents = function(hash) {
    var
        code    = '0zMcmVokRsaqbdrfwihuGINALpTjnyxtgevElBCDFHJKOPQSUWXYZ123456789',
        parts   = hash.split(':'),
        build   = parts[0],
        cls     = [11, 3, 8, 2, 5, 4, 7, 9, 1, 6][Math.floor(code.indexOf(build.charAt(0)) / 3)],
        glyphs  = [0, 0, 0, 0, 0, 0],
        lists   = { 1: [], 2: [] };

    if (!cls || build.indexOf('-') != -1)
        return null;

    // a letter is a place in the list of the class' major or minor glyphs, Z goes on to the minor ones
    for (var id in g_glyphs)
        if (g_glyphs[id].classs == cls && lists[g_glyphs[id].type])
            lists[g_glyphs[id].type].push(parseInt(id, 10));
    for (var i = 0, slot = 0; i < (parts[1] || '').length; ++i) {
        if (parts[1].charAt(i) == 'Z')
            slot = 3;
        else if (slot < 6)
            glyphs[slot] = lists[slot++ < 3 ? 1 : 2][code.indexOf(parts[1].charAt(i))] || 0;
    }

    return {
        cls:    cls,
        glyphs: glyphs,
        // two talents to a letter; a tree ends with its last talent or with Z.  Needs the class' trees for their length
        ranks:  function() {
            var r = {}, tree = 0, n = 0, trees = MWB.talents.data[cls];
            for (var i = 1; i < build.length && tree < trees.length; ++i) {
                var v = code.indexOf(build.charAt(i));
                if (build.charAt(i) != 'Z') {
                    r[tree + '.' + n++] = Math.floor(v / 6);
                    r[tree + '.' + n++] = v % 6;
                }
                if (build.charAt(i) == 'Z' || n >= trees[tree].t.length) {
                    ++tree;
                    n = 0;
                }
            }

            return r;
        }
    };
};
