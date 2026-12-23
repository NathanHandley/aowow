/*
    MergedWorlds - character builder (?character-builder)

    Data: g_mw_builder (CharacterBuilder::dataset, written by setup/tools/filegen/robuilder.ss.php) and g_builder, the texts of
    localization/mergedworlds/builder.php.  The rules are the server's; each function names the one it follows.

    core.js     the build, its link, the class picker, levels and tabs
    meta.js     the Meta Progression grid
    abilities.js  EverQuest alternate abilities, Warcraft talents and glyphs
    stats.js    the panel at the side
    ../RoBuilder.js  Ragnarok jobs, stats and skills

    Link: ?character-builder#1/<Meta grid version>/<role>.<role>.<alignment>.<gender>.<race>/<world>.<class>-<world>.<class>/<level>-<level>/<part>/<part>...
    parts: m<Meta nodes, one bit per node id>  p<points not from levels>  a<EQ class>:<ability>.<rank>,...
           t<WoW class>:<ranks of a tree>-<..>-<..>  g<WoW class>:<glyph>.<..>  r<RO class>:<RoBuilder.js's link, ~ for />
*/

var MWB = {
    WOW: 0, RO: 1, COH: 2, EQ: 5,
    LINK_VERSION: '1',

    el: {},
    tabs: [],                                               // {id, classes() or none, name(x), visible(), draw(div, x), normalize(), save(), load(key, text, class), after() or none}; x: activeClasses' entry
    tab: 'meta',
    folded: [false, false],                                 // the lists of classes, folded once a class is chosen
    notes: [],                                              // what a link or a change of classes left out
    hash: null
};

/* ---------- small helpers ---------- */

MWB.ce = function(tag, className, text) {
    var e = $WH.ce(tag);
    if (className)
        e.className = className;
    if (text !== undefined)
        $WH.ae(e, $WH.ct(text));

    return e;
};

MWB.add = function(parent, tag, className, text) {
    var e = MWB.ce(tag, className, text);
    $WH.ae(parent, e);

    return e;
};

MWB.format = function(text) {
    for (var i = 1; i < arguments.length; ++i)
        text = text.replace('%s', arguments[i]);

    return text;
};

MWB.escape = function(text) {
    return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
};

MWB.tooltip = function(e, html) {
    e.onmouseover = function(ev) { $WH.Tooltip.showAtCursor(ev || event, typeof html == 'function' ? html() : html, 0, 0); };
    e.onmousemove = $WH.Tooltip.cursorUpdate;
    e.onmouseout  = $WH.Tooltip.hide;
};

MWB.select = function(options, value, onchange) {
    var sel = MWB.ce('select');
    for (var i = 0; i < options.length; ++i) {
        var o = MWB.add(sel, 'option', '', options[i][1]);
        o.value = options[i][0];
        if (options[i][0] == value)
            o.selected = true;
    }
    sel.onchange = function() { onchange(this.value); };

    return sel;
};

/* ---------- classes and their rules ---------- */

// g_mw_builder.classes: [world, id, name, roles, alignments, genders, class whose level stats it uses, mana]
MWB.getClass = function(world, id) {
    for (var i = 0, c; c = g_mw_builder.classes[i]; ++i)
        if (c[0] == world && c[1] == id)
            return c;

    return null;
};

MWB.sameClass = function(a, b) {
    return !!a && !!b && a[0] == b[0] && a[1] == b[1];
};

// two different roles and an alignment (Player::HasClassMatrixAttributes)
MWB.isDecided = function() {
    var b = MWB.build;
    return b.roles[0] > 0 && b.roles[1] > 0 && b.roles[0] != b.roles[1] && b.alignment > 0;
};

// MWClassMgr::GetClassClosedReasons: the alignment's bit, the gender's bit, and the bit of at least one of the two roles
MWB.closedReasons = function(c) {
    var b = MWB.build, r = [];

    if (b.gender && !(c[5] & (1 << (b.gender - 1))))
        r.push(g_builder.closedGender);
    if (b.alignment && !(c[4] & (1 << b.alignment)))
        r.push(MWB.format(g_builder.closedAlignment, g_builder.alignments[b.alignment]));
    if (b.roles[0] && b.roles[1] && !(c[3] & ((1 << b.roles[0]) | (1 << b.roles[1]))))
        r.push(MWB.format(g_builder.closedRole, g_builder.roles[b.roles[0]], g_builder.roles[b.roles[1]]));

    return r;
};

