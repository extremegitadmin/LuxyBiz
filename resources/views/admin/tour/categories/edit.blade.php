@extends('admin.layouts.master')

@section('content')
<div class="container-fluid">
    <h4 class="mb-3">Edit category</h4>
    @include('admin.tour.partials.alerts')

    <form action="{{ route('admin.tour-categories.update', $category->id) }}"
      method="POST"
      enctype="multipart/form-data">
        @csrf @method('PUT')
        @include('admin.tour.categories.partials.form')
    </form>
</div>
@endsection
