<?php

namespace App\Http\Controllers;

use App\Http\Requests\Spot\StoreSpotRequest;
use App\Http\Requests\Spot\UpdateSpotRequest;
use App\Models\Category;
use App\Models\Spot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SpotController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // View renders the table; data is fetched from getSpots() via AJAX
        return view('spot.index');
    }

    /**
     * Return datatable JSON.
     */
    public function getSpots(Request $request)
    {
        $query = Spot::query()->with('category');

        return DataTables::of($query)
            ->addColumn('category_name', function (Spot $spot) {
                return optional($spot->category)->name ?: '-';
            })
            ->addColumn('action', function (Spot $spot) {
                $editUrl = route('spot.edit', $spot);
                // $showUrl = route('spot.show', $spot);
                $deleteUrl = route('spot.destroy', $spot->id);

                $csrf = csrf_field();
                $method = method_field('DELETE');

                return <<<HTML
                    <a href="{$editUrl}" class="btn btn-sm btn-warning">Edit</a>
                    <form action="{$deleteUrl}" method="POST" style="display:inline-block" onsubmit="return confirm('Delete this spot?')">
                        {$csrf}
                        {$method}
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                HTML;
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $category = Category::select('id','name')->orderBy('name')->get();
        return view('spot.create', compact('category'));
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // 1) Normalisasi nama field dari form: lat/lng vs latitude/long/longitude
        $request->merge([
            'lat' => $request->input('lat') ?? $request->input('latitude'),
            'lng' => $request->input('lng') ?? $request->input('long') ?? $request->input('longitude'),
        ]);

        // 2) Netralisir nilai koordinat yang out-of-range (mis. -244 dari JS lama)
        if ($request->filled('lat') && ($request->lat < -90 || $request->lat > 90)) {
            $request->merge(['lat' => null]);
        }
        if ($request->filled('lng') && ($request->lng < -180 || $request->lng > 180)) {
            $request->merge(['lng' => null]);
        }

        // 3) Validasi (boleh kosong; kalau wajib, ganti nullable->required)
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'lat'         => 'nullable|numeric|between:-90,90',
            'lng'         => 'nullable|numeric|between:-180,180',
            'address'     => 'nullable|string',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|max:2048',
        ]);

        // 4) Slug unik
        $base = Str::slug($validated['name']);
        $slug = $base;
        $i = 1;
        while (Spot::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        // 5) Upload (lokal)
        $file = $request->file('image') ?? $request->file('foto') ?? $request->file('thumbnail');
        if ($file) {
            $validated['image_path'] = $file->store('spots', 'public');
        }

        // 6) Build payload menyesuaikan NAMA KOLOM yg ada di DB (lng/long/longitude, lat/latitude)
        $data = [
            'name'        => $validated['name'],
            'slug'        => $slug,
            'address'     => $validated['address'] ?? null,
            'description' => $validated['description'] ?? null,
            'category_id' => $validated['category_id'],
        ];
        if (\Schema::hasColumn('spots','slug'))        { $data['slug'] = $slug; }
        if (\Schema::hasColumn('spots','address'))     { $data['address'] = $validated['address'] ?? null; }
        elseif (\Schema::hasColumn('spots','alamat'))  { $data['alamat'] = $validated['address'] ?? null; }

        if (\Schema::hasColumn('spots','description'))    { $data['description'] = $validated['description'] ?? null; }
        elseif (\Schema::hasColumn('spots','deskripsi'))  { $data['deskripsi'] = $validated['description'] ?? null; }

        if (!empty($validated['image_path']) && \Schema::hasColumn('spots','image_path')) {
            $data['image_path'] = $validated['image_path'];
        }

        // koordinat: mapping dinamis ke nama kolom yang tersedia
        if (\Schema::hasColumn('spots','lat'))         { $data['lat'] = $validated['lat'] ?? null; }
        elseif (\Schema::hasColumn('spots','latitude')){ $data['latitude'] = $validated['lat'] ?? null; }

        if (\Schema::hasColumn('spots','lng'))          { $data['lng'] = $validated['lng'] ?? null; }
        elseif (\Schema::hasColumn('spots','long'))     { $data['long'] = $validated['lng'] ?? null; }
        elseif (\Schema::hasColumn('spots','longitude')){ $data['longitude'] = $validated['lng'] ?? null; }

        Spot::create($data);

        return redirect()->route('spot.index')->with('success', 'Spot berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Spot $spot)
    {
        $imageUrl = $spot->getImagePath();
        return view('spot.show', compact('spot','imageUrl'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(\App\Models\Spot $spot)
    {
        $category = \App\Models\Category::select('id','name')->orderBy('name')->get();
        return view('spot.edit', compact('spot','category'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Spot $spot)
    {
        $request->merge([
            'lat' => $request->input('lat') ?? $request->input('latitude'),
            'lng' => $request->input('lng') ?? $request->input('long') ?? $request->input('longitude'),
        ]);
        if ($request->filled('lat') && ($request->lat < -90 || $request->lat > 90)) {
            $request->merge(['lat' => null]);
        }
        if ($request->filled('lng') && ($request->lng < -180 || $request->lng > 180)) {
            $request->merge(['lng' => null]);
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'lat'         => 'nullable|numeric|between:-90,90',
            'lng'         => 'nullable|numeric|between:-180,180',
            'address'     => 'nullable|string',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|max:2048',
        ]);

        // ganti slug kalau nama berubah
        if ($spot->name !== $validated['name']) {
            $base = Str::slug($validated['name']);
            $slug = $base;
            $i = 1;
            while (Spot::where('slug', $slug)->where('id','!=',$spot->id)->exists()) {
                $slug = $base.'-'.(++$i);
            }
            $validated['slug'] = $slug;
        }

        $file = $request->file('image') ?? $request->file('foto') ?? $request->file('thumbnail');
        if ($file) {
            if ($spot->image_path && Storage::disk('public')->exists($spot->image_path)) {
                Storage::disk('public')->delete($spot->image_path);
            }
            $validated['image_path'] = $file->store('spots', 'public');
        }

        // mapping dinamis ke kolom DB
        $data = [
            'name'        => $validated['name'],
            'address'     => $validated['address'] ?? null,
            'description' => $validated['description'] ?? null,
            'category_id' => $validated['category_id'],
        ];
        if (isset($validated['slug']) && \Schema::hasColumn('spots','slug')) {
            $data['slug'] = $validated['slug'];
        }
        
        if (\Schema::hasColumn('spots','address'))     { $data['address'] = $validated['address'] ?? null; }
        elseif (\Schema::hasColumn('spots','alamat'))  { $data['alamat'] = $validated['address'] ?? null; }
        
        if (\Schema::hasColumn('spots','description'))    { $data['description'] = $validated['description'] ?? null; }
        elseif (\Schema::hasColumn('spots','deskripsi'))  { $data['deskripsi'] = $validated['description'] ?? null; }
        
        if (!empty($validated['image_path']) && \Schema::hasColumn('spots','image_path')) {
            $data['image_path'] = $validated['image_path'];
        }
        
        if (\Schema::hasColumn('spots','lat'))         { $data['lat'] = $validated['lat'] ?? null; }
        elseif (\Schema::hasColumn('spots','latitude')){ $data['latitude'] = $validated['lat'] ?? null; }
        
        if (\Schema::hasColumn('spots','lng'))          { $data['lng'] = $validated['lng'] ?? null; }
        elseif (\Schema::hasColumn('spots','long'))     { $data['long'] = $validated['lng'] ?? null; }
        elseif (\Schema::hasColumn('spots','longitude')){ $data['longitude'] = $validated['lng'] ?? null; }

        $spot->update($data);

        return redirect()->route('spot.index')->with('success', 'Spot berhasil diupdate.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Spot $spot)
    {
        $name = $spot->name;

        if ($spot->image_path && Storage::disk('public')->exists($spot->image_path)) {
            Storage::disk('public')->delete($spot->image_path);
        }

        $spot->delete();

        return to_route('spot.index')->with('success', 'Spot "'.$name.'" deleted');
    }

    /**
     * Serve GeoJSON for all spots (for Leaflet layers).
     */
    public function geojson()
    {
        $features = Spot::query()->get()->map(function(Spot $spot) {
            return [
                'type' => 'Feature',
                'properties' => [
                    'id' => $spot->id,
                    'name' => $spot->name,
                    'slug' => $spot->slug,
                    'category_id' => $spot->category_id,
                    'description' => $spot->description,
                    'image' => $spot->getImagePath(),
                ],
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float)$spot->lng, (float)$spot->lat],
                ],
            ];
        })->values()->all();

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features,
        ]);
    }
}
