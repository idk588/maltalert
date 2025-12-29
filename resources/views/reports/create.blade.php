<x-app-layout>
    <div class="container py-4" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Create Report</h3>
            <a class="btn btn-outline-secondary" href="{{ route('reports.index') }}">Back</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">Please fix the errors below.</div>
        @endif

        <form method="POST" action="{{ route('reports.store') }}" class="card shadow-sm">
            @csrf

            <div class="card-body">
                <div class="mb-2">
                    <label class="form-label">Title</label>
                    <input name="title" value="{{ old('title') }}" class="form-control" placeholder="e.g. Traffic jam near Marsa flyover">
                    @error('title') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">Select...</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" @selected(old('category_id')==$c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Road (optional)</label>
                        <select name="road_id" class="form-select">
                            <option value="">Select...</option>
                            @foreach($roads as $road)
                                <option value="{{ $road->id }}" @selected(old('road_id')==$road->id)>{{ $road->name }}</option>
                            @endforeach
                        </select>
                        @error('road_id') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row g-2 mt-1">
                    <div class="col-md-6">
                        <label class="form-label">Severity</label>
                        <select name="severity" class="form-select">
                            <option value="low" @selected(old('severity')=='low')>Low</option>
                            <option value="medium" @selected(old('severity')=='medium')>Medium</option>
                            <option value="high" @selected(old('severity')=='high')>High</option>
                        </select>
                        @error('severity') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                <hr class="my-3">

                <div class="alert alert-info">
                    Tip: Use the map below to pick the location. Click the map and it fills Latitude/Longitude.
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Latitude</label>
                        <input id="lat" name="lat" value="{{ old('lat') }}" class="form-control" placeholder="35.8756">
                        @error('lat') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Longitude</label>
                        <input id="lng" name="lng" value="{{ old('lng') }}" class="form-control" placeholder="14.5020">
                        @error('lng') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mt-2">
                    <div id="pickMap" class="rounded shadow-sm" style="height: 350px;"></div>
                </div>

                <div class="mt-3">
                    <label class="form-label">Description (optional)</label>
                    <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
                    @error('description') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>

                <button class="btn btn-primary mt-3">Submit Report</button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const map = L.map('pickMap').setView([35.8978, 14.5125], 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);

            let marker = null;

            function setMarker(lat, lng) {
                document.getElementById('lat').value = lat.toFixed(6);
                document.getElementById('lng').value = lng.toFixed(6);

                if (marker) map.removeLayer(marker);
                marker = L.marker([lat, lng]).addTo(map);
            }

            map.on('click', (e) => {
                setMarker(e.latlng.lat, e.latlng.lng);
            });

            // If old values exist, show marker
            const oldLat = parseFloat(document.getElementById('lat').value);
            const oldLng = parseFloat(document.getElementById('lng').value);
            if (!isNaN(oldLat) && !isNaN(oldLng)) setMarker(oldLat, oldLng);
        });
    </script>
</x-app-layout>
