<x-app-layout>
    <div class="container py-4" style="max-width: 900px;">
        {{-- Flash messages --}}
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">Something went wrong. Please try again.</div>
        @endif

        {{-- Pending banner --}}
        @if($report->status === 'pending')
            <div class="alert alert-warning">
                This report is <strong>pending approval</strong>. It will not appear on the live map until an admin approves it.
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h3 class="mb-1">{{ $report->title }}</h3>
                <div class="text-muted small">
                    Category: {{ $report->category->name }}
                    • Road: {{ $report->road?->name ?? '-' }}
                    • Status:
                    <span class="badge {{ $report->status==='active' ? 'bg-success' : ($report->status==='pending' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                        {{ $report->status }}
                    </span>
                </div>

                {{-- Admin moderation buttons --}}
                @auth
                    @if(auth()->user()->is_admin)
                        <div class="mt-2 d-flex gap-2">
                            @if($report->status === 'pending')
                                <form method="POST" action="{{ route('admin.reports.approve', $report) }}">
                                    @csrf
                                    <button class="btn btn-success btn-sm">Approve</button>
                                </form>
                            @endif

                            @if($report->status !== 'resolved')
                                <form method="POST" action="{{ route('admin.reports.resolve', $report) }}">
                                    @csrf
                                    <button class="btn btn-outline-secondary btn-sm">Mark Resolved</button>
                                </form>
                            @endif
                        </div>
                    @endif
                @endauth
            </div>

            <div class="text-end">
                <span class="badge bg-warning text-dark">{{ $report->severity }}</span>

                <div class="mt-2 d-flex gap-2 justify-content-end">
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.index') }}">Back</a>

                    @if($report->user_id === auth()->id())
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.edit', $report) }}">Edit</a>
                    @endif
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2">Description</h6>
                <p class="mb-3">{{ $report->description ?? 'No description' }}</p>

                <div class="row g-3">
                    <div class="col-md-5">
                        <div class="p-3 border rounded">
                            <div class="mb-2">
                                <span class="text-muted small">Location</span><br>
                                <span class="fw-semibold">Lat:</span> {{ $report->lat }}<br>
                                <span class="fw-semibold">Lng:</span> {{ $report->lng }}
                            </div>

                            {{-- External API validated info --}}
                            @if($report->api_road_name || $report->api_locality)
                                <div class="mt-2 small text-muted">
                                    <div><strong>API Road:</strong> {{ $report->api_road_name ?? '-' }}</div>
                                    <div><strong>API Locality:</strong> {{ $report->api_locality ?? '-' }}</div>
                                </div>
                            @endif

                            @php
                                $confirmCount = $report->confirmations()->count();
                                $confirmed = $report->confirmations()->where('user_id', auth()->id())->exists();
                            @endphp

                            {{-- Confirmations only if report is ACTIVE --}}
                            @if($report->status === 'active')
                                <div class="d-flex align-items-center gap-2 mt-3">
                                    <span class="badge bg-dark">Confirmed: {{ $confirmCount }}</span>

                                    @if(!$confirmed)
                                        <form method="POST" action="{{ route('reports.confirm', $report) }}">
                                            @csrf
                                            <button class="btn btn-success btn-sm">Confirm</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('reports.unconfirm', $report) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm">Unconfirm</button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <div class="text-muted small mt-2">
                                    Confirmations are available only after approval.
                                </div>
                                <div class="mt-2">
                                    <span class="badge bg-dark">Confirmed: {{ $confirmCount }}</span>
                                </div>
                            @endif

                            <div class="text-muted small mt-3">
                                Created {{ $report->created_at->diffForHumans() }}
                            </div>

                            {{-- Delete only owner --}}
                            @if($report->user_id === auth()->id())
                                <form method="POST" action="{{ route('reports.destroy', $report) }}" class="mt-3">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm w-100"
                                            onclick="return confirm('Delete this report?')">
                                        Delete Report
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-7">
                        <div id="showMap" class="rounded shadow-sm" style="height: 350px;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Leaflet Map --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const lat = {{ (float)$report->lat }};
            const lng = {{ (float)$report->lng }};

            const map = L.map('showMap').setView([lat, lng], 15);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            L.marker([lat, lng]).addTo(map)
                .bindPopup(`<strong>{{ addslashes($report->title) }}</strong>`)
                .openPopup();
        });
    </script>
</x-app-layout>
