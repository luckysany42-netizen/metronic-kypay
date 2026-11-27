<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\MerchantCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminMerchantCategoryController extends Controller
{
    /**
     * GET /api/admin/merchant-categories
     * Daftar semua kategori merchant
     */
    public function index(Request $request): JsonResponse
    {
        $query = MerchantCategory::withCount('merchants')->orderBy('sort_order')->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active') && $request->is_active !== '') {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $categories = $query->get()->map(fn($cat) => [
            'id'              => $cat->id,
            'code'            => $cat->code,
            'name'            => $cat->name,
            'icon_url'        => $cat->icon_url,
            'color_hex'       => $cat->color_hex,
            'is_active'       => (bool) $cat->is_active,
            'sort_order'      => (int) $cat->sort_order,
            'merchants_count' => (int) $cat->merchants_count,
            'created_at'      => $cat->created_at,
            'updated_at'      => $cat->updated_at,
        ]);

        return response()->json([
            'success' => true,
            'data'    => $categories,
        ]);
    }

    /**
     * POST /api/admin/merchant-categories
     * Buat kategori merchant baru
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code'       => 'required|string|max:50|unique:merchant_categories,code',
            'name'       => 'required|string|max:100',
            'icon_url'   => 'nullable|string|max:255',
            'color_hex'  => 'nullable|string|max:10',
            'is_active'  => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        $category = MerchantCategory::create([
            'code'       => strtolower(trim($validated['code'])),
            'name'       => trim($validated['name']),
            'icon_url'   => $validated['icon_url'] ?? null,
            'color_hex'  => $validated['color_hex'] ?? '#1A5CDB',
            'is_active'  => $validated['is_active'] ?? true,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kategori merchant berhasil ditambahkan.',
            'data'    => $category,
        ], 201);
    }

    /**
     * GET /api/admin/merchant-categories/{id}
     * Detail kategori merchant
     */
    public function show(int $id): JsonResponse
    {
        $category = MerchantCategory::withCount('merchants')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $category,
        ]);
    }

    /**
     * PUT/POST /api/admin/merchant-categories/{id}
     * Update kategori merchant
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $category = MerchantCategory::findOrFail($id);

        $validated = $request->validate([
            'code'       => 'required|string|max:50|unique:merchant_categories,code,' . $id,
            'name'       => 'required|string|max:100',
            'icon_url'   => 'nullable|string|max:255',
            'color_hex'  => 'nullable|string|max:10',
            'is_active'  => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        $category->update([
            'code'       => strtolower(trim($validated['code'])),
            'name'       => trim($validated['name']),
            'icon_url'   => $validated['icon_url'] ?? $category->icon_url,
            'color_hex'  => $validated['color_hex'] ?? $category->color_hex,
            'is_active'  => $validated['is_active'] ?? $category->is_active,
            'sort_order' => $validated['sort_order'] ?? $category->sort_order,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kategori merchant berhasil diperbarui.',
            'data'    => $category,
        ]);
    }

    /**
     * DELETE /api/admin/merchant-categories/{id}
     * Hapus kategori merchant
     */
    public function destroy(int $id): JsonResponse
    {
        $category = MerchantCategory::withCount('merchants')->findOrFail($id);

        if ($category->merchants_count > 0) {
            return response()->json([
                'success' => false,
                'message' => "Tidak dapat menghapus kategori ini karena masih memiliki {$category->merchants_count} merchant terkait.",
            ], 422);
        }

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kategori merchant berhasil dihapus.',
        ]);
    }
}
