// Admin reports: hover crosshair + tooltip for the server-rendered SVG charts.
//
// The SVG already shows the shape of the data and every number is repeated in the
// table beside the chart, so this layer only adds detail on demand — nothing here
// is required to read a report. Series names come from the Google APIs, so they go
// into the DOM with textContent, never innerHTML.
(function () {
    var charts = document.querySelectorAll('figure.viz[data-viz]');
    if (!charts.length) return;

    var SVG_NS = 'http://www.w3.org/2000/svg';

    charts.forEach(function (figure) {
        var data;
        try {
            data = JSON.parse(figure.getAttribute('data-viz'));
        } catch (e) {
            return;
        }
        var svg = figure.querySelector('.viz-svg');
        var crosshair = figure.querySelector('.viz-crosshair');
        var dots = figure.querySelector('.viz-dots');
        var tooltip = figure.querySelector('.viz-tooltip');
        var hit = figure.querySelector('.viz-hit');
        if (!svg || !crosshair || !dots || !tooltip || !hit) return;

        var geo = data.geometry;
        var active = -1;

        // Pointer position (client px) → nearest data index.
        function indexAt(clientX) {
            var box = svg.getBoundingClientRect();
            if (!box.width) return 0;
            var viewX = (clientX - box.left) / box.width * geo.viewWidth;
            if (geo.count < 2) return 0;
            var ratio = (viewX - geo.padLeft) / geo.plotWidth;
            var i = Math.round(ratio * (geo.count - 1));
            return Math.max(0, Math.min(geo.count - 1, i));
        }

        function show(i) {
            if (i === active) return;
            active = i;

            var x = geo.padLeft + (geo.count > 1 ? i / (geo.count - 1) * geo.plotWidth : geo.plotWidth / 2);
            crosshair.setAttribute('x1', x);
            crosshair.setAttribute('x2', x);
            crosshair.setAttribute('opacity', '1');

            // Marker on each series, with the 2px surface ring so it stays readable.
            while (dots.firstChild) dots.removeChild(dots.firstChild);
            data.series.forEach(function (s) {
                var point = s.points[i];
                if (!point) return;
                var dot = document.createElementNS(SVG_NS, 'circle');
                dot.setAttribute('cx', point[0]);
                dot.setAttribute('cy', point[1]);
                dot.setAttribute('r', '4.5');
                dot.setAttribute('fill', s.color);
                dot.setAttribute('stroke', '#f8f5f2');
                dot.setAttribute('stroke-width', '2');
                dots.appendChild(dot);
            });

            // One tooltip listing every series at this x. Value leads, name follows.
            while (tooltip.firstChild) tooltip.removeChild(tooltip.firstChild);
            var head = document.createElement('p');
            head.className = 'viz-tooltip-date';
            head.textContent = data.labels[i] || '';
            tooltip.appendChild(head);

            var list = document.createElement('ul');
            data.series.forEach(function (s) {
                var row = document.createElement('li');
                var key = document.createElement('span');
                key.className = 'viz-tooltip-key';
                key.style.background = s.color;
                var value = document.createElement('strong');
                value.textContent = s.values[i];
                var name = document.createElement('span');
                name.className = 'viz-tooltip-name';
                name.textContent = s.name;
                row.appendChild(key);
                row.appendChild(value);
                row.appendChild(name);
                list.appendChild(row);
            });
            tooltip.appendChild(list);
            tooltip.hidden = false;

            // Keep the tooltip inside the figure, flipping sides near the right edge.
            var box = svg.getBoundingClientRect();
            var figureBox = figure.getBoundingClientRect();
            var pixelX = box.left - figureBox.left + x / geo.viewWidth * box.width;
            var width = tooltip.offsetWidth;
            var left = pixelX + 14;
            if (left + width > figureBox.width - 4) left = pixelX - width - 14;
            tooltip.style.left = Math.max(4, left) + 'px';
        }

        function hide() {
            active = -1;
            crosshair.setAttribute('opacity', '0');
            while (dots.firstChild) dots.removeChild(dots.firstChild);
            tooltip.hidden = true;
        }

        hit.addEventListener('pointermove', function (e) { show(indexAt(e.clientX)); });
        hit.addEventListener('pointerdown', function (e) { show(indexAt(e.clientX)); });
        figure.addEventListener('pointerleave', hide);

        // Keyboard: focus the chart, then walk the series with the arrow keys.
        figure.setAttribute('tabindex', '0');
        figure.addEventListener('focus', function () { if (active < 0) show(geo.count - 1); });
        figure.addEventListener('blur', hide);
        figure.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                e.preventDefault();
                var next = (active < 0 ? geo.count - 1 : active) + (e.key === 'ArrowRight' ? 1 : -1);
                show(Math.max(0, Math.min(geo.count - 1, next)));
            } else if (e.key === 'Escape') {
                hide();
            }
        });
    });
})();
