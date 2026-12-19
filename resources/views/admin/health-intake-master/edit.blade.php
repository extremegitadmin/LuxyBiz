@extends('admin.layouts.master')
@section('title', 'Health & intake master')

@section('content')
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title">Health &amp; intake master</div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.health-intake-master.update') }}">
                @csrf @method('PUT')
                <label class="form-label" for="content">Health &amp; intake</label>
                <textarea id="content" name="content" rows="10" maxlength="5000" class="form-control" @cannot('admin.health_intake_master.edit') readonly @endcannot>{{ old('content', $master->content) }}</textarea>
                @can('admin.health_intake_master.edit')
                    <button type="submit" class="btn btn-primary px-4 mt-3">Save</button>
                @endcan
            </form>
        </div>
    </div>
@endsection
