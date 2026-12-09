@extends('admin.layouts.master')

@section('content')
<div class="container-fluid">
    <h4 class="mb-3">Add subcategory</h4>
    @include('admin.tour.partials.alerts')

    <form method="POST" action="{{ route('admin.tour-subcategories.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.tour.subcategories.partials.form')
    </form>
</div>
@endsection
