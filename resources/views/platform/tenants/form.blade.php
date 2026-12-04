@php
    $timezones = \timezone_identifiers_list();
    $currencies = ['TZS', 'USD', 'EUR', 'GBP', 'KES', 'UGX', 'RWF'];
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="name">Tenant Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror"
               id="name" name="name" value="{{ old('name', $tenant?->name) }}" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="slug">URL Slug <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('slug') is-invalid @enderror"
               id="slug" name="slug" value="{{ old('slug', $tenant?->slug) }}"
               pattern="[A-Za-z0-9\-_]+" required>
        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <small class="text-muted">Workspace URL: /{{ old('slug', $tenant?->slug) }}</small>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="legal_name">Legal Name</label>
        <input type="text" class="form-control @error('legal_name') is-invalid @enderror"
               id="legal_name" name="legal_name" value="{{ old('legal_name', $tenant?->legal_name) }}">
        @error('legal_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="email">Email</label>
        <input type="email" class="form-control @error('email') is-invalid @enderror"
               id="email" name="email" value="{{ old('email', $tenant?->email) }}">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="phone">Phone</label>
        <input type="text" class="form-control @error('phone') is-invalid @enderror"
               id="phone" name="phone" value="{{ old('phone', $tenant?->phone) }}" placeholder="+255...">
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="timezone">Timezone <span class="text-danger">*</span></label>
        <select class="form-select @error('timezone') is-invalid @enderror" id="timezone" name="timezone" required>
            @foreach ($timezones as $tz)
                <option value="{{ $tz }}" @selected(old('timezone', $tenant?->timezone ?? 'Africa/Dar_es_Salaam') === $tz)>
                    {{ $tz }}
                </option>
            @endforeach
        </select>
        @error('timezone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="default_currency">Currency <span class="text-danger">*</span></label>
        <select class="form-select @error('default_currency') is-invalid @enderror"
                id="default_currency" name="default_currency" required>
            @foreach ($currencies as $code)
                <option value="{{ $code }}" @selected(old('default_currency', $tenant?->default_currency ?? 'TZS') === $code)>
                    {{ $code }}
                </option>
            @endforeach
        </select>
        @error('default_currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="status">Status <span class="text-danger">*</span></label>
        <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
            @foreach (\App\Enums\TenantStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected(old('status', $tenant?->status->value ?? 'pending') === $case->value)>
                    {{ ucfirst($case->value) }}
                </option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @unless ($tenant)
        <div class="col-12"><hr><h3 class="h6 text-muted">Owner Account (optional)</h3></div>

        <div class="col-md-6">
            <label class="form-label" for="owner_name">Owner Name</label>
            <input type="text" class="form-control @error('owner_name') is-invalid @enderror"
                   id="owner_name" name="owner_name" value="{{ old('owner_name') }}">
            @error('owner_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label class="form-label" for="owner_email">Owner Email</label>
            <input type="email" class="form-control @error('owner_email') is-invalid @enderror"
                   id="owner_email" name="owner_email" value="{{ old('owner_email') }}">
            @error('owner_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endunless
</div>