// mw_world_rule: the worlds a place lets the Primary and the Secondary be of (MWClassMgr::CanClassBeInSlotAt)
MWB.canPairWorlds = function(primaryWorld, secondaryWorld) {
    for (var i = 0, p; p = g_mw_builder.pairs[i]; ++i)
        if ((p[0] & (1 << primaryWorld)) && (p[1] & (1 << secondaryWorld)))
            return true;

    return false;
};

// why a class can't be taken into the slot (0 Primary, 1 Secondary): '' if it can
MWB.refusal = function(c, slot) {
    if (!MWB.isDecided())
        return g_builder.decideFirst;

    var r = MWB.closedReasons(c);
    if (r.length)
        return r.join(' ');

    if (slot == 1) {
        var p = MWB.build.classes[0];
        if (!p)
            return g_builder.primaryFirst;
        if (MWB.sameClass(p, c))                            // Player::_CheckSecondaryClassRequest
            return g_builder.sameClass;
        if (!MWB.canPairWorlds(p[0], c[0]))
            return MWB.format(g_builder.closedWorld, g_builder.worlds[c[0]], g_builder.worlds[p[0]]);
    }

    return '';
};

// MWClassMgr::GetBonusClass: a Warcraft Primary with an EverQuest Secondary also has the EverQuest class like its own, unless that is the Secondary
MWB.bonusClass = function() {
    var p = MWB.build.classes[0], s = MWB.build.classes[1];
    if (!p || !s || p[0] != MWB.WOW || s[0] != MWB.EQ || !g_mw_builder.bonus[p[1]])
        return null;

    var c = MWB.getClass(MWB.EQ, g_mw_builder.bonus[p[1]]);
    return MWB.sameClass(c, s) ? null : c;
};

// [[class, slot, level]..]: a Secondary plays at most at the Primary's level, the Bonus at the Primary's (MWActiveClass)
MWB.activeClasses = function(world) {
    var b = MWB.build, r = [], bonus = MWB.bonusClass();
    if (b.classes[0])
        r.push([b.classes[0], 0, b.levels[0]]);
    if (b.classes[1])
        r.push([b.classes[1], 1, Math.min(b.levels[0], b.levels[1])]);
    if (bonus)
        r.push([bonus, 2, b.levels[0]]);

    return world === undefined ? r : r.filter(function(x) { return x[0][0] == world; });
};

MWB.topLevel = function(world) {
    return g_mw_builder.levels[world];
};

MWB.className = function(c) {
    var name = c[2].split(' / ');                           // Clown / Gypsy
    return name.length == 2 && MWB.build.gender ? name[MWB.build.gender - 1] : c[2];
};

/* ---------- the build ---------- */

MWB.newBuild = function() {
    return { roles: [0, 0], alignment: 0, gender: 0, race: 0, classes: [null, null], levels: [1, 1], meta: {}, sources: g_mw_builder.meta.sources.length, aa: {}, talents: {}, glyphs: {}, ro: {} };
};

MWB.setClass = function(slot, c) {
    var b = MWB.build;

    MWB.folded[slot] = !!c;
    b.classes[slot]  = c;
    if (c)
        b.levels[slot] = slot ? Math.min(MWB.topLevel(c[0]), b.levels[0]) : MWB.topLevel(c[0]);

    // a new Primary: the Secondary goes if the two can't be together
    if (!slot && b.classes[1]) {
        if (!c || MWB.refusal(b.classes[1], 1)) {
            MWB.notes.push(MWB.format(g_builder.secondaryLeft, MWB.className(b.classes[1])));
            b.classes[1]  = null;
            MWB.folded[1] = false;
        }
        else
            b.levels[1] = Math.min(MWB.topLevel(b.classes[1][0]), b.levels[0]);
    }

    MWB.refresh();
};

