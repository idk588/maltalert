<x-app-layout>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="mb-0">Pending Reports</h3>
                <small class="text-muted">Only admins can approve reports</small>
            </div>
            <a class="btn btn-outline-secondary" href="{{ route('reports.index') }}">Back to Reports</a>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Title</th>
                            <th>User</th>
                            <th>Category</th>
                            <th>Road</th>
                            <th>Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($reports as $r)
                            <tr>
                                <td class="fw-semibold">{{ $r->title }}</td>
                                <td>{{ $r->user->name }}</td>
                                <td>{{ $r->category->name }}</td>
                                <td>{{ $r->road?->name ?? '-' }}</td>
                                <td class="text-muted small">{{ $r->created_at->diffForHumans() }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.reports.approve', $r) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-success btn-sm">Approve</button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.reports.resolve', $r) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-outline-secondary btn-sm">Resolve</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach

                        @if($reports->count() === 0)
                            <tr>
                                <td colspan="6" class="text-center p-4 text-muted">
                                    No pending reports 🎉
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $reports->links() }}
        </div>
    </div>
</x-app-layout>
