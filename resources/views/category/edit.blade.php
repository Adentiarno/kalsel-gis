@extends('layouts.app')

@section('style-css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.0/css/bootstrap.min.css">
@endsection

@section('content')
<div class="container">
    <div class="row justify-content-center">
    <div class="col-md-6">
        @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="card">
        <div class="card-header">
            Edit Category
            <a href="{{ route('category.index') }}" class="btn btn-secondary btn-sm float-end">Back</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('category.update', $category->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                        value="{{ old('name', $category->name) }}" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Icon (opsional)</label>
                <input type="file" name="icon" accept=".jpg,.jpeg,.png,.webp,.svg"
                    class="form-control @error('icon') is-invalid @enderror">
                @error('icon')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            @if(!empty($iconUrl))
            <div class="mb-3">
                <small class="text-muted d-block mb-1">Icon saat ini:</small>
                <img src="{{ $iconUrl }}" alt="icon" width="80" height="80" style="object-fit:cover;border-radius:8px">
            </div>
            @endif

            <button type="submit" class="btn btn-primary">Update</button>
            </form>
        </div>
    </div>
    </div>
</div>
</div>
@endsection
