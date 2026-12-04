@php
    $existingOptions = old('options', $group?->options?->map(fn ($o) => [
        'id' => $o->id,
        'name' => $o->name,
        'price_adjustment' => $o->price_adjustment,
        'is_available' => $o->is_available,
        'sort_order' => $o->sort_order,
    ])->values()->all() ?? []);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="name">Group Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror"
               id="name" name="name" value="{{ old('name', $group?->name) }}" maxlength="120" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <small class="text-muted">e.g. Size, Add-ons, Drink options.</small>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="selection_type">Selection Type <span class="text-danger">*</span></label>
        <select class="form-select @error('selection_type') is-invalid @enderror"
                id="selection_type" name="selection_type" required>
            <option value="single" @selected(old('selection_type', $group?->selection_type ?? 'single') === 'single')>
                Single choice (pick one)
            </option>
            <option value="multiple" @selected(old('selection_type', $group?->selection_type) === 'multiple')>
                Multiple choice (pick many)
            </option>
        </select>
        @error('selection_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label" for="min_select">Min Selections <span class="text-danger">*</span></label>
        <input type="number" min="0" max="99" class="form-control @error('min_select') is-invalid @enderror"
               id="min_select" name="min_select"
               value="{{ old('min_select', $group?->min_select ?? 0) }}" required>
        @error('min_select')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label" for="max_select">Max Selections <span class="text-danger">*</span></label>
        <input type="number" min="0" max="99" class="form-control @error('max_select') is-invalid @enderror"
               id="max_select" name="max_select"
               value="{{ old('max_select', $group?->max_select ?? 1) }}" required>
        @error('max_select')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label" for="sort_order">Display Order</label>
        <input type="number" min="0" max="9999" class="form-control @error('sort_order') is-invalid @enderror"
               id="sort_order" name="sort_order"
               value="{{ old('sort_order', $group?->sort_order ?? 0) }}">
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3 d-flex align-items-end">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="is_required"
                   name="is_required" value="1" @checked(old('is_required', $group?->is_required ?? false))>
            <label class="form-check-label" for="is_required">Required</label>
        </div>
    </div>

    <div class="col-md-6 d-flex align-items-end">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active"
                   name="is_active" value="1" @checked(old('is_active', $group?->is_active ?? true))>
            <label class="form-check-label" for="is_active">Group active</label>
        </div>
    </div>

    <div class="col-12">
        <hr>
        <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="form-label mb-0">Options</label>
            <button type="button" class="btn btn-sm btn-outline-dark" id="add-option">
                <i class="bi bi-plus-lg"></i> Add Option
            </button>
        </div>
        <small class="text-muted d-block mb-2">Price adjustment is added to the item price (0 for free).</small>

        <div id="option-rows">
            @foreach ($existingOptions as $index => $option)
                <div class="row g-2 mb-2 option-row align-items-center">
                    <input type="hidden" name="options[{{ $index }}][id]" value="{{ $option['id'] ?? '' }}">
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="options[{{ $index }}][name]"
                               placeholder="Option name" maxlength="120" value="{{ $option['name'] ?? '' }}">
                    </div>
                    <div class="col-md-3">
                        <input type="number" step="0.01" min="0" class="form-control"
                               name="options[{{ $index }}][price_adjustment]" placeholder="Price +"
                               value="{{ $option['price_adjustment'] ?? '0' }}">
                    </div>
                    <div class="col-md-2">
                        <input type="number" min="0" max="9999" class="form-control"
                               name="options[{{ $index }}][sort_order]" placeholder="Order"
                               value="{{ $option['sort_order'] ?? $index }}">
                    </div>
                    <div class="col-md-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox"
                                   name="options[{{ $index }}][is_available]" value="1"
                                   id="opt_avail_{{ $index }}"
                                   @checked($option['is_available'] ?? true)>
                            <label class="form-check-label small" for="opt_avail_{{ $index }}">Available</label>
                        </div>
                    </div>
                    <div class="col-md-1 text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger remove-option">&times;</button>
                    </div>
                </div>
            @endforeach
        </div>

        @error('options')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
</div>

<script>
    (function () {
        const container = document.getElementById('option-rows');
        let counter = container.querySelectorAll('.option-row').length;

        function reindex() {
            container.querySelectorAll('.option-row').forEach(function (row, i) {
                row.querySelectorAll('input[name]').forEach(function (input) {
                    input.name = input.name.replace(/^options\[\d+]/, 'options[' + i + ']');
                });
                const checkbox = row.querySelector('input[type="checkbox"]');
                if (checkbox) {
                    checkbox.id = 'opt_avail_' + i;
                    const label = row.querySelector('label[for^="opt_avail_"]');
                    if (label) label.setAttribute('for', 'opt_avail_' + i);
                }
            });
            counter = container.querySelectorAll('.option-row').length;
        }

        document.getElementById('add-option').addEventListener('click', function () {
            const i = counter;
            const row = document.createElement('div');
            row.className = 'row g-2 mb-2 option-row align-items-center';
            row.innerHTML =
                '<div class="col-md-4"><input type="text" class="form-control" name="options[' + i + '][name]" placeholder="Option name" maxlength="120"></div>' +
                '<div class="col-md-3"><input type="number" step="0.01" min="0" class="form-control" name="options[' + i + '][price_adjustment]" placeholder="Price +" value="0"></div>' +
                '<div class="col-md-2"><input type="number" min="0" max="9999" class="form-control" name="options[' + i + '][sort_order]" placeholder="Order" value="' + i + '"></div>' +
                '<div class="col-md-2"><div class="form-check"><input class="form-check-input" type="checkbox" name="options[' + i + '][is_available]" value="1" id="opt_avail_' + i + '" checked><label class="form-check-label small" for="opt_avail_' + i + '">Available</label></div></div>' +
                '<div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-option">&times;</button></div>';
            container.appendChild(row);
            counter++;
        });

        container.addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-option')) {
                e.target.closest('.option-row').remove();
                reindex();
            }
        });
    })();
</script>
