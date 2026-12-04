<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="branch_id">Branch <span class="text-danger">*</span></label>
        <select class="form-select @error('branch_id') is-invalid @enderror" id="branch_id" name="branch_id" required>
            <option value="">Select branch…</option>
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected((int) old('branch_id', $table?->branch_id) === $branch->id)>
                    {{ $branch->name }} ({{ $branch->code }})
                </option>
            @endforeach
        </select>
        @error('branch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label" for="table_number">Table Number <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('table_number') is-invalid @enderror"
               id="table_number" name="table_number" value="{{ old('table_number', $table?->table_number) }}" maxlength="30" required>
        @error('table_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label" for="name">Name</label>
        <input type="text" class="form-control @error('name') is-invalid @enderror"
               id="name" name="name" value="{{ old('name', $table?->name) }}" maxlength="100">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="capacity">Capacity</label>
        <input type="number" min="0" max="9999" class="form-control @error('capacity') is-invalid @enderror"
               id="capacity" name="capacity" value="{{ old('capacity', $table?->capacity) }}">
        @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="area">Area</label>
        <input type="text" class="form-control @error('area') is-invalid @enderror"
               id="area" name="area" value="{{ old('area', $table?->area) }}" maxlength="100" placeholder="Indoor, Terrace…">
        @error('area')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="status">Status <span class="text-danger">*</span></label>
        <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', $table?->status?->value ?? 'available') === $status->value)>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="sort_order">Display Order</label>
        <input type="number" min="0" max="9999" class="form-control @error('sort_order') is-invalid @enderror"
               id="sort_order" name="sort_order" value="{{ old('sort_order', $table?->sort_order ?? 0) }}">
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @if ($table)
        <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active"
                       name="is_active" value="1" @checked(old('is_active', $table->is_active))>
                <label class="form-check-label" for="is_active">Table active</label>
            </div>
        </div>
    @endif
</div>
