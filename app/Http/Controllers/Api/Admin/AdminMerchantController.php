<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\MerchantCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class AdminMerchantController extends Controller
{
    /**
     * GET /api/admin/merchants
     * Daftar semua merchant (dengan filter kategori & search)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Merchant::with('category:id,code,name,color_hex')
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($request->filled('category_id')) {
            $query->where('merchant_category_id', $request->category_id);
        }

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

        if ($request->has('is_featured') && $request->is_featured !== '') {
            $query->where('is_featured', filter_var($request->is_featured, FILTER_VALIDATE_BOOLEAN));
        }

        $merchants = $query->get()->map(fn($m) => $this->formatMerchant($m));

        return response()->json([
            'success' => true,
            'data'    => $merchants,
        ]);
    }

    /**
     * POST /api/admin/merchants
     * Buat merchant baru
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'merchant_category_id' => 'required|integer|exists:merchant_categories,id',
            'code'                 => 'required|string|max:50|unique:merchants,code',
            'name'                 => 'required|string|max:100',
            'logo'                 => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:2048',
            'input_type'           => 'required|in:phone_number,game_id,customer_number,account_number',
            'input_label'          => 'required|string|max:50',
            'input_hint'           => 'required|string|max:100',
            'input_prefix'         => 'nullable|string|max:10',
            'input_min_length'     => 'nullable|integer|min:1|max:50',
            'input_max_length'     => 'nullable|integer|min:1|max:100',
            'has_inquiry'          => 'nullable|boolean',
            'is_active'            => 'nullable|boolean',
            'is_featured'          => 'nullable|boolean',
            'sort_order'           => 'nullable|integer',
        ]);

        $data = $validated;
        $data['code'] = strtoupper(trim($data['code']));
        $data['has_inquiry'] = filter_var($request->input('has_inquiry', false), FILTER_VALIDATE_BOOLEAN);
        $data['is_active']   = filter_var($request->input('is_active', true), FILTER_VALIDATE_BOOLEAN);
        $data['is_featured'] = filter_var($request->input('is_featured', false), FILTER_VALIDATE_BOOLEAN);
        $data['sort_order']  = (int) ($request->input('sort_order', 0));
        $data['input_min_length'] = (int) ($request->input('input_min_length', 5));
        $data['input_max_length'] = (int) ($request->input('input_max_length', 20));

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $destination = public_path('uploads/kypay/merchant-logos');
            if (!File::exists($destination)) {
                File::makeDirectory($destination, 0755, true);
            }
            $file->move($destination, $filename);
            $data['logo_url'] = $filename;
        }

        unset($data['logo']);

        $merchant = Merchant::create($data);
        $merchant->load('category:id,code,name,color_hex');

        return response()->json([
            'success' => true,
            'message' => 'Merchant berhasil ditambahkan.',
            'data'    => $this->formatMerchant($merchant),
        ], 201);
    }

    /**
     * GET /api/admin/merchants/{id}
     * Detail merchant
     */
    public function show(int $id): JsonResponse
    {
        $merchant = Merchant::with('category:id,code,name,color_hex')
            ->withCount('products')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $this->formatMerchant($merchant),
        ]);
    }

    /**
     * PUT/POST /api/admin/merchants/{id}
     * Update merchant
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $merchant = Merchant::findOrFail($id);

        $validated = $request->validate([
            'merchant_category_id' => 'required|integer|exists:merchant_categories,id',
            'code'                 => 'required|string|max:50|unique:merchants,code,' . $id,
            'name'                 => 'required|string|max:100',
            'logo'                 => 'nullable|image|mimes:jpg,jpeg,png,svg,webp|max:2048',
            'remove_logo'          => 'nullable|string',
            'input_type'           => 'required|in:phone_number,game_id,customer_number,account_number',
            'input_label'          => 'required|string|max:50',
            'input_hint'           => 'required|string|max:100',
            'input_prefix'         => 'nullable|string|max:10',
            'input_min_length'     => 'nullable|integer|min:1|max:50',
            'input_max_length'     => 'nullable|integer|min:1|max:100',
            'has_inquiry'          => 'nullable|boolean',
            'is_active'            => 'nullable|boolean',
            'is_featured'          => 'nullable|boolean',
            'sort_order'           => 'nullable|integer',
        ]);

        $data = $validated;
        $data['code'] = strtoupper(trim($data['code']));
        $data['has_inquiry'] = filter_var($request->input('has_inquiry', $merchant->has_inquiry), FILTER_VALIDATE_BOOLEAN);
        $data['is_active']   = filter_var($request->input('is_active', $merchant->is_active), FILTER_VALIDATE_BOOLEAN);
        $data['is_featured'] = filter_var($request->input('is_featured', $merchant->is_featured), FILTER_VALIDATE_BOOLEAN);
        $data['sort_order']  = (int) ($request->input('sort_order', $merchant->sort_order));
        $data['input_min_length'] = (int) ($request->input('input_min_length', $merchant->input_min_length));
        $data['input_max_length'] = (int) ($request->input('input_max_length', $merchant->input_max_length));

        if ($request->input('remove_logo') === '1') {
            if ($merchant->logo_url && !str_starts_with($merchant->logo_url, 'http')) {
                $oldPath = public_path('uploads/kypay/merchant-logos/' . $merchant->logo_url);
                if (File::exists($oldPath)) {
                    File::delete($oldPath);
                }
            }
            $data['logo_url'] = null;
        }

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $destination = public_path('uploads/kypay/merchant-logos');
            if (!File::exists($destination)) {
                File::makeDirectory($destination, 0755, true);
            }
            $file->move($destination, $filename);
            $data['logo_url'] = $filename;
        }

        unset($data['logo'], $data['remove_logo']);

        $merchant->update($data);
        $merchant->load('category:id,code,name,color_hex');

        return response()->json([
            'success' => true,
            'message' => 'Merchant berhasil diperbarui.',
            'data'    => $this->formatMerchant($merchant),
        ]);
    }

    /**
     * DELETE /api/admin/merchants/{id}
     * Hapus merchant
     */
    public function destroy(int $id): JsonResponse
    {
        $merchant = Merchant::withCount('transactions')->findOrFail($id);

        if ($merchant->transactions_count > 0) {
            return response()->json([
                'success' => false,
                'message' => "Merchant memiliki {$merchant->transactions_count} transaksi dan tidak dapat dihapus. Anda dapat menonaktifkannya.",
            ], 422);
        }

        if ($merchant->logo_url && !str_starts_with($merchant->logo_url, 'http')) {
            $path = public_path('uploads/kypay/merchant-logos/' . $merchant->logo_url);
            if (File::exists($path)) {
                File::delete($path);
            }
        }

        $merchant->delete();

        return response()->json([
            'success' => true,
            'message' => 'Merchant berhasil dihapus.',
        ]);
    }

    /**
     * Helper: Format merchant response dengan full logo URL
     */
    private function formatMerchant(Merchant $merchant): array
    {
        $logoUrl = null;
        if ($merchant->logo_url) {
            if (str_starts_with($merchant->logo_url, 'http://') || str_starts_with($merchant->logo_url, 'https://')) {
                $logoUrl = $merchant->logo_url;
            } else {
                $logoUrl = config('app.url') . '/uploads/kypay/merchant-logos/' . $merchant->logo_url;
            }
        }

        return [
            'id'                   => $merchant->id,
            'merchant_category_id' => $merchant->merchant_category_id,
            'code'                 => $merchant->code,
            'name'                 => $merchant->name,
            'logo_url'             => $logoUrl,
            'raw_logo_filename'    => $merchant->logo_url,
            'input_type'           => $merchant->input_type,
            'input_label'          => $merchant->input_label,
            'input_hint'           => $merchant->input_hint,
            'input_prefix'         => $merchant->input_prefix,
            'input_min_length'     => (int) $merchant->input_min_length,
            'input_max_length'     => (int) $merchant->input_max_length,
            'has_inquiry'          => (bool) $merchant->has_inquiry,
            'is_active'            => (bool) $merchant->is_active,
            'is_featured'          => (bool) $merchant->is_featured,
            'sort_order'           => (int) $merchant->sort_order,
            'products_count'       => (int) ($merchant->products_count ?? 0),
            'category'             => $merchant->category ? [
                'id'        => $merchant->category->id,
                'code'      => $merchant->category->code,
                'name'      => $merchant->category->name,
                'color_hex' => $merchant->category->color_hex,
            ] : null,
            'created_at'           => $merchant->created_at,
            'updated_at'           => $merchant->updated_at,
        ];
    }
}