// after a change of role, alignment or gender: a class that is closed now goes (the game does the same)
MWB.dropClosed = function() {
    var b = MWB.build;
    for (var slot = 0; slot < 2; ++slot)
        if (b.classes[slot] && MWB.refusal(b.classes[slot], slot)) {
            MWB.notes.push(MWB.format(g_builder.classLeft, MWB.className(b.classes[slot]), MWB.refusal(b.classes[slot], slot)));
            b.classes[slot]  = null;
            MWB.folded[slot] = false;
        }
};

/* ---------- link ---------- */

MWB.getHash = function() {
    var b = MWB.build, c = [], parts;

    for (var slot = 0; slot < 2; ++slot)
        if (b.classes[slot])
            c.push(b.classes[slot][0] + '.' + b.classes[slot][1]);

    parts = [
        MWB.LINK_VERSION,
        g_mw_builder.meta.version,
        [b.roles[0], b.roles[1], b.alignment, b.gender, b.race].join('.'),
        c.join('-') || '0',
        b.levels[0] + (b.classes[1] ? '-' + b.levels[1] : '')
    ];

    for (var i = 0; i < MWB.tabs.length; ++i)
        parts = parts.concat(MWB.tabs[i].save());

    return parts.join('/');
};

// the numbers from..to only, else 0
MWB.number = function(text, from, to) {
    var n = parseInt(text, 10);
    return n >= from && n <= to ? n : 0;
};

MWB.readHash = function() {
    var text = location.hash.substr(1);
    try { text = decodeURIComponent(text); }
    catch (e) { text = '?'; }                               // a broken % in it: a link of an unknown kind
    if (!text || text == MWB.hash)
        return false;

    var parts = text.split('/');
    if (parts[0] != MWB.LINK_VERSION) {
        MWB.notes.push(g_builder.linkUnknown);
        return false;
    }

    var b = MWB.build = MWB.newBuild(), v = (parts[2] || '').split('.'), i, slot;

    b.roles     = [MWB.number(v[0], 1, 4), MWB.number(v[1], 1, 4)];
    b.alignment = MWB.number(v[2], 1, 3);
    b.gender    = MWB.number(v[3], 1, 2);
    b.race      = g_mw_builder.races[v[4]] ? parseInt(v[4], 10) : 0;
    if (b.roles[0] == b.roles[1])
        b.roles[1] = 0;

    // the same checks as for a click: a link can't hold what the page wouldn't let one choose
    var classes = (parts[3] || '').split('-'), levels = (parts[4] || '').split('-');
    for (slot = 0; slot < 2; ++slot) {
        var id = (classes[slot] || '').split('.'), c = id.length == 2 ? MWB.getClass(id[0], id[1]) : null;
        if (id.length == 2 && !c)
            MWB.notes.push(g_builder.linkClass);
        if (!c)
            continue;

        var no = MWB.refusal(c, slot);
        if (no) {
            MWB.notes.push(MWB.format(g_builder.classLeft, c[2], no));
            continue;
        }

        b.classes[slot]  = c;
        MWB.folded[slot] = true;
        b.levels[slot]   = MWB.number(levels[slot], 1, MWB.topLevel(c[0])) || MWB.topLevel(c[0]);
    }

    b.levels[1] = Math.min(b.levels[0], b.levels[1]);

    if (parts[1] != g_mw_builder.meta.version)
        MWB.notes.push(g_builder.linkGrid);

    for (i = 5; i < parts.length; ++i) {
        var m = parts[i].match(/^([a-z])(\d*):?(.*)$/);
        for (var t = 0; m && t < MWB.tabs.length; ++t)
            if (MWB.tabs[t].load(m[1], m[1] == 'm' || m[1] == 'p' ? parts[i].substr(1) : m[3], m[2]))
                break;
    }

    MWB.refresh();

    return true;
};

/* ---------- page ---------- */

