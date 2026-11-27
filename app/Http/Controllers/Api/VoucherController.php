<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\MerchantProduct;
use App\Models\MerchantVoucher;
use App\Models\UserVoucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    /**
     * GET /api/vouchers/my
     * Daftar voucher yang dimiliki user dan masih berlaku
     */
    public function myVouchers(Request $request): JsonResponse
    {
        $user = $request->user();

        $userVouchers = UserVoucher::with([
            'voucher.merchant:id,code,name,logo_url',
            'voucher.category:id,code,name,color_hex',
        ])
            ->where('user_id', $user->id)
            ->available()
            ->orderBy('expires_at')
            ->orderBy('id', 'desc')
            ->get()
            ->map(fn($uv) => [
                'id'              => $uv->id,
                'voucher_id'      => $uv->voucher_id,
                'code'            => $uv->voucher->code,
                'title'           => $uv->voucher->title,
                'description'     => $uv->voucher->description,
                'discount_type'   => $uv->voucher->discount_type,
                'discount_amount' => (float) $uv->voucher->discount_amount,
                'min_transaction' => (float) $uv->voucher->min_transaction,
                'max_discount'    => $uv->voucher->max_discount ? (float) $uv->voucher->max_discount : null,
                'merchant'        => $uv->voucher->merchant ? [
                    'id'   => $uv->voucher->merchant->id,
                    'code' => $uv->voucher->merchant->code,
                    'name' => $uv->voucher->merchant->name,
                ] : null,
                'category'        => $uv->voucher->category ? [
                    'id'        => $uv->voucher->category->id,
                    'code'      => $uv->voucher->category->code,
                    'name'      => $uv->voucher->category->name,
                    'color_hex' => $uv->voucher->category->color_hex,
                ] : null,
                'expires_at'      => $uv->expires_at?->format('Y-m-d H:i:s'),
                'is_used'         => (bool) $uv->is_used,
            ]);

        return response()->json([
            'status' => true,
            'data'   => $userVouchers,
        ]);
    }

    /**
     * GET /api/vouchers/available
     * Daftar voucher umum yang aktif dan dapat diklaim
     */
    public function availableVouchers(Request $request): JsonResponse
    {
        $user = $request->user();

        $vouchers = MerchantVoucher::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now());
            })
            ->with([
                'merchant:id,code,name,logo_url',
                'category:id,code,name,color_hex',
            ])
            ->orderBy('id', 'desc')
            ->get();

        $claimedVoucherIds = UserVoucher::where('user_id', $user->id)
            ->available()
            ->pluck('voucher_id')
            ->toArray();

        $mapped = $vouchers->map(fn($v) => [
            'id'              => $v->id,
            'code'            => $v->code,
            'title'           => $v->title,
            'description'     => $v->description,
            'discount_type'   => $v->discount_type,
            'discount_amount' => (float) $v->discount_amount,
            'min_transaction' => (float) $v->min_transaction,
            'max_discount'    => $v->max_discount ? (float) $v->max_discount : null,
            'quota'           => (int) $v->quota,
            'merchant'        => $v->merchant ? [
                'id'   => $v->merchant->id,
                'name' => $v->merchant->name,
            ] : null,
            'category'        => $v->category ? [
                'id'   => $v->category->id,
                'name' => $v->category->name,
            ] : null,
            'end_date'        => $v->end_date?->format('Y-m-d H:i:s'),
            'is_claimed'      => in_array($v->id, $claimedVoucherIds),
        ]);

        return response()->json([
            'status' => true,
            'data'   => $mapped,
        ]);
    }

    /**
     * POST /api/vouchers/claim
     * User mengklaim voucher publik
     */
    public function claimVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'voucher_id' => 'required|integer|exists:merchant_vouchers,id',
        ]);

        $user = $request->user();
        $voucher = MerchantVoucher::findOrFail($validated['voucher_id']);

        if (!$voucher->is_active) {
            return response()->json(['status' => false, 'message' => 'Voucher sudah tidak aktif.'], 422);
        }

        if ($voucher->end_date && $voucher->end_date < now()) {
            return response()->json(['status' => false, 'message' => 'Voucher sudah kadaluarsa.'], 422);
        }

        // Cek apakah user sudah punya voucher aktif ini
        $alreadyClaimed = UserVoucher::where('user_id', $user->id)
            ->where('voucher_id', $voucher->id)
            ->available()
            ->exists();

        if ($alreadyClaimed) {
            return response()->json(['status' => false, 'message' => 'Kamu sudah mengklaim voucher ini.'], 422);
        }

        $userVoucher = UserVoucher::create([
            'user_id'    => $user->id,
            'voucher_id' => $voucher->id,
            'is_used'    => false,
            'expires_at' => $voucher->end_date ?? now()->addDays(14),
        ]);

        return response()->json([
            'status'  => true,
            'message' => "Voucher '{$voucher->title}' berhasil diklaim!",
            'data'    => $userVoucher,
        ]);
    }

    /**
     * POST /api/vouchers/calculate
     * Hitung diskon yang didapat sebelum pembayaran
     */
    public function calculate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_voucher_id' => 'required|integer|exists:user_vouchers,id',
            'merchant_id'     => 'required|integer|exists:merchants,id',
            'product_id'      => 'required|integer|exists:merchant_products,id',
        ]);

        $user = $request->user();
        $userVoucher = UserVoucher::with('voucher')->where('user_id', $user->id)->findOrFail($validated['user_voucher_id']);

        if ($userVoucher->is_used) {
            return response()->json(['status' => false, 'message' => 'Voucher sudah digunakan.'], 422);
        }

        if ($userVoucher->expires_at && $userVoucher->expires_at < now()) {
            return response()->json(['status' => false, 'message' => 'Voucher sudah kadaluarsa.'], 422);
        }

        $merchant = Merchant::findOrFail($validated['merchant_id']);
        $product  = MerchantProduct::findOrFail($validated['product_id']);
        $voucher  = $userVoucher->voucher;

        // Cek syarat voucher
        if ($voucher->merchant_id && $voucher->merchant_id !== $merchant->id) {
            return response()->json(['status' => false, 'message' => 'Voucher ini tidak berlaku untuk merchant ini.'], 422);
        }

        if ($voucher->merchant_category_id && $voucher->merchant_category_id !== $merchant->merchant_category_id) {
            return response()->json(['status' => false, 'message' => 'Voucher ini tidak berlaku untuk kategori merchant ini.'], 422);
        }

        if ($product->selling_price < $voucher->min_transaction) {
            return response()->json([
                'status'  => false,
                'message' => 'Minimal transaksi untuk voucher ini adalah Rp ' . number_format($voucher->min_transaction, 0, ',', '.'),
            ], 422);
        }

        $discount = 0;
        if ($voucher->discount_type === 'percentage') {
            $discount = ($product->selling_price * $voucher->discount_amount) / 100;
            if ($voucher->max_discount && $discount > $voucher->max_discount) {
                $discount = (float) $voucher->max_discount;
            }
        } else {
            $discount = (float) $voucher->discount_amount;
        }

        $discount = min($discount, (float) $product->selling_price);
        $finalProductPrice = max(0, (float) $product->selling_price - $discount);
        $totalAmount = $finalProductPrice + (float) $product->admin_fee;

        return response()->json([
            'status' => true,
            'data'   => [
                'product_price'   => (float) $product->selling_price,
                'admin_fee'       => (float) $product->admin_fee,
                'discount_amount' => $discount,
                'total_amount'    => $totalAmount,
                'voucher_title'   => $voucher->title,
            ],
        ]);
    }
}
