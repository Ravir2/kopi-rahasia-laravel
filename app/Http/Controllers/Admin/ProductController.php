<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Services\ActivityLogger;
use App\Services\ProductImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductImageService $images,
        private readonly ActivityLogger $logger
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', '');
        $status = (string) $request->query('status', '');

        $query = Product::query()->latest();

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped): void {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('description', 'like', "%{$escaped}%");
            });
        }

        if ($category !== '' && array_key_exists($category, config('kopi.categories', []))) {
            $query->where('category', $category);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $products = $query->paginate(10)->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => config('kopi.categories', []),
            'search' => $search,
            'selectedCategory' => $category,
            'selectedStatus' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'categories' => config('kopi.categories', []),
            'legacyImages' => $this->images->legacyOptions(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $imagePath = $this->images->resolveForSave(
            uploadedFile: $request->file('image'),
            legacyImagePath: $request->input('legacy_image'),
            fallbackPath: null
        );

        $product = Product::create([
            'name' => $request->string('name')->trim()->toString(),
            'slug' => Product::generateUniqueSlug($request->string('name')->trim()->toString()),
            'category' => $request->string('category')->toString(),
            'price' => $request->input('price'),
            'description' => $request->input('description'),
            'image_path' => $imagePath,
            'is_active' => $request->boolean('is_active', true),
            'is_featured' => $request->boolean('is_featured', false),
        ]);

        $this->logger->log(
            action: 'product.created',
            description: "Produk baru ditambahkan: {$product->name}.",
            subject: $product,
            properties: ['price' => (float) $product->price, 'category' => $product->category],
            request: $request
        );

        return redirect()->route('admin.products.index')
            ->with('success', "Produk \"{$product->name}\" berhasil ditambahkan.");
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product,
            'categories' => config('kopi.categories', []),
            'legacyImages' => $this->images->legacyOptions(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $oldImagePath = $product->image_path;
        $newImagePath = $this->images->resolveForSave(
            uploadedFile: $request->file('image'),
            legacyImagePath: $request->input('legacy_image'),
            fallbackPath: $oldImagePath
        );

        $name = $request->string('name')->trim()->toString();
        $product->update([
            'name' => $name,
            'slug' => $product->name !== $name ? Product::generateUniqueSlug($name, $product->id) : $product->slug,
            'category' => $request->string('category')->toString(),
            'price' => $request->input('price'),
            'description' => $request->input('description'),
            'image_path' => $newImagePath,
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        if ($oldImagePath !== $newImagePath) {
            $this->images->deleteIfUnused($oldImagePath, $product->id);
        }

        $this->logger->log(
            action: 'product.updated',
            description: "Produk diperbarui: {$product->name}.",
            subject: $product,
            properties: ['price' => (float) $product->price, 'is_active' => $product->is_active],
            request: $request
        );

        return redirect()->route('admin.products.index')
            ->with('success', "Produk \"{$product->name}\" berhasil diperbarui.");
    }

    public function toggleActive(Request $request, Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);
        $state = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';

        $this->logger->log(
            action: 'product.toggled',
            description: "Produk \"{$product->name}\" {$state}.",
            subject: $product,
            properties: ['is_active' => $product->is_active],
            request: $request
        );

        return back()->with('success', "Produk \"{$product->name}\" berhasil {$state}.");
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $name = $product->name;
        $product->delete();

        $this->logger->log(
            action: 'product.deleted',
            description: "Produk dihapus (soft delete): {$name}.",
            subject: $product,
            request: $request
        );

        return redirect()->route('admin.products.index')
            ->with('success', "Produk \"{$name}\" berhasil dihapus.");
    }
}
