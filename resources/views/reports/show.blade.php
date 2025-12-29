<x-app-layout>
    <div class="container py-4" style="max-width: 900px;">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h3 class="mb-1">{{ $report->title }}</h3>
                <div class="text-muted small">
                    Category: {{ $report->category->name }} •
                    Road: {{ $report->road?->name ?? '-' }} •
                    Status: <span class="badge {{ $report->status==='active' ? 'bg-success' : 'bg-secondary' }}">{{ $report->status }}</span>
                </div>
            </div>

            <div class="text-end">
                <span class="badge bg-warning text-dark">{{ $report->severity }}</span>
                <div class="mt-2">
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.index') }}">Back</a>
                    @if($report->user_id === auth()->id())
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.edit', $report) }}">Edit</a>
                    @endif
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <p class="mb-3">{{ $report->description ?? 'No description' }}</p>

                <div id="showMap" class="rounded shadow-sm" style="height: 350px;"></div>

                <div class="mt-3 d-flex justify-content-between align-items-center">
                    <div class="text-muted small">
                        Created {{ $report->created_at->diffForHumans() }}
                    </div>

                    @if($report->user_id === auth()->id())
                        <form method="POST" action="{{ route('reports.destroy', $report) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm"
                                    onclick="return confirm('Delete this report?')">
                                Delete
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const lat = {{ (float)$report->lat }};
            const lng = {{ (float)$report->lng }};

            const map = L.map('showMap').setView([lat, lng], 15);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);

            L.marker([lat, lng]).addTo(map)
                .bindPopup(`<strong>{{ addslashes($report->title) }}</strong>`)
                .openPopup();
        });
    </script>
</x-app-layout>
