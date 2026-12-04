@extends('layouts.restaurant')

@section('title', 'Restaurant Settings')
@section('page-title', 'Restaurant Settings')
@section('page-subtitle', 'Profile extras, business hours, tax, service charge and order defaults.')

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="/{{ $tenant->slug }}/settings" method="POST" enctype="multipart/form-data" id="settings-form">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header"><h2 class="card-title">Contact Details</h2></div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label" for="address_line">Address</label>
                                <input type="text" class="form-control @error('address_line') is-invalid @enderror"
                                       id="address_line" name="address_line"
                                       value="{{ old('address_line', $settings['address_line']) }}">
                                @error('address_line')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="city">City</label>
                                <input type="text" class="form-control @error('city') is-invalid @enderror"
                                       id="city" name="city" value="{{ old('city', $settings['city']) }}">
                                @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="website">Website</label>
                                <input type="url" class="form-control @error('website') is-invalid @enderror"
                                       id="website" name="website" value="{{ old('website', $settings['website']) }}"
                                       placeholder="https://example.com">
                                @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-0">
                                <label class="form-label" for="currency">Currency <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('currency') is-invalid @enderror"
                                       id="currency" name="currency" maxlength="3"
                                       value="{{ old('currency', $tenant->default_currency) }}">
                                @error('currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <small class="text-muted">ISO 4217 code, e.g. TZS.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header"><h2 class="card-title">Tax & Service Charge</h2></div>
                        <div class="card-body">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="tax_enabled"
                                       name="tax_enabled" value="1" @checked(old('tax_enabled', $settings['tax_enabled']))>
                                <label class="form-check-label" for="tax_enabled">Apply tax</label>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label class="form-label" for="tax_rate">Tax Rate (%)</label>
                                    <input type="number" step="0.01" min="0" max="100"
                                           class="form-control @error('tax_rate') is-invalid @enderror"
                                           id="tax_rate" name="tax_rate"
                                           value="{{ old('tax_rate', $settings['tax_rate']) }}">
                                    @error('tax_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-6 d-flex align-items-end">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="tax_inclusive"
                                               name="tax_inclusive" value="1"
                                               @checked(old('tax_inclusive', $settings['tax_inclusive']))>
                                        <label class="form-check-label" for="tax_inclusive">Prices include tax</label>
                                    </div>
                                </div>
                            </div>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="service_charge_enabled"
                                       name="service_charge_enabled" value="1"
                                       @checked(old('service_charge_enabled', $settings['service_charge_enabled']))>
                                <label class="form-check-label" for="service_charge_enabled">Apply service charge</label>
                            </div>
                            <div class="mb-0">
                                <label class="form-label" for="service_charge_rate">Service Charge (%)</label>
                                <input type="number" step="0.01" min="0" max="100"
                                       class="form-control @error('service_charge_rate') is-invalid @enderror"
                                       id="service_charge_rate" name="service_charge_rate"
                                       value="{{ old('service_charge_rate', $settings['service_charge_rate']) }}">
                                @error('service_charge_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card">
                        <div class="card-header"><h2 class="card-title">Business Hours</h2></div>
                        <div class="table-responsive">
                            <table class="table mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th>Day</th>
                                        <th>Open</th>
                                        <th>Close</th>
                                        <th class="text-end">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'] as $day => $label)
                                        @php
                                            $hours = old("business_hours.$day", $settings['business_hours'][$day] ?? []);
                                            $closed = (bool) ($hours['closed'] ?? false);
                                        @endphp
                                        <tr>
                                            <td class="fw-semibold">{{ $label }}</td>
                                            <td>
                                                <input type="time" class="form-control @error("business_hours.$day.open") is-invalid @enderror"
                                                       name="business_hours[{{ $day }}][open]"
                                                       value="{{ $hours['open'] ?? '08:00' }}">
                                            </td>
                                            <td>
                                                <input type="time" class="form-control @error("business_hours.$day.close") is-invalid @enderror"
                                                       name="business_hours[{{ $day }}][close]"
                                                       value="{{ $hours['close'] ?? '22:00' }}">
                                            </td>
                                            <td class="text-end">
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="checkbox"
                                                           name="business_hours[{{ $day }}][closed]" value="1"
                                                           id="closed_{{ $day }}" @checked($closed)>
                                                    <label class="form-check-label" for="closed_{{ $day }}">Closed</label>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @error('business_hours')<div class="text-danger small px-3 pb-2">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header"><h2 class="card-title">Order Defaults</h2></div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label" for="default_order_type">Default Order Type</label>
                                <select class="form-select @error('default_order_type') is-invalid @enderror"
                                        id="default_order_type" name="default_order_type">
                                    @foreach (['dine_in' => 'Dine in', 'takeaway' => 'Takeaway', 'delivery' => 'Delivery'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('default_order_type', $settings['default_order_type']) === $value)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('default_order_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-0">
                                <label class="form-label" for="locale">Language</label>
                                <select class="form-select @error('locale') is-invalid @enderror"
                                        id="locale" name="locale">
                                    <option value="en" @selected(old('locale', $settings['locale']) === 'en')>English</option>
                                    <option value="sw" @selected(old('locale', $settings['locale']) === 'sw')>Swahili</option>
                                </select>
                                @error('locale')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header"><h2 class="card-title">Branding</h2></div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label" for="logo">Logo</label>
                                @if (! empty($settings['logo_path']))
                                    <div class="mb-2">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($settings['logo_path']) }}"
                                             alt="Logo" style="max-height: 48px" class="rounded border p-1">
                                    </div>
                                @endif
                                <input type="file" class="form-control @error('logo') is-invalid @enderror"
                                       id="logo" name="logo" accept="image/*">
                                @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-0">
                                <label class="form-label" for="cover">Cover Image</label>
                                @if (! empty($settings['cover_path']))
                                    <div class="mb-2">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($settings['cover_path']) }}"
                                             alt="Cover" style="max-height: 80px" class="rounded border">
                                    </div>
                                @endif
                                <input type="file" class="form-control @error('cover') is-invalid @enderror"
                                       id="cover" name="cover" accept="image/*">
                                @error('cover')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @can('settings.manage')
                <div class="mt-3">
                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-check-lg"></i> Save Settings
                    </button>
                </div>
            @else
                <div class="mt-3 text-muted small">You have view-only access to settings.</div>
            @endcan
        </form>
    </div>
@endsection
