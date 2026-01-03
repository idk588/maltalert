<x-app-layout>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="mb-0">MaltAlert Map</h2>
                <small class="text-muted">
                    @auth Logged in: traffic reports enabled @else Guest mode: navigation only @endauth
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
                            Guests can navigate. Live traffic + best route are for logged-in users.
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

                            <div id="routeInfo" class="alert alert-info mt-3 d-none mb-0"></div>
                        @else
                            <hr>
                            <div class="alert alert-info mb-0">
                                Login to view live traffic markers and get the best route.
                            </div>
                        @endauth

                        @auth
                            <button id="toggleHeatBtn" class="btn btn-outline-danger w-100 mt-2">
                                Toggle Risk Overlay
                            </button>
                        @endauth

                        @auth
                            <button id="refreshHeatBtn" class="btn btn-outline-secondary w-100 mt-2">
                                Refresh Risk Data
                            </button>

                            <div class="alert alert-secondary mt-3 mb-0" id="heatLegend">
                                <strong>Risk Overlay</strong><br>
                                Hotter areas = more active reports and confirmations.<br>
                                Tip: confirm real reports to increase accuracy.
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
            let heatLayer = null;
            let heatVisible = false;
            let heatLoaded = false;


            // Guests + users: open navigation in Google Maps
            document.getElementById('navBtn').addEventListener('click', () => {
                const lat = document.getElementById('destLat').value.trim();
                const lng = document.getElementById('destLng').value.trim();
                if (!lat || !lng) return alert('Enter destination lat & lng');

                const url = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(lat + ',' + lng)}`;
                window.open(url, '_blank');
            });

            @auth
            // Logged-in: load live markers
            try {
                const res = await fetch('{{ route("reports.live") }}', {
                    headers: { 'Accept': 'application/json' }
                });

                if (!res.ok) throw new Error('Failed to load live reports');

                const reports = await res.json();

                reports.forEach(r => {
                    const popup = `
                        <strong>${r.title}</strong><br>
                        <span class="badge bg-secondary">${r.category}</span>
                        <span class="badge bg-warning text-dark">${r.severity}</span><br>
                        <small>Status: ${r.status}</small><br>
                        <a href="/reports/${r.slug}">View report</a>
                    `;
                    L.marker([r.lat, r.lng]).addTo(map).bindPopup(popup);
                });
            } catch (e) {
                console.error(e);
            }

            // Logged-in: best route (avoid reports)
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

                        // Build URL to auth-only endpoint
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

                            // Expect: data.best.geometry.coordinates = [ [lng,lat], ... ] (GeoJSON)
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

                            showRouteInfo(`Best route loaded. Distance: ${km} km • ETA: ${mins} min • Risk: ${risk}`);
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

            setInterval(async () => {
                try {
                    if (heatVisible) {
                        await refreshHeat();
                    }
                } catch (e) {
                    console.error(e);
                }
            }, 30000);

            @endauth

            // Heatmap toggle (auth only)
            const heatBtn = document.getElementById('toggleHeatBtn');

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

            const refreshHeatBtn = document.getElementById('refreshHeatBtn');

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


        });
    </script>
</x-app-layout>
