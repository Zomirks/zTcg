<?php

namespace App\Http\Controllers;

use App\Enums\Language;
use App\Enums\ProductType;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Models\Set;
use App\Models\Tcg;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Product::class)]
    public function index()
    {
        $products = Product::with('set.tcg')->get();

        return Inertia::render('products/index', array_merge(
            ['products' => $products],
            $this->enumProps(),
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    #[Authorize('create', Product::class)]
    public function create()
    {
        return Inertia::render('products/create', array_merge(
            [
                'sets' => Set::with('tcg')->orderBy('release_date', 'desc')->get(),
                'tcgs' => Tcg::all(),
            ],
            $this->enumProps(),
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request)
    {
        $data = $request->safe()->except(['image']);
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('product-images', 'public');
        }
        Product::create($data);

        return redirect()
            ->route('products.index')
            ->with('success', 'Le nouveau produit a bien été ajouté !');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    #[Authorize('update', 'product')]
    public function edit(Request $request, Product $product)
    {
        $product->load('set.tcg');

        return Inertia::render('products/edit', array_merge(
            [
                'product' => $product,
                'sets' => Set::with('tcg')->orderBy('release_date', 'desc')->get(),
                'tcgs' => Tcg::all(),
            ],
            $this->enumProps(),
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product)
    {
        $data = $request->safe()->except(['image']);

        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }

            $data['image_path'] = $request->file('image')
                ? $request->file('image')->store('product-images', 'public')
                : null;
        }

        $product->update($data);

        return redirect()
            ->route('products.index')
            ->with('success', 'Produit modifié avec succès !');
    }

    private function enumProps(): array
    {
        return [
            'productTypes' => ProductType::getOptions(),
            'languages' => Language::getOptions(),
        ];
    }

    /**
     * Remove the specified resource from storage.
     */
    #[Authorize('delete', 'product')]
    public function destroy(Request $request, Product $product)
    {
        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', 'Produit supprimé avec succès !');
    }
}
