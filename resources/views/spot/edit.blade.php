@extends('layouts.app')

@section('style-css')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
@endsection

@section('content')
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div id="map" style="height:740px; border-radius:10px;"></div>
    </div>
    <div class="col-md-6">
      <div class="card">
        <div class="card-header">New data spot</div>
        <div class="card-body">
          <form method="POST" action="{{ route('spot.update', $spot->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-group my-2">
              <label>Spot Name</label>
              <input type="text" name="name"
                     class="form-control @error('name') is-invalid @enderror"
                     value="{{ old('name', $spot->name ?? '') }}">
              @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>

            <div class="form-group my-2">
              <label>Upload Image</label>
              {{-- File input tidak bisa diprefill oleh browser --}}
              <input type="file" name="image"
                     class="form-control @error('image') is-invalid @enderror">
              @error('image') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>

            <div class="form-group my-2">
              <label>Latitude</label>
              <input type="text" name="lat" id="lat"
                     class="form-control @error('lat') is-invalid @enderror"
                     value="{{ old('lat', $spot->lat ?? $spot->latitude ?? '') }}">
              @error('lat') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>

            <div class="form-group my-2">
              <label>Longitude</label>
              <input type="text" name="lng" id="lng"
                     class="form-control @error('lng') is-invalid @enderror"
                     value="{{ old('lng', $spot->lng ?? $spot->long ?? $spot->longitude ?? '') }}">
              @error('lng') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>

            <div class="form-group my-2">
              <label>Spot Kategori</label>
              <select name="category_id"
                      class="form-control @error('category_id') is-invalid @enderror">
                <option value="">Pilih Kategori</option>
                @foreach ($category as $item)
                  <option value="{{ $item->id }}"
                    {{ (string) old('category_id', $spot->category_id ?? '') === (string) $item->id ? 'selected' : '' }}>
                    {{ $item->name }}
                  </option>
                @endforeach
              </select>
              @error('category_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>

            <div class="form-group my-2">
              <label>Deskripsi</label>
              <textarea name="description" id="description"
                        class="form-control @error('description') is-invalid @enderror"
                        cols="30" rows="10">{{ old('description', $spot->description ?? $spot->deskripsi ?? '') }}</textarea>
              @error('description') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>

            <div class="form-group my-2">
              <button type="submit" class="btn btn-outline-primary btn-sm">Submit</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

{{-- Leaflet CSS di <head> (sudah) --}}

@push('javascript')
  {{-- 1. Leaflet JS --}}
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
          integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
          crossorigin=""></script>

  {{-- 2. geocoder.js (file ini) --}}
  <script src="{{ asset('assets/js/geocoder.js') }}"></script>

  {{-- 3. Panggil init; untuk create pakai createSpot(), untuk edit juga bisa createSpot() --}}
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      createSpot(); // atau updateSpot(); keduanya sama-sama memanggil initSpotMap()
    });
  </script>
@endpush

