@php
    $selectedGroupIds = collect(old('modifier_group_ids', $assignedGroupIds ?? []))
        ->map(fn ($id) => (int) $id)
        ->all();
    $branchRows = collect($branches ?? [])->map(function ($branch) use ($branchAvailability ?? collect()) {
        $override = $branchAvailability->get($branch->id);

        return [
            'branch' => $branch,
            'override' => old("branch_availability.{$branch->id}.override", $override !== null),
            'is_available' => old("branch_availability.{$branch->id}.is_available", $override?->is_available ?? $item?->is_available ?? true),
            'price_override' => old("branch_availability.{$branch->id}.price_override", $override?->price_override ?? ''),
            'available_from' => old("branch_availability.{$branch->id}.available_from", $override?->available_from ?? ''),
            'available_until' => old("branch_availability.{$branch->id}.available_until", $override?->available_until ?? ''),
        ];
    })->keyBy(fn (array $row) => $row['branch']->id);
@endphp

<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label" for="name">Item Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror"
               id="name" name="name" value="{{ old('name', $item?->name) }}" maxlength="180" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="sku">SKU</label>
        <input type="text" class="form-control @error('sku') is-invalid @enderror"
               id="sku" name="sku" value="{{ old('sku', $item?->sku) }}" maxlength="80">
        @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="category_id">Category <span class="text-danger">*</span></label>
        <select class="form-select @error('category_id') is-invalid @enderror"
                id="category_id" name="category_id" required>
            <option value="">Select a category…</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}"
                        @selected((int) old('category_id', $item?->category_id) === $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label" for="base_price">Price <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0" class="form-control @error('base_price') is-invalid @enderror"
               id="base_price" name="base_price"
               value="{{ old('base_price', $item?->base_price) }}" required>
        @error('base_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label" for="preparation_time_minutes">Prep Time (min)</label>
        <input type="number" min="0" max="1440" class="form-control @error('preparation_time_minutes') is-invalid @enderror"
               id="preparation_time_minutes" name="preparation_time_minutes"
               value="{{ old('preparation_time_minutes', $item?->preparation_time_minutes) }}">
        @error('preparation_time_minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control @error('description') is-invalid @enderror"
                  id="description" name="description" rows="3"
                  maxlength="4000">{{ old('description', $item?->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="image">Primary Image</label>
        @if ($item?->image_path)
            <div class="mb-2">
                <img src="{{ \Illuminate\Support\Facades\Storage::url($item->image_path) }}"
                     alt="" style="max-height: 48px" class="rounded border p-1">
            </div>
        @endif
        <input type="file" class="form-control @error('image') is-invalid @enderror"
               id="image" name="image" accept="image/*">
        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror

        <label class="form-label mt-2" for="images">Gallery Images</label>
        @if (($images ?? collect())->isNotEmpty())
            <div class="row g-2 mb-2">
                @foreach ($images as $galleryImage)
                    <input type="hidden" name="image_ids[]" value="{{ $galleryImage->public_id }}">
                    <div class="col-6 col-lg-4">
                        <div class="border rounded p-2 h-100">
                            <div class="position-relative mb-2">
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($galleryImage->path) }}"
                                     alt="{{ $galleryImage->alt_text ?? '' }}"
                                     style="width:52px;height:52px;object-fit:cover" class="rounded border">
                                <input class="form-check-input position-absolute top-0 end-0" type="checkbox"
                                       title="Remove this image"
                                       name="removed_image_ids[]" value="{{ $galleryImage->public_id }}">
                                @if ($galleryImage->is_primary)
                                    <span class="badge bg-dark position-absolute bottom-0 start-0">Primary</span>
                                @endif
                            </div>
                            <input type="text" class="form-control form-control-sm"
                                   name="gallery_alt_text[{{ $galleryImage->public_id }}]"
                                   value="{{ old("gallery_alt_text.{$galleryImage->public_id}", $galleryImage->alt_text) }}"
                                   placeholder="Alt text" maxlength="255">
                            @if (! $galleryImage->is_primary)
                                <button type="submit" class="btn btn-sm btn-outline-dark mt-1"
                                        formaction="/{{ $tenant->slug }}/menu/items/{{ $item?->public_id }}/gallery/{{ $galleryImage->public_id }}/primary">
                                    Set primary
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="submit" class="btn btn-sm btn-outline-secondary mb-2"
                    formaction="/{{ $tenant->slug }}/menu/items/{{ $item?->public_id }}/gallery/reorder">
                Save gallery order
            </button>
        @endif
        <input type="file" class="form-control @error('images') is-invalid @enderror"
               id="images" name="images[]" accept="image/*" multiple>
        <input type="text" class="form-control form-control-sm mt-1"
               name="gallery_alt_text_new[0]" placeholder="Alt text for first new image" maxlength="255">
        @error('images')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @error('images.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="sort_order">Display Order</label>
        <input type="number" class="form-control @error('sort_order') is-invalid @enderror"
               id="sort_order" name="sort_order" min="0" max="9999"
               value="{{ old('sort_order', $item?->sort_order ?? 0) }}">
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <div class="d-flex flex-wrap gap-4">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_available"
                       name="is_available" value="1" @checked(old('is_available', $item?->is_available ?? true))>
                <label class="form-check-label" for="is_available">Available to order</label>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active"
                       name="is_active" value="1" @checked(old('is_active', $item?->is_active ?? true))>
                <label class="form-check-label" for="is_active">Active</label>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_featured"
                       name="is_featured" value="1" @checked(old('is_featured', $item?->is_featured ?? false))>
                <label class="form-check-label" for="is_featured">Featured item</label>
            </div>
        </div>
    </div>

    @if ($branchRows->isNotEmpty())
        <div class="col-12">
            <label class="form-label">Branch Availability Overrides</label>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Branch</th>
                            <th>Override</th>
                            <th>Available</th>
                            <th>Price Override</th>
                            <th>From</th>
                            <th>Until</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($branchRows as $index => $row)
                            <tr>
                                <td>{{ $row['branch']->name }}</td>
                                <td>
                                    <input type="hidden" name="branch_availability[{{ $index }}][branch_id]" value="{{ $row['branch']->id }}">
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           name="branch_availability[{{ $index }}][override]" value="1"
                                           @checked($row['override'])>
                                </td>
                                <td>
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           name="branch_availability[{{ $index }}][is_available]" value="1"
                                           @checked($row['is_available'])>
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                           name="branch_availability[{{ $index }}][price_override]"
                                           value="{{ $row['price_override'] }}">
                                </td>
                                <td>
                                    <input type="time" class="form-control form-control-sm"
                                           name="branch_availability[{{ $index }}][available_from]"
                                           value="{{ $row['available_from'] }}">
                                </td>
                                <td>
                                    <input type="time" class="form-control form-control-sm"
                                           name="branch_availability[{{ $index }}][available_until]"
                                           value="{{ $row['available_until'] }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="form-text">Leave override off to use the item's global availability and price.</div>
            @error('branch_availability.*.price_override')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            @error('branch_availability.*.available_from')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            @error('branch_availability.*.available_until')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
    @endif

    @if ($item)
        @php
            $publicationRows = ($publications ?? collect())->sortBy(fn ($publication) => $publication->branch?->name ?? '');
        @endphp
        <div class="col-12">
            <label class="form-label">Branch Publication Status</label>
            @if ($publicationRows->isEmpty())
                <div class="alert alert-light border small mb-2">
                    No publication rows yet. This item is visible as published until a branch is updated or published explicitly.
                </div>
            @else
                <div class="table-responsive mb-2">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Branch</th>
                                <th>Publish</th>
                                <th>Sync</th>
                                <th>Published at</th>
                                <th>Published by</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($publicationRows as $publication)
                                <tr>
                                    <td>{{ $publication->branch?->name ?? 'Branch #'.$publication->branch_id }}</td>
                                    <td>
                                        <span class="badge bg-{{ $publication->publication_status === 'published' ? 'success' : ($publication->publication_status === 'unpublished' ? 'danger' : 'secondary') }}-subtle text-{{ $publication->publication_status === 'published' ? 'success' : ($publication->publication_status === 'unpublished' ? 'danger' : 'secondary') }}">
                                            {{ ucfirst($publication->publication_status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $publication->sync_status === 'synced' ? 'success' : ($publication->sync_status === 'failed' ? 'danger' : 'warning') }}-subtle text-{{ $publication->sync_status === 'synced' ? 'success' : ($publication->sync_status === 'failed' ? 'danger' : 'warning') }}">
                                            {{ ucfirst($publication->sync_status) }}
                                        </span>
                                    </td>
                                    <td>{{ $publication->published_at?->format('M j, Y H:i') ?? '—' }}</td>
                                    <td>{{ $publication->publisher?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @can('menu.publish')
                <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="publish_all" value="1" id="publish_all">
                        <label class="form-check-label" for="publish_all">All branches</label>
                    </div>
                    @foreach ($branches as $branch)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="branch_ids[]"
                                   value="{{ $branch->id }}" id="publish_branch_{{ $branch->id }}">
                            <label class="form-check-label" for="publish_branch_{{ $branch->id }}">{{ $branch->name }}</label>
                        </div>
                    @endforeach
                    <button type="submit" class="btn btn-sm btn-dark"
                            formaction="/{{ $tenant->slug }}/menu/items/{{ $item->public_id }}/publish">
                        Publish to branches
                    </button>
                </div>
                <div class="form-text">Select branches, or choose all branches. Publish keeps existing branch overrides.</div>
            @endcan
        </div>

        @if (($publicationHistory ?? collect())->isNotEmpty())
            <div class="col-12">
                <label class="form-label">Publication History</label>
                <ul class="list-group small">
                    @foreach ($publicationHistory as $log)
                        <li class="list-group-item d-flex justify-content-between gap-2">
                            <span>
                                <span class="badge bg-{{ $log->event === 'menu.published' ? 'success' : 'danger' }}-subtle text-{{ $log->event === 'menu.published' ? 'success' : 'danger' }}">
                                    {{ $log->event === 'menu.published' ? 'Published' : 'Unpublished' }}
                                </span>
                                {{ $log->description }}
                            </span>
                            <span class="text-muted">{{ $log->created_at?->format('M j, Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif

    @if ($modifierGroups->isNotEmpty())
        <div class="col-12">
            <label class="form-label">Modifier Groups</label>
            <div class="row">
                @foreach ($modifierGroups as $group)
                    <div class="col-md-6 col-lg-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="modifier_group_ids[]"
                                   value="{{ $group->id }}"
                                   id="mg_{{ $group->id }}"
                                   @checked(in_array($group->id, $selectedGroupIds, true))>
                            <label class="form-check-label" for="mg_{{ $group->id }}">
                                {{ $group->name }}
                                <small class="text-muted">
                                    ({{ $group->is_required ? 'required, ' : '' }}{{ $group->min_select }}–{{ $group->max_select }})
                                </small>
                            </label>
                        </div>
                        <small class="text-muted ms-4 d-block">
                            {{ $group->options->pluck('name')->implode(', ') ?: 'No options yet' }}
                        </small>
                    </div>
                @endforeach
            </div>
            @error('modifier_group_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            @error('modifier_group_ids.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
    @endif
</div>
