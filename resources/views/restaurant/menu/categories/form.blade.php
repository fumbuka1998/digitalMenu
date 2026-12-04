<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label" for="name">Category Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror"
               id="name" name="name" value="{{ old('name', $category?->name) }}" maxlength="120" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="sort_order">Display Order</label>
        <input type="number" class="form-control @error('sort_order') is-invalid @enderror"
               id="sort_order" name="sort_order" min="0" max="9999"
               value="{{ old('sort_order', $category?->sort_order ?? 0) }}">
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <small class="text-muted">Lower numbers appear first.</small>
    </div>

    <div class="col-12">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control @error('description') is-invalid @enderror"
                  id="description" name="description" rows="3"
                  maxlength="2000">{{ old('description', $category?->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="image">Category Image</label>
        @if ($category?->image_path)
            <div class="mb-2">
                <img src="{{ \Illuminate\Support\Facades\Storage::url($category->image_path) }}"
                     alt="" style="max-height: 48px" class="rounded border p-1">
            </div>
        @endif
        <input type="file" class="form-control @error('image') is-invalid @enderror"
               id="image" name="image" accept="image/*">
        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6 d-flex align-items-end">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active"
                   name="is_active" value="1" @checked(old('is_active', $category?->is_active ?? true))>
            <label class="form-check-label" for="is_active">Category active</label>
        </div>
    </div>
</div>
