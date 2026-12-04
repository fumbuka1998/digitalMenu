@php
    $isEdit = isset($plan) && $plan->exists;
    $featureValues = old('features', $isEdit ? $plan->planFeatures->mapWithKeys(fn ($pivot) => [$pivot->subscription_feature_id => $pivot->feature_value])->all() : []);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="name">Plan Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
               value="{{ old('name', $plan->name) }}" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label" for="code">Code <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('code') is-invalid @enderror" id="code" name="code"
               value="{{ old('code', $plan->code) }}" pattern="[A-Za-z0-9\-_]+" required @disabled($isEdit)>
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if ($isEdit)
            <input type="hidden" name="code" value="{{ $plan->code }}">
        @endif
    </div>
    <div class="col-12">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="2">{{ old('description', $plan->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="monthly_price">Monthly Price <span class="text-danger">*</span></label>
        <input type="number" step="0.01" min="0" class="form-control @error('monthly_price') is-invalid @enderror"
               id="monthly_price" name="monthly_price" value="{{ old('monthly_price', $plan->monthly_price) }}" required>
        @error('monthly_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="annual_price">Annual Price</label>
        <input type="number" step="0.01" min="0" class="form-control @error('annual_price') is-invalid @enderror"
               id="annual_price" name="annual_price" value="{{ old('annual_price', $plan->annual_price) }}">
        @error('annual_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="currency">Currency <span class="text-danger">*</span></label>
        <input type="text" maxlength="3" class="form-control @error('currency') is-invalid @enderror"
               id="currency" name="currency" value="{{ old('currency', $plan->currency ?: 'TZS') }}" required>
        @error('currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="trial_days">Trial Days <span class="text-danger">*</span></label>
        <input type="number" min="0" max="365" class="form-control @error('trial_days') is-invalid @enderror"
               id="trial_days" name="trial_days" value="{{ old('trial_days', $plan->trial_days ?? 0) }}" required>
        @error('trial_days')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="sort_order">Sort Order <span class="text-danger">*</span></label>
        <input type="number" class="form-control @error('sort_order') is-invalid @enderror"
               id="sort_order" name="sort_order" value="{{ old('sort_order', $plan->sort_order ?? 0) }}" required>
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label" for="effective_from">Version Effective From</label>
        <input type="datetime-local" class="form-control @error('effective_from') is-invalid @enderror"
               id="effective_from" name="effective_from" value="{{ old('effective_from') }}">
        @error('effective_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <small class="text-muted">Leave blank to use now.</small>
    </div>
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                   @checked(old('is_active', $plan->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active (assignable)</label>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="is_public" name="is_public" value="1"
                   @checked(old('is_public', $plan->is_public ?? true))>
            <label class="form-check-label" for="is_public">Publicly visible</label>
        </div>
    </div>
    <div class="col-12">
        <label class="form-label" for="notes">Version Notes</label>
        <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12"><hr><h3 class="h6 text-muted">Feature Entitlements</h3></div>
    @forelse ($features as $feature)
        @php
            $initial = $featureValues[$feature->id] ?? null;
            if ($feature->value_type === 'boolean') {
                $initial = filter_var($initial, FILTER_VALIDATE_BOOLEAN);
            }
        @endphp
        <div class="col-md-4">
            <label class="form-label" for="feature_{{ $feature->id }}">
                {{ $feature->name }} <small class="text-muted">({{ $feature->code }})</small>
            </label>
            @if ($feature->value_type === 'boolean')
                <input type="hidden" name="features[{{ $loop->index }}][code]" value="{{ $feature->code }}">
                <input type="hidden" name="features[{{ $loop->index }}][value]" value="0">
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" role="switch"
                           id="feature_{{ $feature->id }}" name="features[{{ $loop->index }}][value]" value="1"
                           @checked(old("features.{$loop->index}.value", $initial))>
                    <label class="form-check-label" for="feature_{{ $feature->id }}">Enabled</label>
                </div>
            @else
                <input type="hidden" name="features[{{ $loop->index }}][code]" value="{{ $feature->code }}">
                <input type="{{ $feature->value_type === 'integer' ? 'number' : 'text' }}"
                       class="form-control @error("features.{$loop->index}.value") is-invalid @enderror"
                       id="feature_{{ $feature->id }}" name="features[{{ $loop->index }}][value]"
                       value="{{ old("features.{$loop->index}.value", $initial) }}">
                @error("features.{$loop->index}.value")<div class="invalid-feedback">{{ $message }}</div>@enderror
            @endif
        </div>
    @empty
        <div class="col-12 text-muted">No feature catalogue entries. Seed subscription features first.</div>
    @endforelse

    <div class="col-12 d-flex gap-2">
        <button type="submit" class="btn btn-dark">{{ $isEdit ? 'Save New Version' : 'Create Plan' }}</button>
        <a href="{{ route('platform.subscription-plans.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</div>
