@extends('admin.layouts.master')

@section('content')
<div class="container-fluid">
    <h4 class="mb-3">Edit category</h4>
    @include('admin.tour.partials.alerts')

    <form method="POST" action="{{ route('admin.tour-categories.update', $category) }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        @include('admin.tour.categories.partials.form')
    </form>
</div>
@endsection
