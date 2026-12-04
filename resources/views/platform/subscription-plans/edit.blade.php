@extends('layouts.platform')

@section('title', 'Edit Subscription Plan')
@section('page-title', 'Edit '.$plan->name)
@section('page-subtitle', 'Saving creates a new immutable plan version for future subscriptions.')

@section('content')
    <div class="col-12">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card mb-4">
            <div class="card-header">
                <h2 class="card-title">Current version</h2>
                <a href="{{ route('platform.subscription-plans.index') }}" class="btn btn-sm btn-outline-secondary">Back to plans</a>
            </div>
            <div class="card-body">
                @if ($plan->currentVersion)
                    <p class="mb-1"><strong>v{{ $plan->currentVersion->version_number }}</strong> ·
                        {{ number_format((float) $plan->currentVersion->monthly_price, 2) }} {{ $plan->currentVersion->currency }}/month ·
                        effective {{ $plan->currentVersion->effective_from->format('M j, Y H:i') }}</p>
                @else
                    <p class="text-muted mb-1">No version recorded yet. Saving will create version 1.</p>
                @endif
                @if ($plan->notes)
                    <p class="text-muted mb-0">{{ $plan->notes }}</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Plan Details</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('platform.subscription-plans.update', $plan) }}">
                    @csrf
                    @method('PUT')
                    @include('platform.subscription-plans.form', ['plan' => $plan, 'features' => $features])
                </form>
            </div>
        </div>

        @if ($plan->versions->isNotEmpty())
            <div class="card mt-4">
                <div class="card-header"><h2 class="card-title">Version History</h2></div>
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead><tr><th>Version</th><th>Monthly</th><th>Annual</th><th>Effective</th><th>Notes</th></tr></thead>
                        <tbody>
                            @foreach ($plan->versions as $version)
                                <tr>
                                    <td>v{{ $version->version_number }}</td>
                                    <td>{{ number_format((float) $version->monthly_price, 2) }} {{ $version->currency }}</td>
                                    <td>{{ $version->annual_price !== null ? number_format((float) $version->annual_price, 2) : '—' }}</td>
                                    <td>{{ $version->effective_from->format('M j, Y H:i') }}</td>
                                    <td>{{ $version->notes ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
