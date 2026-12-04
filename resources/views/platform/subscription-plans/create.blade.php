@extends('layouts.platform')

@section('title', 'Create Subscription Plan')
@section('page-title', 'Create Subscription Plan')
@section('page-subtitle', 'Plans are versioned; historical subscriptions keep their original terms.')

@section('content')
    <div class="col-12">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <div class="card">
            <div class="card-header"><h2 class="card-title">Plan Details</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('platform.subscription-plans.store') }}">
                    @csrf
                    @include('platform.subscription-plans.form', ['plan' => $plan, 'features' => $features])
                </form>
            </div>
        </div>
    </div>
@endsection
