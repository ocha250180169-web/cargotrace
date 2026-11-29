(() => {
    let routeGradientIndex = 0;

    const validPoint = point =>
        point
        && point.lat !== null
        && point.lat !== undefined
        && point.lng !== null
        && point.lng !== undefined
        && Number.isFinite(Number(point.lat))
        && Number.isFinite(Number(point.lng));

    const cleanStatus = status => String(status || '').toLowerCase().replace(/[^a-z0-9_]/g, '');

    function markerIcon(kind) {
        if (kind === 'current') {
            return L.divIcon({
                className: 'cargo-map-icon',
                html: '<span class="cargo-map-marker current"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 13h18l-2.2 5H6.1L3 13Z"/><path d="M6 9h4v4H6zm5-3h4v7h-4zm5 3h3v4h-3z"/><path d="M2 21c2-.8 4-.8 6 0s4 .8 6 0 4-.8 6 0 3 .8 4 0"/></svg></span>',
                iconSize: [42, 42],
                iconAnchor: [21, 21],
                popupAnchor: [0, -20]
            });
        }

        if (kind === 'tracking') {
            return L.divIcon({
                className: 'cargo-map-icon',
                html: '<span class="cargo-map-marker tracking"></span>',
                iconSize: [16, 16],
                iconAnchor: [8, 8],
                popupAnchor: [0, -8]
            });
        }

        const color = kind === 'origin' ? 'origin' : 'destination';

        return L.divIcon({
            className: 'cargo-map-icon',
            html: `<span class="cargo-map-marker pin ${color}"><svg viewBox="0 0 24 30" aria-hidden="true"><path d="M12 1.5a10 10 0 0 0-10 10c0 7.1 10 17 10 17s10-9.9 10-17a10 10 0 0 0-10-10Z"/><circle cx="12" cy="11.5" r="3.1"/></svg></span>`,
            iconSize: [34, 42],
            iconAnchor: [17, 39],
            popupAnchor: [0, -36]
        });
    }

    function popupContent(shipment, point, fallbackStatus) {
        const container = document.createElement('div');
        container.className = 'map-popup';

        const title = document.createElement('strong');
        title.textContent = shipment.shipment_number || 'Shipment';
        container.append(title);

        const status = document.createElement('span');
        status.className = `map-popup-status status ${cleanStatus(point.status || fallbackStatus)}`;
        status.textContent = String(point.status || fallbackStatus || 'Shipment update').replaceAll('_', ' ');
        container.append(status);

        if (point.name) {
            const location = document.createElement('small');
            location.textContent = point.name;
            container.append(location);
        }
        if (point.time) {
            const time = document.createElement('time');
            time.dateTime = point.time;
            time.textContent = new Date(point.time).toLocaleString();
            container.append(time);
        }

        return container;
    }

    function addMarker(layer, shipment, point, kind) {
        if (!validPoint(point)) return;
        L.marker([Number(point.lat), Number(point.lng)], { icon: markerIcon(kind) })
            .bindPopup(popupContent(shipment, point, shipment.status))
            .addTo(layer);
    }

    function addGradientRoute(map, layer, coordinates, options) {
        const line = L.polyline(coordinates, {
            ...options,
            renderer: L.svg(),
            color: '#14b8a6'
        }).addTo(layer);
        const path = line.getElement();
        const svg = path && path.ownerSVGElement;
        if (!path || !svg) return line;

        const gradientId = `cargotrace-route-gradient-${++routeGradientIndex}`;
        const gradient = document.createElementNS(svg.namespaceURI, 'linearGradient');
        gradient.id = gradientId;
        gradient.setAttribute('gradientUnits', 'userSpaceOnUse');
        gradient.innerHTML = '<stop offset="0%" stop-color="#14b8a6"></stop><stop offset="100%" stop-color="#f97316"></stop>';
        const defs = document.createElementNS(svg.namespaceURI, 'defs');
        defs.append(gradient);
        svg.insertBefore(defs, svg.firstChild);

        const applyGradient = () => {
            if (!path.isConnected) return;
            const bounds = path.getBBox();
            gradient.setAttribute('x1', String(bounds.x));
            gradient.setAttribute('y1', String(bounds.y + bounds.height));
            gradient.setAttribute('x2', String(bounds.x + bounds.width));
            gradient.setAttribute('y2', String(bounds.y));
            path.setAttribute('stroke', `url(#${gradientId})`);
        };

        applyGradient();
        map.on('zoomend viewreset', applyGradient);
        line.on('remove', () => map.off('zoomend viewreset', applyGradient));

        return line;
    }

    function renderShipment(map, shipment, layer = map, fit = true) {
        if (!shipment) return [];
        const origin = shipment.origin;
        const destination = shipment.destination;
        const trackingPoints = Array.isArray(shipment.tracking_points) ? shipment.tracking_points.filter(validPoint) : [];
        const current = validPoint(shipment.current) ? shipment.current : trackingPoints[trackingPoints.length - 1] || null;
        const visitedPoints = [origin, ...trackingPoints.filter(point =>
            !current || Number(point.lat) !== Number(current.lat) || Number(point.lng) !== Number(current.lng)
        ), current].filter(validPoint);
        const bounds = [];
        const coordinates = visitedPoints.map(point => [Number(point.lat), Number(point.lng)]);
        coordinates.forEach(point => bounds.push(point));

        if (current && coordinates.length > 1) {
            addGradientRoute(map, layer, coordinates, { weight: 4, opacity: .94, lineCap: 'round' });
        }
        const routeStart = visitedPoints[visitedPoints.length - 1] || origin;
        if (validPoint(routeStart) && validPoint(destination)
            && (Number(routeStart.lat) !== Number(destination.lat) || Number(routeStart.lng) !== Number(destination.lng))) {
            const remaining = [[Number(routeStart.lat), Number(routeStart.lng)], [Number(destination.lat), Number(destination.lng)]];
            addGradientRoute(map, layer, remaining, { weight: 3, opacity: .8, dashArray: '7 8', lineCap: 'round' });
            bounds.push(remaining[1]);
        }

        addMarker(layer, shipment, origin, 'origin');
        trackingPoints.forEach(point => {
            if (current && Number(point.lat) === Number(current.lat) && Number(point.lng) === Number(current.lng)) return;
            addMarker(layer, shipment, point, 'tracking');
        });
        if (current) addMarker(layer, shipment, current, 'current');
        addMarker(layer, shipment, destination, 'destination');

        if (validPoint(origin)) bounds.push([Number(origin.lat), Number(origin.lng)]);
        if (validPoint(destination)) bounds.push([Number(destination.lat), Number(destination.lng)]);
        if (fit && bounds.length > 1) map.fitBounds(bounds, { padding: [34, 34], maxZoom: 6 });
        else if (fit && bounds.length === 1) map.setView(bounds[0], 5);

        return bounds;
    }

    function renderShipments(map, shipments, layer, fit = true) {
        layer.clearLayers();
        const bounds = [];
        shipments.forEach(shipment => bounds.push(...renderShipment(map, shipment, layer, false)));
        if (fit && bounds.length > 1) map.fitBounds(bounds, { padding: [24, 24], maxZoom: 4 });
        else if (fit && bounds.length === 1) map.setView(bounds[0], 3);
        return bounds;
    }

    window.CargoTraceMap = Object.freeze({ renderShipment, renderShipments });
})();
