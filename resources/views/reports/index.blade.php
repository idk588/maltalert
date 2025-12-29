<x-app-layout>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="mb-0">Reports</h3>
                <small class="text-muted">Active and resolved reports</small>
            </div>
            <a class="btn btn-primary" href="{{ route('reports.create') }}">New Report</a>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Road</th>
                                <th>Severity</th>
                                <th>Status</th>
                                <th class="text-end">Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reports as $r)
                                <tr style="cursor:pointer" onclick="window.location='{{ route('reports.show', $r) }}'">
                                    <td class="fw-semibold">{{ $r->title }}</td>
                                    <td>{{ $r->category->name }}</td>
                                    <td>{{ $r->road?->name ?? '-' }}</td>
                                    <td>
                                        <span class="badge bg-warning text-dark">{{ $r->severity }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $r->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $r->status }}
                                        </span>
                                    </td>
                                    <td class="text-end text-muted small">{{ $r->created_at->diffForHumans() }}</td>
                                </tr>
                            @endforeach

                            @if($reports->count() === 0)
                                <tr>
                                    <td colspan="6" class="text-center p-4 text-muted">
                                        No reports yet. Create one.
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-3">
            {{ $reports->links() }}
        </div>
    </div>
</x-app-layout>
