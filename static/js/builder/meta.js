/*
    MergedWorlds - character builder: the Meta Progression grid, drawn from mw_meta_* as the game's own window does

    g_mw_builder.meta.nodes: [id, kind, x, y, start's role, roles, name, flavor, [[stat, value]..], [[worlds, text]..], cost]
*/

MWB.meta = {
    KIND_START: 0, KIND_KEYSTONE: 3,
    KINDS: { 0: 'start', 1: 'minor', 6: 'minor', 2: 'notable', 3: 'keystone' },
    RADIUS: { start: 30, minor: 11, notable: 20, keystone: 27 },
    COLORS: { 1: '#6b9be0', 2: '#e6b84a', 3: '#b47af0', 4: '#45c896' },     // by role
    ANGLES: { 1: 225, 2: 315, 3: 45, 4: 135 },                             // of the role's start, y down
    BITS: 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_',

    view: null,                                             // [x, y, scale]: kept while the page is open
    search: ''
};

(function(M) {
    var nodes = {}, links = {}, built = false, el = {}, dragged = false;

    function prepare() {
        if (built)
            return;

        built = true;
        g_mw_builder.meta.nodes.forEach(function(n) {
            nodes[n[0]] = { id: n[0], kind: M.KINDS[n[1]], k: n[1], x: n[2], y: n[3], start: n[4], roles: n[5], name: n[6], effects: n[8], texts: n[9], cost: n[10] };
            links[n[0]] = [];
        });
        g_mw_builder.meta.edges.forEach(function(e) {
            links[e[0]].push(e[1]);
            links[e[1]].push(e[0]);
        });
    }

    M.node = function(id) {
        prepare();
        return nodes[id];
    };

    function isStart(n) {                                   // the starts of the two roles are held for nothing
        return n.k == M.KIND_START && (n.start == MWB.build.roles[0] || n.start == MWB.build.roles[1]);
    }

    function isHeld(n) {
        return !!MWB.build.meta[n.id] || isStart(n);
    }

    // [points of the levels, points of the achievements] (MWMetaMgr::PointsFor: of the Primary only)
    M.points = function() {
        var p = MWB.build.classes[0], levels = 0;
        if (p) {
            var den = g_mw_builder.worlds[p[0]] - 1;            // also above what a player can reach today
            levels = den > 0 ? Math.floor(g_mw_builder.rules.metaPoints * Math.min(MWB.build.levels[0] - 1, den) / den) : 0;
        }

        return [levels, MWB.build.sources];
    };

    M.spent = function() {
        prepare();
        var sum = 0;
        for (var id in MWB.build.meta)
            sum += nodes[id].cost;

        return sum;
    };

    // the held nodes joined to one of the two starts, node skip left out (ReachFromStarts, PlayerMeta.cpp)
    function reached(skip) {
        var seen = {}, todo = [];
        for (var id in nodes)
            if (isStart(nodes[id])) {
                seen[id] = 1;
                todo.push(id);
            }

        while (todo.length)
            links[todo.pop()].forEach(function(o) {
                if (o != skip && !seen[o] && MWB.build.meta[o]) {
                    seen[o] = 1;
                    todo.push(o);
                }
            });

        return seen;
    }

    // the shortest way of nodes not held yet from what is held to the node, itself the last
    function pathTo(target) {
        var from = {}, todo = [], id;
        for (id in nodes)
            if (isHeld(nodes[id])) {
                from[id] = 0;
                todo.push(parseInt(id, 10));
            }

        while (todo.length && from[target] === undefined) {
            var at = todo.shift();
            links[at].forEach(function(o) {
                if (from[o] === undefined && nodes[o].k != M.KIND_START) {
                    from[o] = at;
                    todo.push(o);
                }
            });
        }

        var way = [];
        for (id = target; id && !isHeld(nodes[id]); id = from[id])
            way.unshift(id);

        return way;
    }

    function click(n) {
        var held = MWB.build.meta, p = M.points();

        if (n.k == M.KIND_START)
            return say(g_builder.metaStart);

        if (held[n.id]) {
            var left = reached(n.id);
            for (var id in held)
                if (id != n.id && !left[id])
                    return say(g_builder.metaNeeded);
            delete held[n.id];
        }
        else {
            var way = pathTo(n.id), cost = 0;
            way.forEach(function(id) { cost += nodes[id].cost; });
            if (!way.length)
                return say(g_builder.metaNoWay);
            if (M.spent() + cost > p[0] + p[1])
                return say(MWB.format(g_builder.metaNoPoints, cost, Math.max(0, p[0] + p[1] - M.spent())));
            way.forEach(function(id) { held[id] = 1; });
        }

        say('');
        paint();
        MWB.changed();
    }

    function say(text) {
        $WH.ee(el.say);
        $WH.ae(el.say, $WH.ct(text));
    }

    /* ---------- texts ---------- */

    // one stat's line for the worlds of the mask: '' if no world of it has the stat, or if a text of the node says it
    M.statLine = function(stat, value, worlds) {
        var texts = g_mw_builder.meta.stats[stat] || [];
        for (var i = 0; i < texts.length; ++i)
            if (!texts[i][0] || (texts[i][0] & worlds)) {
                var v = Math.round(value * 100) / 100;
                return texts[i][2].replace('{v}', (v > 0 ? '+' : '') + v).replace('{s}', Math.abs(v) == 1 ? '' : 's');
            }

        return '';
    };

    M.lines = function(n, worlds) {
        var r = [];
        n.effects.forEach(function(e) {
            var line = M.statLine(e[0], e[1], worlds);
            if (line)
                r.push(line);
        });
        n.texts.forEach(function(t) {
            if (!t[0] || (t[0] & worlds))
                r.push(t[1]);
        });

        return r;
    };

    // the worlds whose lines count for the build: those of its classes, all without a class
    M.worlds = function() {
        var mask = 0;
        MWB.activeClasses().forEach(function(a) { mask |= 1 << a[0][0]; });

        return mask;
    };

    function tooltip(n) {
        var html = '<b class="mwb-' + n.kind + '">' + MWB.escape(n.name) + '</b><br /><span class="q0">' + g_builder.metaKinds[n.kind] + '</span>', mask = M.worlds(), groups = [], order = [MWB.WOW, MWB.EQ, MWB.RO, MWB.COH];

        // worlds with the same lines are said once, as in the game
        order.forEach(function(w) {
            if (mask && !(mask & (1 << w)))
                return;
            var lines = M.lines(n, 1 << w).map(MWB.escape).join('<br />');
            var g = groups.filter(function(x) { return x.lines == lines; })[0];
            if (g)
                g.worlds.push(g_builder.worlds[w]);
            else
                groups.push({ lines: lines, worlds: [g_builder.worlds[w]] });
        });

        if (n.k == M.KIND_START)
            return html + '<br />' + g_builder.metaStart;

        groups.forEach(function(g) {
            if (groups.length > 1)
                html += '<br /><span class="q">' + g.worlds.join(', ') + '</span>';
            html += '<br />' + (g.lines || '<span class="q0">' + g_builder.metaNothing + '</span>');
        });

        if (MWB.build.meta[n.id])
            return html + '<br /><span class="q2">' + g_builder.metaTaken + '</span>';

        var way = pathTo(n.id).length;
        return html + '<br /><span class="q0">' + (way == 1 ? g_builder.metaTakeOne : MWB.format(g_builder.metaTake, way)) + '</span>';
    }

    /* ---------- drawing ---------- */

    function svg(tag, attrs, parent) {
        var e = document.createElementNS('http://www.w3.org/2000/svg', tag);
        for (var k in attrs)
            e.setAttribute(k, attrs[k]);
        parent.appendChild(e);

        return e;
    }

    function round(v) {
        return Math.round(v * 10) / 10;
    }

    // mw_meta_edge.shape: 0 straight, 1 on a circle about the middle, 2 on one about cx, cy
    function edgePath(e) {
        var a = nodes[e[0]], b = nodes[e[1]], line = 'M' + a.x + ' ' + a.y;
        if (!e[2])
            return line + 'L' + b.x + ' ' + b.y;

        var
            cx = e[2] == 2 ? e[3] : 0, cy = e[2] == 2 ? e[4] : 0,
            ra = Math.sqrt(Math.pow(a.x - cx, 2) + Math.pow(a.y - cy, 2)),
            rb = Math.sqrt(Math.pow(b.x - cx, 2) + Math.pow(b.y - cy, 2)),
            ta = Math.atan2(a.y - cy, a.x - cx),
            turn = Math.atan2(b.y - cy, b.x - cx) - ta;

        while (turn > Math.PI)
            turn -= 2 * Math.PI;
        while (turn <= -Math.PI)
            turn += 2 * Math.PI;

        if (Math.abs(ra - rb) < 2)
            return line + 'A' + round(ra) + ' ' + round(ra) + ' 0 0 ' + (turn > 0 ? 1 : 0) + ' ' + b.x + ' ' + b.y;

        var steps = Math.max(4, Math.ceil(Math.abs(turn) / 0.08));
        for (var i = 1; i <= steps; ++i) {
            var r = ra + (rb - ra) * i / steps, t = ta + turn * i / steps;
            line += 'L' + round(cx + r * Math.cos(t)) + ' ' + round(cy + r * Math.sin(t));
        }

        return line;
    }

    function rolesOf(mask) {
        return [1, 2, 3, 4].filter(function(r) { return mask & (1 << (r - 1)); });
    }

    // the roles' colours; of two, each half faces its own role's side
    function gem(g, n, r) {
        var roles = n.k == M.KIND_START ? [n.start] : rolesOf(n.roles);
        if (roles.length != 2) {
            svg('circle', { 'class': 'mwb-gem', r: r, fill: roles.length ? M.COLORS[roles[0]] : '#f6e7b4' }, g);
            return;
        }

        var at = Math.atan2(n.y, n.x) * 180 / Math.PI;
        roles.forEach(function(role) {
            var side = Math.sin((M.ANGLES[role] - at) * Math.PI / 180) > 0 ? 90 : -90;
            svg('path', { 'class': 'mwb-gem', d: 'M0 ' + -r + 'A' + r + ' ' + r + ' 0 0 1 0 ' + r + 'Z', fill: M.COLORS[role], transform: 'rotate(' + round(at + side) + ')' }, g);
        });
    }

    function drawNode(n) {
        var g = svg('g', { transform: 'translate(' + n.x + ' ' + n.y + ')' }, el.nodes), r = M.RADIUS[n.kind];

        svg('circle', { 'class': 'mwb-halo', r: r + 9 }, g);
        if (n.kind == 'keystone')
            svg('path', { 'class': 'mwb-body', d: 'M0 ' + -(r + 4) + 'L' + (r + 4) + ' 0L0 ' + (r + 4) + 'L' + -(r + 4) + ' 0Z' }, g);
        else
            svg('circle', { 'class': 'mwb-body', r: r }, g);
        gem(g, n, r * (n.kind == 'start' ? 0.62 : 0.5));

        if (n.kind != 'minor')
            svg('text', { 'class': 'mwb-name', y: r + (n.k == M.KIND_START ? 46 : 22) }, g).textContent = n.k == M.KIND_START ? g_builder.roles[n.start] : n.name;

        n.g = g;
        MWB.tooltip(g, function() { return tooltip(n); });
        g.onclick = function() {
            if (!dragged) {
                click(n);
                $WH.Tooltip.hide();
            }
        };
    }

    function paint() {
        var id, n;
        for (id in nodes) {
            n = nodes[id];
            var held = isHeld(n), found = M.search && matches(n);
            n.g.setAttribute('class', 'mwb-node mwb-' + n.kind + (held ? ' mwb-held' : '') + (!held && n.k != M.KIND_START && links[id].some(function(o) { return isHeld(nodes[o]); }) ? ' mwb-next' : '') + (found ? ' mwb-found' : ''));
        }

        el.edges.forEach(function(e) {
            var a = isHeld(nodes[e.a]), b = isHeld(nodes[e.b]);
            e.path.setAttribute('class', 'mwb-edge' + (a && b ? ' mwb-held' : a || b ? ' mwb-next' : ''));
        });

        var p = M.points(), spent = M.spent();
        $WH.ee(el.points);
        MWB.add(el.points, 'b', spent > p[0] + p[1] ? 'q10' : '', MWB.format(g_builder.metaPoints, spent, p[0] + p[1]));
        MWB.add(el.points, 'span', 'q0', ' ' + MWB.format(g_builder.metaPointsFrom, p[0], p[1]));
    }

    function matches(n) {
        var text = (n.name + ' ' + M.lines(n, M.worlds() || 0xFFFF).join(' ')).toLowerCase();
        return text.indexOf(M.search) != -1;
    }

    function applyView() {
        el.move.setAttribute('transform', 'translate(' + round(M.view[0]) + ' ' + round(M.view[1]) + ') scale(' + M.view[2].toFixed(3) + ')');
        el.svg.setAttribute('class', M.view[2] > 0.42 ? 'mwb-names' : '');
    }

    function fit() {
        var w = el.svg.clientWidth || 700, h = el.svg.clientHeight || 640, r = 0;
        for (var id in nodes)
            r = Math.max(r, Math.abs(nodes[id].x), Math.abs(nodes[id].y));
        M.view = [w / 2, h / 2, Math.min(w, h) / 2 / (r + 60)];
        applyView();
    }

    function zoom(x, y, factor) {
        var s = Math.max(0.12, Math.min(2.5, M.view[2] * factor));
        factor = s / M.view[2];
        M.view = [x - (x - M.view[0]) * factor, y - (y - M.view[1]) * factor, s];
        applyView();
    }

    function bindView() {
        var from = null;

        el.svg.addEventListener('wheel', function(e) {
            var box = el.svg.getBoundingClientRect();
            zoom(e.clientX - box.left, e.clientY - box.top, e.deltaY < 0 ? 1.2 : 1 / 1.2);
            e.preventDefault();
        }, { passive: false });

        el.svg.addEventListener('pointerdown', function(e) {
            from = [e.clientX, e.clientY, M.view[0], M.view[1]];
            dragged = false;
        });
        el.svg.addEventListener('pointermove', function(e) {
            if (!from || !(e.buttons & 1))
                return;
            if (Math.abs(e.clientX - from[0]) + Math.abs(e.clientY - from[1]) > 4)
                dragged = true;
            if (dragged) {
                M.view = [from[2] + e.clientX - from[0], from[3] + e.clientY - from[1], M.view[2]];
                applyView();
            }
        });
    }

    function draw(div) {
        prepare();

        var bar = MWB.add(div, 'div', 'mwb-bar');
        el.points = MWB.add(bar, 'span');

        MWB.add(bar, 'span', 'mwb-label', g_builder.metaSources);
        var opts = [];
        for (var i = 0; i <= g_mw_builder.meta.sources.length; ++i)
            opts.push([i, i]);
        var sel = MWB.select(opts, MWB.build.sources, function(v) {
            MWB.build.sources = parseInt(v, 10);
            paint();
            MWB.changed();
        });
        MWB.tooltip(sel, function() { return g_mw_builder.meta.sources.map(function(s) { return MWB.escape(s[0]); }).join('<br />'); });
        $WH.ae(bar, sel);

        var search = MWB.add(bar, 'input', 'mwb-search');
        search.type = 'text';
        search.placeholder = g_builder.metaSearch;
        search.value = M.search;
        search.oninput = function() {
            M.search = this.value.toLowerCase();
            paint();
        };

        var box = MWB.add(div, 'div', 'mwb-grid'), zooms = MWB.add(box, 'div', 'mwb-zoom');
        MWB.button(zooms, '+', false, '', function() { zoom(el.svg.clientWidth / 2, el.svg.clientHeight / 2, 1.4); });
        MWB.button(zooms, '\u2212', false, '', function() { zoom(el.svg.clientWidth / 2, el.svg.clientHeight / 2, 1 / 1.4); });
        MWB.button(zooms, g_builder.metaFit, false, '', fit);
        MWB.button(zooms, g_builder.reset, false, '', function() {
            MWB.build.meta = {};
            say('');
            paint();
            MWB.changed();
        });

        el.svg  = svg('svg', {}, box);
        el.move = svg('g', {}, el.svg);
        el.say  = MWB.add(box, 'div', 'mwb-say');

        el.edges = g_mw_builder.meta.edges.map(function(e) {
            return { a: e[0], b: e[1], path: svg('path', { d: edgePath(e) }, el.move) };
        });
        el.nodes = svg('g', {}, el.move);
        for (var id in nodes)
            drawNode(nodes[id]);

        MWB.add(div, 'div', 'mwb-note q0', g_builder.metaHelp);

        paint();
        bindView();
        if (M.view)
            applyView();
        else
            fit();
    }

    MWB.tabs.push({
        id: 'meta',
        name: function() { return g_builder.tabMeta; },
        visible: function() { return MWB.isDecided(); },
        draw: draw,

        // what no longer hangs together with a start of the two roles goes
        normalize: function() {
            prepare();
            var held = MWB.build.meta, left = reached(), gone = 0;
            for (var id in held)
                if (!left[id]) {
                    delete held[id];
                    ++gone;
                }
            if (gone)
                MWB.notes.push(MWB.format(g_builder.metaLeft, gone));
        },

        // one bit per node id, six to a letter
        save: function() {
            var bits = [], text = '', id, i;
            for (id in MWB.build.meta)
                bits[Math.floor(id / 6)] = (bits[Math.floor(id / 6)] || 0) | (1 << (id % 6));
            for (i = 0; i < bits.length; ++i)
                text += M.BITS.charAt(bits[i] || 0);

            var r = text ? ['m' + text] : [];
            if (MWB.build.sources != g_mw_builder.meta.sources.length)
                r.push('p' + MWB.build.sources);

            return r;
        },

        load: function(key, text) {
            prepare();
            if (key == 'p')
                MWB.build.sources = MWB.number(text, 0, g_mw_builder.meta.sources.length);
            if (key != 'm')
                return key == 'p';

            for (var i = 0; i < text.length; ++i)
                for (var bit = 0, v = M.BITS.indexOf(text.charAt(i)); v > 0 && bit < 6; ++bit)
                    if ((v & (1 << bit)) && nodes[i * 6 + bit] && nodes[i * 6 + bit].k != M.KIND_START)
                        MWB.build.meta[i * 6 + bit] = 1;

            return true;
        }
    });
})(MWB.meta);
