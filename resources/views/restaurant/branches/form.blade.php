<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="name">Branch Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror"
               id="name" name="name" value="{{ old('name', $branch?->name) }}" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="code">Branch Code <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('code') is-invalid @enderror"
               id="code" name="code" value="{{ old('code', $branch?->code) }}"
               placeholder="MIK" maxlength="30" required>
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <small class="text-muted">Unique within your restaurant (e.g. MIK, MAS).</small>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="city">City</label>
        <input type="text" class="form-control @error('city') is-invalid @enderror"
               id="city" name="city" value="{{ old('city', $branch?->city) }}">
        @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="phone">Phone</label>
        <input type="text" class="form-control @error('phone') is-invalid @enderror"
               id="phone" name="phone" value="{{ old('phone', $branch?->phone) }}">
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label class="form-label" for="address_line">Address</label>
        <input type="text" class="form-control @error('address_line') is-invalid @enderror"
               id="address_line" name="address_line" value="{{ old('address_line', $branch?->address_line) }}">
        @error('address_line')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="email">Email</label>
        <input type="email" class="form-control @error('email') is-invalid @enderror"
               id="email" name="email" value="{{ old('email', $branch?->email) }}">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @if ($branch)
        <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active"
                       name="is_active" value="1" @checked(old('is_active', $branch->is_active))>
                <label class="form-check-label" for="is_active">Branch active</label>
            </div>
        </div>
    @endif
</div>