MWB.init = function() {
    MWB.root = $WH.ge('mwb-itself');
    if (typeof g_mw_builder == 'undefined') {
        MWB.add(MWB.root, 'p', '', 'The data of the character builder is missing: run "php aowow --build=robuilder".');
        return;
    }

    MWB.root.className = 'mwb';

    MWB.add(MWB.root, 'div', 'mwb-intro', g_builder.intro);
    MWB.el.notes = MWB.add(MWB.root, 'div', 'mwb-notes');

    var side = MWB.add(MWB.root, 'div', 'mwb-side'), main = MWB.add(MWB.root, 'div', 'mwb-main');
    MWB.el.stats  = side;
    MWB.el.who    = MWB.box(main, g_builder.stepWho);
    MWB.el.picker = MWB.box(main, g_builder.stepClasses);
    MWB.el.tabs   = MWB.add(main, 'div', 'mwb-tabs');
    MWB.el.page   = MWB.add(main, 'div', 'mwb-page');
    MWB.add(MWB.root, 'div', 'clear');

    MWB.build = MWB.newBuild();
    if (!MWB.readOldLink() && !MWB.readHash())
        MWB.refresh();

    $WH.aE(window, 'hashchange', function() {
        if (!MWB.readHash() && MWB.notes.length)
            MWB.drawNotes();
    });
};

MWB.box = function(parent, title) {
    var box = MWB.add(parent, 'div', 'mwb-box');
    MWB.add(box, 'h3', '', title);

    return MWB.add(box, 'div');
};

// draws everything anew and puts the build into the address
MWB.refresh = function() {
    var i;
    for (i = 0; i < MWB.tabs.length; ++i)
        MWB.tabs[i].normalize();

    $WH.Tooltip.hide();
    MWB.drawNotes();
    MWB.drawWho();
    MWB.drawPicker();
    MWB.drawTabs();
    MWB.changed();
};

// a click inside a tab: the tab draws itself, the rest is here
MWB.changed = function() {
    var b = MWB.build, names = [];

    MWB.drawStats();

    MWB.hash = MWB.getHash();
    location.replace('#' + MWB.hash);
    MWB.el.link.href = location.href;
    MWB.tabs.forEach(function(t) { if (t.after) t.after(); });

    for (var slot = 0; slot < 2; ++slot)
        if (b.classes[slot])
            names.push(MWB.className(b.classes[slot]));
    MWB.title = MWB.title || document.title;
    document.title = (names.length ? names.join(' + ') + ' - ' : '') + MWB.title;
};

MWB.drawNotes = function() {
    $WH.ee(MWB.el.notes);
    for (var i = 0; i < MWB.notes.length; ++i)
        MWB.add(MWB.el.notes, 'div', '', MWB.notes[i]);
    MWB.notes = [];
};

MWB.button = function(parent, text, on, off, onclick, className) {
    var a = MWB.add(parent, 'a', 'mwb-button' + (on ? ' mwb-on' : '') + (off ? ' mwb-off' : '') + (className ? ' ' + className : ''), text);
    a.href = 'javascript:;';
    if (off)
        MWB.tooltip(a, '<span class="q10">' + MWB.escape(off) + '</span>');
    else
        a.onclick = onclick;

    return a;
};

MWB.drawWho = function() {
    var b = MWB.build, div = MWB.el.who, t, tr, td, i;
    $WH.ee(div);

    t = MWB.add(div, 'table', 'mwb-who');

    function row(name) {
        tr = MWB.add(t, 'tr');
        MWB.add(tr, 'th', '', name);
        td = MWB.add(tr, 'td');
    }

    // a click on the chosen one takes it back
    function choose(names, value, set, off) {
        for (i in names)
            (function(id) {
                MWB.button(td, names[id], value == id, off ? off(id) : '', function() {
                    set(value == id ? 0 : id);
                    MWB.dropClosed();
                    MWB.refresh();
                });
            })(parseInt(i, 10));
    }

    for (var n = 0; n < 2; ++n)
        (function(n) {
            row(n ? g_builder.secondaryRole : g_builder.primaryRole);
            choose(g_builder.roles, b.roles[n], function(v) { b.roles[n] = v; }, function(id) { return id == b.roles[1 - n] ? g_builder.sameRole : ''; });
        })(n);

    row(g_builder.alignment);
    choose(g_builder.alignments, b.alignment, function(v) { b.alignment = v; });

    row(g_builder.gender);
    choose(g_builder.genders, b.gender, function(v) { b.gender = v; });

    var races = [[0, g_builder.anyRace]];
    for (i in g_mw_builder.races)
        races.push([i, g_chr_races[i]]);
    MWB.add(td, 'span', 'mwb-label', g_builder.race);
    $WH.ae(td, MWB.select(races, b.race, function(v) {
        b.race = parseInt(v, 10);
        MWB.changed();
    }));
};

