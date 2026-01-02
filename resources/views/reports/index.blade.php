<x-app-layout>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="mb-0">Reports</h3>
                <small class="text-muted">Filter + sort with SEO-friendly slugs on each report</small>
            </div>
            <a class="btn btn-primary" href="{{ route('reports.create') }}">New Report</a>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @include('reports.partials._filters')

        @include('reports.partials._table')

        <div class="mt-3">
            {{ $reports->appends(request()->query())->links() }}
        </div>
    </div>
</x-app-layout>

