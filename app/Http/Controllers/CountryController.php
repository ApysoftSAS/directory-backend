<?php

namespace App\Http\Controllers;

use App\Models\Country;
use Illuminate\Http\Request;

class CountryController extends Controller
{
    public function index()
    {
        return response()->json(Country::with('cities')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:countries,name',
            'code' => 'nullable|string|max:5',
            'active' => 'boolean',
        ]);

        $country = Country::create($validated);
        return response()->json($country, 201);
    }

    public function show(Country $country)
    {
        $country->load('cities');
        return response()->json($country);
    }

    public function update(Request $request, Country $country)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255|unique:countries,name,' . $country->id,
            'code' => 'nullable|string|max:5',
            'active' => 'boolean',
        ]);

        $country->update($validated);
        return response()->json($country);
    }

    public function destroy(Country $country)
    {
        if ($country->cities()->exists()) {
            return response()->json([
                'error' => 'No se puede eliminar el país porque tiene ciudades asociadas.'
            ], 409);
        }

        $country->delete();
        return response()->json(null, 204);
    }
}
