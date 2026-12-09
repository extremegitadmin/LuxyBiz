@extends('admin.layouts.master')

@section('content')
<div class="container-fluid">
    <h4 class="mb-3">Add category</h4>
    @include('admin.tour.partials.alerts')

    <form method="POST" action="{{ route('admin.tour-categories.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.tour.categories.partials.form')
    </form>
</div>
@endsection
