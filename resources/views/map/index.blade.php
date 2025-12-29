<x-app-layout>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="mb-0">MaltAlert Map</h2>
                <small class="text-muted">
                    @auth Logged in: traffic reports enabled ✅ @else Guest mode: navigation only @endauth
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
                        <p class="text-muted mb-2">Guests can navigate. Live traffic is for logged-in users.</p>

                        <div class="mb-2">
                            <label class="form-label">Destination Latitude</label>
                            <input id="destLat" class="form-control" placeholder="35.8756">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Destination Longitude</label>
                            <input id="destLng" class="form-control" placeholder="14.5020">
                        </div>

                        <button id="navBtn" class="btn btn-success w-100">Open Google Maps Navigation</button>

                        @guest
                            <hr>
                            <div class="alert alert-info mb-0">
                                Login to view traffic reports and submit your own.
                            </div>
                        @endguest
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
            // Map centered on Malta
            const map = L.map('map').setView([35.8978, 14.5125], 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            // Navigation (guests allowed)
            document.getElementById('navBtn').addEventListener('click', () => {
                const lat = document.getElementById('destLat').value.trim();
                const lng = document.getElementById('destLng').value.trim();
                if (!lat || !lng) return alert('Enter destination lat & lng');
                const url = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(lat + ',' + lng)}`;
                window.open(url, '_blank');
            });

            @auth
            // Logged-in users: load live report markers
            try {
                const res = await fetch('{{ route("reports.live") }}', { headers: { 'Accept': 'application/json' }});
                if (!res.ok) throw new Error('Live endpoint failed');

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
            @endauth
        });
    </script>
</x-app-layout>
