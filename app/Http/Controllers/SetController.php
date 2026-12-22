<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSetRequest;
use App\Http\Requests\UpdateSetRequest;
use App\Models\Set;
use App\Models\Tcg;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SetController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Set::class)]
    public function index()
    {
        $sets = Set::with('tcg')->get();

        return Inertia::render('sets/index', [
            'sets' => $sets,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    #[Authorize('create', Set::class)]
    public function create()
    {
        return Inertia::render('sets/create', [
            'tcgs' => Tcg::all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSetRequest $request)
    {
        $data = $request->safe()->except(['logo']);
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('set-logos', 'public');
        }
        Set::create($data);

        return redirect()
            ->route('sets.index')
            ->with('success', 'Le nouveau set a bien été ajouté !');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Set $set)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    #[Authorize('update', 'set')]
    public function edit(Request $request, Set $set)
    {
        $set->load('tcg');

        return Inertia::render('sets/edit', [
            'set' => $set,
            'tcgs' => Tcg::all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSetRequest $request, Set $set)
    {
        $data = $request->safe()->except(['logo']);
        if ($request->hasFile('logo')) {
            if ($set->logo_path) {
                Storage::disk('public')->delete($set->logo_path);
            }

            $data['logo_path'] = $request->file('logo')->store('set-logos', 'public');
        }
        $set->update($data);

        return redirect()
            ->route('sets.index')
            ->with('success', 'Set modifié avec succès !');
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'set')]
    public function destroy(Request $request, Set $set)
    {
        if ($set->logo_path) {
            Storage::disk('public')->delete($set->logo_path);
        }
        $set->delete();

        return redirect()
            ->route('sets.index')
            ->with('success', 'Le set a bien été supprimé !');
    }
}
