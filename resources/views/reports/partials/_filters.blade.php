<form method="GET" action="{{ route('reports.index') }}" class="card shadow-sm mb-3">
    <div class="card-body">
        <div class="row g-2">
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Any</option>
                    <option value="active" @selected(request('status')==='active')>Active</option>
                    <option value="resolved" @selected(request('status')==='resolved')>Resolved</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">Any</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(request('category_id')==$c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">Road</label>
                <select name="road_id" class="form-select">
                    <option value="">Any</option>
                    @foreach($roads as $r)
                        <option value="{{ $r->id }}" @selected(request('road_id')==$r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">Severity</label>
                <select name="severity" class="form-select">
                    <option value="">Any</option>
                    <option value="low" @selected(request('severity')==='low')>Low</option>
                    <option value="medium" @selected(request('severity')==='medium')>Medium</option>
                    <option value="high" @selected(request('severity')==='high')>High</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Sort</label>
                <select name="sort" class="form-select">
                    <option value="newest" @selected(request('sort','newest')==='newest')>Newest</option>
                    <option value="oldest" @selected(request('sort')==='oldest')>Oldest</option>
                    <option value="severity" @selected(request('sort')==='severity')>Highest severity</option>
                    <option value="confirmed" @selected(request('sort')==='confirmed')>Most confirmed</option>
                </select>
            </div>

            <div class="col-md-8 d-flex align-items-end gap-2">
                <button class="btn btn-primary">Apply</button>
                <a class="btn btn-outline-secondary" href="{{ route('reports.index') }}">Reset</a>
            </div>
        </div>
    </div>
</form>
