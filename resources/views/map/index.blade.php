<x-app-layout>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="mb-0">MaltAlert Map</h2>
                <small class="text-muted">
                    @auth Logged in: live traffic + best route + risk overlay @else Guest mode: navigation only @endauth
                </small>
            </div>

            <div class="d-flex gap-2">
                @auth
                    <a class="btn btn-primary" href="{{ route('reports.create') }}">Report Issue</a>
                    <a class="btn btn-outline-secondary" href="{{ route('reports.index') }}">Reports</a>
                @else
                    <a class="btn btn-outline-primary" href="{{ route('login') }}">Login</a>
                    <a class="btn btn-primary" href="{{ route('register') }}">Register</a>
                @endauth
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Navigation</h5>
                        <p class="text-muted mb-2">
                            Guests can navigate. Live traffic + best route + risk overlay are for logged-in users.
                        </p>

                        <div class="mb-2">
                            <label class="form-label">Destination Latitude</label>
                            <input id="destLat" class="form-control" placeholder="35.8756">
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Destination Longitude</label>
                            <input id="destLng" class="form-control" placeholder="14.5020">
                        </div>

                        <button id="navBtn" class="btn btn-success w-100">
                            Open Google Maps Navigation
                        </button>

                        @auth
                            <button id="bestRouteBtn" class="btn btn-primary w-100 mt-2">
                                Best Route (Avoid Reports)
                            </button>

                            <button id="toggleHeatBtn" class="btn btn-outline-danger w-100 mt-2">
                                Toggle Risk Overlay
                            </button>

                            <button id="refreshHeatBtn" class="btn btn-outline-secondary w-100 mt-2">
                                Refresh Risk Data
                            </button>

                            <div id="routeInfo" class="alert alert-info mt-3 d-none mb-0"></div>

                            <div class="alert alert-secondary mt-3 mb-0" id="heatLegend">
                                <strong>Risk Overlay</strong><br>
                                Hotter areas = more active reports and confirmations.<br>
                                Tip: confirm real reports to increase accuracy.
                            </div>

                            <hr class="my-3">

                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <h5 class="mb-0">Live Reports</h5>
                                    <span id="nearbyBadge" class="badge bg-dark">All: 0</span>
                                </div>
                                <button id="refreshLiveBtn" class="btn btn-outline-secondary btn-sm">Refresh</button>
                            </div>

                            <div class="mt-2">
                                <button id="useMyLocBtn" class="btn btn-outline-primary btn-sm w-100">
                                    Use My Location (Near Me)
                                </button>
                            </div>

                            <div class="mt-2">
                                <label class="form-label mb-1">Radius: <span id="radiusLabel">3</span> km</label>
                                <input id="radiusKm" type="range" min="1" max="15" value="3" class="form-range">
                                <small class="text-muted">Shows reports within this radius, sorted by distance.</small>
                            </div>

                            <div class="mt-2">
                                <input id="liveSearch" class="form-control" placeholder="Search title/category/locality...">
                            </div>

                            <div class="mt-2">
                                <label class="form-label mb-1">Severity Filter</label>
                                <div class="d-flex gap-2 flex-wrap">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="sevHigh" checked>
                                        <label class="form-check-label" for="sevHigh">High</label>
                                    </div>

                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="sevMedium" checked>
                                        <label class="form-check-label" for="sevMedium">Medium</label>
                                    </div>

                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="sevLow" checked>
                                        <label class="form-check-label" for="sevLow">Low</label>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-2">
                                <label class="form-label mb-1">Trusted Reports</label>

                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="trustedOnly">
                                    <label class="form-check-label" for="trustedOnly">
                                        Show only reports confirmed by at least <span id="minConfLabel">1</span> users
                                    </label>
                                </div>

                                <input id="minConf" type="range" min="1" max="10" value="1" class="form-range mt-1">
                                <small class="text-muted">Higher = more reliable, but fewer reports shown.</small>
                            </div>

                            <div id="liveList" class="mt-2" style="max-height: 280px; overflow:auto;"></div>
                        @else
                            <hr>
                            <div class="alert alert-info mb-0">
                                Login to view live traffic markers, risk overlay and get the best route.
                            </div>
                        @endauth
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div id="map" class="rounded shadow-sm" style="height: 70vh;"></div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            // Leaflet map centered on Malta
            const map = L.map('map').setView([35.8978, 14.5125], 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            let routeLine = null;

            // Guests + users: open navigation in Google Maps
            document.getElementById('navBtn').addEventListener('click', () => {
                const lat = document.getElementById('destLat').value.trim();
                const lng = document.getElementById('destLng').value.trim();
                if (!lat || !lng) return alert('Enter destination lat & lng');

                const url = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(lat + ',' + lng)}`;
                window.open(url, '_blank');
            });

            @auth
            // -------------------------------------------------------------
            // Best Route (avoid reports)
            // -------------------------------------------------------------
            const bestBtn = document.getElementById('bestRouteBtn');
            const routeInfo = document.getElementById('routeInfo');

            function showRouteInfo(text) {
                if (!routeInfo) return;
                routeInfo.textContent = text;
                routeInfo.classList.remove('d-none');
            }

            function hideRouteInfo() {
                if (!routeInfo) return;
                routeInfo.classList.add('d-none');
            }

            if (bestBtn) {
                bestBtn.addEventListener('click', async () => {
                    hideRouteInfo();

                    const destLatStr = document.getElementById('destLat').value.trim();
                    const destLngStr = document.getElementById('destLng').value.trim();
                    if (!destLatStr || !destLngStr) return alert('Enter destination lat & lng');

                    const destLat = Number(destLatStr);
                    const destLng = Number(destLngStr);
                    if (Number.isNaN(destLat) || Number.isNaN(destLng)) return alert('Destination lat/lng must be numbers');

                    if (!navigator.geolocation) return alert('Geolocation not supported in this browser.');

                    bestBtn.disabled = true;
                    bestBtn.textContent = 'Calculating...';

                    navigator.geolocation.getCurrentPosition(async (pos) => {
                        const startLat = pos.coords.latitude;
                        const startLng = pos.coords.longitude;

                        const url = new URL('{{ route("routes.best") }}', window.location.origin);
                        url.searchParams.set('start_lat', startLat);
                        url.searchParams.set('start_lng', startLng);
                        url.searchParams.set('dest_lat', destLat);
                        url.searchParams.set('dest_lng', destLng);

                        try {
                            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                            const data = await res.json();

                            if (!res.ok) {
                                console.error(data);
                                alert(data.message ?? 'Best route failed');
                                return;
                            }

                            const coords = (data.best?.geometry?.coordinates ?? []).map(p => [p[1], p[0]]);
                            if (!coords.length) {
                                alert('No route geometry returned.');
                                return;
                            }

                            if (routeLine) map.removeLayer(routeLine);
                            routeLine = L.polyline(coords).addTo(map);
                            map.fitBounds(routeLine.getBounds(), { padding: [20, 20] });

                            const km = (data.best.distance_m / 1000).toFixed(1);
                            const mins = Math.round(data.best.duration_s / 60);
                            const risk = data.best.risk;

                            showRouteInfo(`Best route loaded ✅  Distance: ${km} km • ETA: ${mins} min • Risk: ${risk}`);
                        } catch (e) {
                            console.error(e);
                            alert('Best route failed (see console).');
                        } finally {
                            bestBtn.disabled = false;
                            bestBtn.textContent = 'Best Route (Avoid Reports)';
                        }
                    }, (err) => {
                        console.error(err);
                        bestBtn.disabled = false;
                        bestBtn.textContent = 'Best Route (Avoid Reports)';
                        alert('Please allow location permission.');
                    }, {
                        enableHighAccuracy: true,
                        timeout: 8000
                    });
                });
            }

            // -------------------------------------------------------------
            // Risk Heatmap Overlay
            // -------------------------------------------------------------
            let heatLayer = null;
            let heatVisible = false;
            let heatLoaded = false;

            const heatBtn = document.getElementById('toggleHeatBtn');
            const refreshHeatBtn = document.getElementById('refreshHeatBtn');

            async function fetchHeatPoints() {
                const res = await fetch('{{ route("reports.heat") }}', { headers: { 'Accept': 'application/json' }});
                if (!res.ok) throw new Error('Heat endpoint failed');
                return await res.json();
            }

            async function loadHeat() {
                const points = await fetchHeatPoints();

                heatLayer = L.heatLayer(points, {
                    radius: 28,
                    blur: 20,
                    maxZoom: 17,
                });

                heatLoaded = true;
            }

            async function refreshHeat() {
                const points = await fetchHeatPoints();

                if (!heatLayer) {
                    heatLayer = L.heatLayer(points, { radius: 28, blur: 20, maxZoom: 17 });
                    heatLoaded = true;
                } else {
                    heatLayer.setLatLngs(points);
                }
            }

            function showHeat() {
                if (!heatLayer) return;
                heatLayer.addTo(map);
                heatVisible = true;
            }

            function hideHeat() {
                if (!heatLayer) return;
                map.removeLayer(heatLayer);
                heatVisible = false;
            }

            if (heatBtn) {
                heatBtn.addEventListener('click', async () => {
                    try {
                        if (!heatLoaded) await loadHeat();

                        if (heatVisible) {
                            hideHeat();
                            heatBtn.textContent = 'Toggle Risk Overlay';
                            heatBtn.classList.remove('btn-danger');
                            heatBtn.classList.add('btn-outline-danger');
                        } else {
                            showHeat();
                            heatBtn.textContent = 'Hide Risk Overlay';
                            heatBtn.classList.remove('btn-outline-danger');
                            heatBtn.classList.add('btn-danger');
                        }
                    } catch (e) {
                        console.error(e);
                        alert('Risk overlay failed to load (see console).');
                    }
                });
            }

            if (refreshHeatBtn) {
                refreshHeatBtn.addEventListener('click', async () => {
                    try {
                        await refreshHeat();
                        if (!heatVisible) {
                            showHeat();
                            heatBtn.textContent = 'Hide Risk Overlay';
                            heatBtn.classList.remove('btn-outline-danger');
                            heatBtn.classList.add('btn-danger');
                        }
                    } catch (e) {
                        console.error(e);
                        alert('Failed to refresh risk overlay.');
                    }
                });
            }

            setInterval(async () => {
                try {
                    if (heatVisible) {
                        await refreshHeat();
                    }
                } catch (e) {
                    console.error(e);
                }
            }, 30000);

            // -------------------------------------------------------------
            // Live markers + "near me" panel
            // -------------------------------------------------------------
            let liveMarkers = new Map(); // reportId -> marker
            let myPos = null;            // {lat,lng}

            const liveListEl = document.getElementById('liveList');
            const refreshLiveBtn = document.getElementById('refreshLiveBtn');
            const useMyLocBtn = document.getElementById('useMyLocBtn');
            const radiusKmEl = document.getElementById('radiusKm');
            const radiusLabelEl = document.getElementById('radiusLabel');
            const liveSearchEl = document.getElementById('liveSearch');

            const nearbyBadgeEl = document.getElementById('nearbyBadge');
            const sevHighEl = document.getElementById('sevHigh');
            const sevMediumEl = document.getElementById('sevMedium');
            const sevLowEl = document.getElementById('sevLow');

            const trustedOnlyEl = document.getElementById('trustedOnly');
            const minConfEl = document.getElementById('minConf');
            const minConfLabelEl = document.getElementById('minConfLabel');

            function haversineKm(lat1, lon1, lat2, lon2) {
                const R = 6371;
                const dLat = (lat2 - lat1) * Math.PI / 180;
                const dLon = (lon2 - lon1) * Math.PI / 180;
                const a =
                    Math.sin(dLat/2) * Math.sin(dLat/2) +
                    Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                    Math.sin(dLon/2) * Math.sin(dLon/2);
                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
                return R * c;
            }

            function escapeHtml(str) {
                return (str ?? '').toString()
                    .replaceAll('&','&amp;')
                    .replaceAll('<','&lt;')
                    .replaceAll('>','&gt;')
                    .replaceAll('"','&quot;')
                    .replaceAll("'","&#039;");
            }

            function severityAllowed(sev) {
                const allowHigh = sevHighEl?.checked ?? true;
                const allowMed  = sevMediumEl?.checked ?? true;
                const allowLow  = sevLowEl?.checked ?? true;

                if (sev === 'high') return allowHigh;
                if (sev === 'medium') return allowMed;
                return allowLow;
            }

            function trustAllowed(confirmations) {
                const trustedOnly = trustedOnlyEl?.checked ?? false;
                const minConf = Number(minConfEl?.value ?? 1);

                if (!trustedOnly) return true;
                return Number(confirmations ?? 0) >= minConf;
            }

            async function fetchLiveReports() {
                const res = await fetch('{{ route("reports.live") }}', { headers: { 'Accept': 'application/json' }});
                if (!res.ok) throw new Error('Live endpoint failed');
                return await res.json();
            }

            function renderLiveList(reports) {
                if (!liveListEl) return;

                const radiusKm = Number(radiusKmEl?.value ?? 3);
                const q = (liveSearchEl?.value ?? '').trim().toLowerCase();

                let filtered = reports;

                if (myPos) {
                    filtered = filtered
                        .map(r => ({ ...r, _dist: haversineKm(myPos.lat, myPos.lng, r.lat, r.lng) }))
                        .filter(r => r._dist <= radiusKm)
                        .sort((a,b) => a._dist - b._dist);
                }

                if (q.length) {
                    filtered = filtered.filter(r => {
                        const hay = `${r.title} ${r.category} ${r.locality ?? ''} ${r.api_road_name ?? ''}`.toLowerCase();
                        return hay.includes(q);
                    });
                }

                filtered = filtered
                    .filter(r => severityAllowed(r.severity))
                    .filter(r => trustAllowed(r.confirmations));

                if (nearbyBadgeEl) {
                    if (myPos) {
                        nearbyBadgeEl.textContent = `Nearby: ${filtered.length}`;
                    } else {
                        nearbyBadgeEl.textContent = `All: ${filtered.length}`;
                    }
                }

                if (filtered.length === 0) {
                    liveListEl.innerHTML = `<div class="text-muted small p-2">No reports found (try increasing radius, changing filters, or clearing search).</div>`;
                    return;
                }

                liveListEl.innerHTML = filtered.map(r => {
                    const distText = myPos ? `<span class="badge bg-dark">${r._dist.toFixed(2)} km</span>` : '';
                    const sevClass = r.severity === 'high' ? 'bg-danger'
                                  : r.severity === 'medium' ? 'bg-warning text-dark'
                                  : 'bg-success';

                    const locality = r.locality ? ` • ${escapeHtml(r.locality)}` : '';
                    return `
                        <div class="card mb-2 shadow-sm" style="cursor:pointer" data-report-id="${r.id}">
                            <div class="card-body p-2">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="me-2">
                                        <div class="fw-semibold">${escapeHtml(r.title)}</div>
                                        <div class="text-muted small">${escapeHtml(r.category)}${locality}</div>
                                    </div>
                                    <div class="text-end">
                                        <div class="d-flex gap-1 justify-content-end">
                                            <span class="badge ${sevClass}">${escapeHtml(r.severity)}</span>
                                            ${distText}
                                        </div>
                                        <div class="text-muted small mt-1">👍 ${r.confirmations}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');

                liveListEl.querySelectorAll('[data-report-id]').forEach(card => {
                    card.addEventListener('click', () => {
                        const id = Number(card.getAttribute('data-report-id'));
                        const marker = liveMarkers.get(id);
                        if (marker) {
                            map.setView(marker.getLatLng(), 16);
                            marker.openPopup();
                        }
                    });
                });
            }

            function upsertMarkers(reports) {
                const ids = new Set(reports.map(r => r.id));
                for (const [id, marker] of liveMarkers.entries()) {
                    if (!ids.has(id)) {
                        map.removeLayer(marker);
                        liveMarkers.delete(id);
                    }
                }

                reports.forEach(r => {
                    const popup = `
                        <strong>${escapeHtml(r.title)}</strong><br>
                        <span class="badge bg-secondary">${escapeHtml(r.category)}</span>
                        <span class="badge bg-dark">👍 ${r.confirmations}</span>
                        <span class="badge ${r.severity === 'high' ? 'bg-danger' : (r.severity === 'medium' ? 'bg-warning text-dark' : 'bg-success')}">
                            ${escapeHtml(r.severity)}
                        </span><br>
                        <small>Status: ${escapeHtml(r.status)}</small><br>
                        <a href="/reports/${escapeHtml(r.slug)}">View report</a>
                    `;

                    if (!liveMarkers.has(r.id)) {
                        const m = L.marker([r.lat, r.lng]).addTo(map).bindPopup(popup);
                        liveMarkers.set(r.id, m);
                    } else {
                        liveMarkers.get(r.id).setPopupContent(popup);
                    }
                });
            }

            async function refreshLive() {
                const reports = await fetchLiveReports();

                // Build filtered set for markers (matches user filters)
                const radiusKm = Number(radiusKmEl?.value ?? 3);
                const q = (liveSearchEl?.value ?? '').trim().toLowerCase();

                let visible = reports;

                if (myPos) {
                    visible = visible
                        .map(r => ({ ...r, _dist: haversineKm(myPos.lat, myPos.lng, r.lat, r.lng) }))
                        .filter(r => r._dist <= radiusKm)
                        .sort((a,b) => a._dist - b._dist);
                }

                if (q.length) {
                    visible = visible.filter(r => {
                        const hay = `${r.title} ${r.category} ${r.locality ?? ''} ${r.api_road_name ?? ''}`.toLowerCase();
                        return hay.includes(q);
                    });
                }

                visible = visible
                    .filter(r => severityAllowed(r.severity))
                    .filter(r => trustAllowed(r.confirmations));

                // Markers match filtered results
                upsertMarkers(visible);

                // List/badge are based on same filtering logic inside renderLiveList
                renderLiveList(reports);

                if (heatVisible) {
                    try { await refreshHeat(); } catch(e) { console.error(e); }
                }
            }

            if (radiusKmEl && radiusLabelEl) {
                radiusLabelEl.textContent = radiusKmEl.value;
                radiusKmEl.addEventListener('input', () => {
                    radiusLabelEl.textContent = radiusKmEl.value;
                    refreshLive().catch(console.error);
                });
            }

            if (liveSearchEl) {
                liveSearchEl.addEventListener('input', () => {
                    refreshLive().catch(console.error);
                });
            }

            [sevHighEl, sevMediumEl, sevLowEl].forEach(el => {
                if (!el) return;
                el.addEventListener('change', () => refreshLive().catch(console.error));
            });

            if (minConfEl && minConfLabelEl) {
                minConfLabelEl.textContent = minConfEl.value;
                minConfEl.addEventListener('input', () => {
                    minConfLabelEl.textContent = minConfEl.value;
                    refreshLive().catch(console.error);
                });
            }

            if (trustedOnlyEl) {
                trustedOnlyEl.addEventListener('change', () => refreshLive().catch(console.error));
            }

            if (refreshLiveBtn) {
                refreshLiveBtn.addEventListener('click', () => {
                    refreshLive().catch(e => {
                        console.error(e);
                        alert('Failed to refresh live reports.');
                    });
                });
            }

            if (useMyLocBtn) {
                useMyLocBtn.addEventListener('click', () => {
                    if (!navigator.geolocation) return alert('Geolocation not supported.');

                    useMyLocBtn.disabled = true;
                    useMyLocBtn.textContent = 'Getting location...';

                    navigator.geolocation.getCurrentPosition((pos) => {
                        myPos = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                        map.setView([myPos.lat, myPos.lng], 14);

                        L.circleMarker([myPos.lat, myPos.lng], { radius: 6 }).addTo(map).bindPopup('You are here');

                        refreshLive().catch(console.error);

                        useMyLocBtn.disabled = false;
                        useMyLocBtn.textContent = 'Use My Location (Near Me)';
                    }, (err) => {
                        console.error(err);
                        useMyLocBtn.disabled = false;
                        useMyLocBtn.textContent = 'Use My Location (Near Me)';
                        alert('Please allow location permission.');
                    }, { enableHighAccuracy: true, timeout: 8000 });
                });
            }

            // Initial load + auto refresh every 30s
            refreshLive().catch(console.error);
            setInterval(() => refreshLive().catch(console.error), 30000);

            @endauth
        });
    </script>
</x-app-layout>
