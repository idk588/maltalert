<x-app-layout>
    <div class="container py-4" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Edit Report</h3>
            <a class="btn btn-outline-secondary" href="{{ route('reports.show', $report) }}">Back</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">Please fix the errors below.</div>
        @endif

        <form method="POST" action="{{ route('reports.update', $report) }}" class="card shadow-sm">
            @csrf
            @method('PUT')

            <div class="card-body">
                <div class="mb-2">
                    <label class="form-label">Title</label>
                    <input name="title" value="{{ old('title', $report->title) }}" class="form-control">
                    @error('title') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" @selected(old('category_id', $report->category_id)==$c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Road (optional)</label>
                        <select name="road_id" class="form-select">
                            <option value="">None</option>
                            @foreach($roads as $road)
                                <option value="{{ $road->id }}" @selected(old('road_id', $report->road_id)==$road->id)>{{ $road->name }}</option>
                            @endforeach
                        </select>
                        @error('road_id') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row g-2 mt-1">
                    <div class="col-md-4">
                        <label class="form-label">Severity</label>
                        <select name="severity" class="form-select">
                            <option value="low" @selected(old('severity',$report->severity)=='low')>Low</option>
                            <option value="medium" @selected(old('severity',$report->severity)=='medium')>Medium</option>
                            <option value="high" @selected(old('severity',$report->severity)=='high')>High</option>
                        </select>
                        @error('severity') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" @selected(old('status',$report->status)=='active')>Active</option>
                            <option value="resolved" @selected(old('status',$report->status)=='resolved')>Resolved</option>
                        </select>
                        @error('status') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row g-2 mt-2">
                    <div class="col-md-6">
                        <label class="form-label">Latitude</label>
                        <input id="lat" name="lat" value="{{ old('lat', $report->lat) }}" class="form-control">
                        @error('lat') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Longitude</label>
                        <input id="lng" name="lng" value="{{ old('lng', $report->lng) }}" class="form-control">
                        @error('lng') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mt-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3">{{ old('description', $report->description) }}</textarea>
                    @error('description') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>

                <button class="btn btn-primary mt-3">Save</button>
            </div>
        </form>
    </div>
</x-app-layout>
<x-app-layout>
    <div class="container py-4" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Edit Report</h3>
            <a class="btn btn-outline-secondary" href="{{ route('reports.show', $report) }}">Back</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">Please fix the errors below.</div>
        @endif

        <form method="POST" action="{{ route('reports.update', $report) }}" class="card shadow-sm">
            @csrf
            @method('PUT')

            <div class="card-body">
                <div class="mb-2">
                    <label class="form-label">Title</label>
                    <input name="title" value="{{ old('title', $report->title) }}" class="form-control">
                    @error('title') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" @selected(old('category_id', $report->category_id)==$c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Road (optional)</label>
                        <select name="road_id" class="form-select">
                            <option value="">None</option>
                            @foreach($roads as $road)
                                <option value="{{ $road->id }}" @selected(old('road_id', $report->road_id)==$road->id)>{{ $road->name }}</option>
                            @endforeach
                        </select>
                        @error('road_id') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row g-2 mt-1">
                    <div class="col-md-4">
                        <label class="form-label">Severity</label>
                        <select name="severity" class="form-select">
                            <option value="low" @selected(old('severity',$report->severity)=='low')>Low</option>
                            <option value="medium" @selected(old('severity',$report->severity)=='medium')>Medium</option>
                            <option value="high" @selected(old('severity',$report->severity)=='high')>High</option>
                        </select>
                        @error('severity') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" @selected(old('status',$report->status)=='active')>Active</option>
                            <option value="resolved" @selected(old('status',$report->status)=='resolved')>Resolved</option>
                        </select>
                        @error('status') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row g-2 mt-2">
                    <div class="col-md-6">
                        <label class="form-label">Latitude</label>
                        <input id="lat" name="lat" value="{{ old('lat', $report->lat) }}" class="form-control">
                        @error('lat') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Longitude</label>
                        <input id="lng" name="lng" value="{{ old('lng', $report->lng) }}" class="form-control">
                        @error('lng') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mt-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3">{{ old('description', $report->description) }}</textarea>
                    @error('description') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>

                <button class="btn btn-primary mt-3">Save</button>
            </div>
        </form>
    </div>
</x-app-layout>
