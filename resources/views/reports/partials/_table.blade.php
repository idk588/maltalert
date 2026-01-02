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
                        <th>Confirmed</th>
                        <th class="text-end">Created</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reports as $r)
                        <tr style="cursor:pointer" onclick="window.location='{{ route('reports.show', $r) }}'">
                            <td class="fw-semibold">{{ $r->title }}</td>
                            <td>{{ $r->category->name }}</td>
                            <td>{{ $r->road?->name ?? '-' }}</td>
                            <td><span class="badge bg-warning text-dark">{{ $r->severity }}</span></td>
                            <td>
                                <span class="badge {{ $r->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $r->status }}
                                </span>
                            </td>
                            <td>{{ $r->confirmations_count ?? 0 }}</td>
                            <td class="text-end text-muted small">{{ $r->created_at->diffForHumans() }}</td>
                        </tr>
                    @endforeach

                    @if($reports->count() === 0)
                        <tr>
                            <td colspan="7" class="text-center p-4 text-muted">
                                No reports match your filters.
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
