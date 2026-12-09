@extends('admin.layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div><h4 class="mb-1">Create a tour package</h4><div class="text-muted small">Add destination details, images, pricing and itinerary information.</div></div>
        <a href="{{ route('admin.tour-packages.index') }}" class="btn btn-outline-secondary btn-sm"><i class="material-icons-outlined align-middle" style="font-size:17px">arrow_back</i> Back to tours</a>
    </div>
    @include('admin.tour.partials.alerts')
    <form method="POST" action="{{ route('admin.tour-packages.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="tour-form-shell">
            @include('admin.tour.packages.partials.form')
            <div class="tour-submitbar mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="text-muted small">{{ $package->exists ? 'Review your updates before saving.' : 'Tour code will be assigned automatically.' }}</span>
                <div class="d-flex gap-2"><a href="{{ route('admin.tour-packages.index') }}" class="btn btn-light border">Cancel</a><button type="submit" class="btn btn-primary">{{ $package->exists ? 'Save changes' : 'Create package' }}</button></div>
            </div>
        </div>
    </form>
</div>
@endsection