MWB.drawPicker = function() {
    var b = MWB.build, div = MWB.el.picker, order = [MWB.WOW, MWB.EQ, MWB.RO, MWB.COH];
    $WH.ee(div);

    for (var slot = 0; slot < 2; ++slot)
        (function(slot) {
            var chosen = b.classes[slot], col = MWB.add(div, 'div', 'mwb-slot'), head = MWB.add(col, 'h4', '', slot ? g_builder.secondary : g_builder.primary);

            if (chosen) {
                MWB.add(head, 'b', 'mwb-chosen', MWB.className(chosen));

                var levels = [], top = Math.min(MWB.topLevel(chosen[0]), slot ? b.levels[0] : 999);
                for (var l = top; l > 0; --l)
                    levels.push([l, l]);
                MWB.add(head, 'span', 'mwb-label', g_builder.level);
                $WH.ae(head, MWB.select(levels, Math.min(top, b.levels[slot]), function(v) {
                    b.levels[slot] = parseInt(v, 10);
                    if (!slot)
                        b.levels[1] = Math.min(b.levels[1], b.levels[0]);
                    MWB.refresh();
                }));
            }

            if (chosen || slot) {
                var row = MWB.add(col, 'div');
                if (slot)
                    MWB.button(row, g_builder.noSecondary, !chosen, '', function() {
                        MWB.setClass(1, null);
                        MWB.folded[1] = true;
                        MWB.drawPicker();
                    });
                if (chosen || MWB.folded[slot])
                    MWB.button(row, MWB.folded[slot] ? g_builder.showClasses : g_builder.hideClasses, false, '', function() {
                        MWB.folded[slot] = !MWB.folded[slot];
                        MWB.drawPicker();
                    });
                if (MWB.folded[slot])
                    return;
            }

            for (var w = 0; w < order.length; ++w) {
                var group = MWB.add(col, 'div', 'mwb-world');
                MWB.add(group, 'h5', '', g_builder.worlds[order[w]]);

                for (var i = 0, c; c = g_mw_builder.classes[i]; ++i)
                    if (c[0] == order[w])
                        (function(c) {
                            var on = MWB.sameClass(c, chosen);
                            MWB.button(group, MWB.className(c), on, MWB.refusal(c, slot), function() { MWB.setClass(slot, on ? null : c); });
                        })(c);
            }
        })(slot);

    var bonus = MWB.bonusClass(), foot = MWB.add(div, 'div', 'mwb-foot');
    if (bonus) {
        $WH.ae(foot, $WH.ct(g_builder.bonus + ' '));
        MWB.add(foot, 'b', '', MWB.className(bonus));
        MWB.add(foot, 'span', 'q0', ' ' + MWB.format(g_builder.bonusWhy, MWB.className(b.classes[0])));
    }
    if (MWB.activeClasses(MWB.COH).some(function(x) { return x[0][1] >= 12 && x[0][1] <= 15; }))
        MWB.add(foot, 'div', 'q0', g_builder.epicNote);
};

// a tab of single classes is there once for each of them
MWB.drawTabs = function() {
    var visible = [];
    MWB.tabs.forEach(function(t) {
        if (t.visible())
            (t.classes ? t.classes() : [null]).forEach(function(x) { visible.push({ id: t.id + (x ? x[0][1] : ''), tab: t, x: x }); });
    });

    if (visible.length && !visible.some(function(v) { return v.id == MWB.tab; }))
        MWB.tab = visible[0].id;

    $WH.Tooltip.hide();
    $WH.ee(MWB.el.tabs);
    $WH.ee(MWB.el.page);
    visible.forEach(function(v) {
        var on = v.id == MWB.tab;
        MWB.button(MWB.el.tabs, v.tab.name(v.x), on, '', function() {
            MWB.tab = v.id;
            MWB.drawTabs();
        }, 'mwb-tab');
        if (on)
            v.tab.draw(MWB.el.page, v.x);
    });
};
