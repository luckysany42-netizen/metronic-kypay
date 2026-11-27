<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class WalletController extends Controller
{
    public function show(Request $request)
    {
        $user   = $request->user();
        $wallet = $user->wallet()->with('user:id,name,email,avatar')->first();

        if (!$wallet) {
            return response()->json([
                'success' => false,
                'message' => 'Wallet belum dibuat. Silakan hubungi admin.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'wallet_number'        => $wallet->wallet_number,
                'wallet_name'          => $wallet->wallet_name,
                'balance'              => (float) $wallet->balance,
                'locked_balance'       => (float) $wallet->locked_balance,
                'available_balance'    => (float) ($wallet->balance - $wallet->locked_balance),
                'status'               => $wallet->status,
                'pin_set'              => (bool) $wallet->pin_set,
                'daily_transfer_limit' => (float) $wallet->daily_transfer_limit,
                'daily_topup_limit'    => (float) $wallet->daily_topup_limit,
                'last_transaction_at'  => $wallet->last_transaction_at,
            ],
        ]);
    }

    public function transactions(Request $request)
    {
        $user   = $request->user();
        $wallet = $user->wallet;

        if (!$wallet) {
            return response()->json(['success' => false, 'message' => 'Wallet tidak ditemukan.'], 404);
        }

        $query = $wallet->transactions()
            ->with('relatedWallet.user:id,name,avatar');

        // Filter by type if provided
        $type = $request->query('type');
        if ($type) {
            switch ($type) {
                case 'top_up':
                    $query->topUps();
                    break;
                case 'transfer_in':
                    $query->transferIn();
                    break;
                case 'transfer_out':
                    $query->transferOut();
                    break;
                case 'transfer':
                    $query->transfers();
                    break;
                case 'payment':
                    $query->payments();
                    break;
            }
        }

        $transactions = $query->latest()
            ->paginate(15);

        $mapped = $transactions->getCollection()->map(function ($trx) {
            return [
                'id'                 => $trx->id,
                'transaction_number' => $trx->transaction_number,
                'type'               => $trx->type,
                'type_label'         => $trx->type_label ?? $trx->type,
                'amount'             => (float) $trx->amount,
                'fee'                => (float) $trx->fee,
                'balance_before'     => (float) $trx->balance_before,
                'balance_after'      => (float) $trx->balance_after,
                'status'             => $trx->status,
                'description'        => $trx->description,
                'note'               => $trx->note,
                'is_credit'          => $trx->isCredit(),
                'related_user'       => $trx->relatedWallet?->user ? [
                    'name'   => $trx->relatedWallet->user->name,
                    'avatar' => $trx->relatedWallet->user->avatar,
                ] : null,
                'created_at' => $trx->created_at,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $mapped,
            'meta'    => [
                'current_page' => $transactions->currentPage(),
                'last_page'    => $transactions->lastPage(),
                'total'        => $transactions->total(),
            ],
        ]);
    }

    /**
     * POST /api/wallet/set-pin
     * FIX: cek pin_set dari DB bukan dari request body
     */
    public function setPin(Request $request)
    {
        $user   = $request->user();
        $wallet = $user->wallet;

        if (!$wallet) {
            return response()->json(['success' => false, 'message' => 'Wallet tidak ditemukan.'], 404);
        }

        // Validasi dinamis — current_pin hanya wajib jika PIN sudah ada di DB
        $rules = [
            'pin'              => 'required|string|size:6|regex:/^[0-9]{6}$/',
            'pin_confirmation' => 'required|same:pin',
        ];

        if ($wallet->pin_set) {
            $rules['current_pin'] = 'required|string|size:6';
        }

        $request->validate($rules);

        // Verifikasi PIN lama
        if ($wallet->pin_set) {
            if (!$wallet->verifyPin($request->current_pin)) {
                return response()->json([
                    'success' => false,
                    'message' => 'PIN saat ini tidak valid.',
                ], 422);
            }
        }

        $isNew = !$wallet->pin_set;

        $wallet->update([
            'pin'     => Hash::make($request->pin),
            'pin_set' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => $isNew ? 'PIN berhasil dibuat.' : 'PIN berhasil diperbarui.',
        ]);
    }

    public function verifyPin(Request $request)
    {
        $request->validate([
            'pin' => 'required|string|size:6',
        ]);

        $wallet = $request->user()->wallet;

        if (!$wallet || !$wallet->pin_set) {
            return response()->json([
                'success' => false,
                'message' => 'PIN belum diset. Silakan buat PIN terlebih dahulu.',
            ], 422);
        }

        $valid = $wallet->verifyPin($request->pin);

        return response()->json([
            'success' => $valid,
            'message' => $valid ? 'PIN valid.' : 'PIN tidak valid.',
        ], $valid ? 200 : 422);
    }

    public function findByNumber(Request $request, string $walletNumber)
    {
        $myWallet = $request->user()->wallet;

        if ($myWallet && $myWallet->wallet_number === $walletNumber) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak bisa transfer ke wallet sendiri.',
            ], 422);
        }

        $wallet = Wallet::where('wallet_number', $walletNumber)
            ->where('status', 'active')
            ->with('user:id,name,avatar')
            ->first();

        if (!$wallet) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor wallet tidak ditemukan atau tidak aktif.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'wallet_number' => $wallet->wallet_number,
                'wallet_name'   => $wallet->wallet_name,
                'owner_name'    => $wallet->user->name,
                'owner_avatar'  => $wallet->user->avatar,
            ],
        ]);
    }

    /**
     * POST /api/wallet/set-initial-pin
     * Khusus saat register — token dikirim via body (belum login)
     */
    public function setInitialPin(Request $request)
    {
        // Ambil user dari api_token di body (karena belum login / tidak ada header)
        $token = $request->input('api_token');
        if (!$token) {
            return response()->json(['success' => false, 'message' => 'Token tidak ditemukan.'], 401);
        }

        $user = \App\Models\User::where('api_token', $token)->first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Token tidak valid.'], 401);
        }

        $wallet = $user->wallet;
        if (!$wallet) {
            return response()->json(['success' => false, 'message' => 'Wallet tidak ditemukan.'], 404);
        }

        if ($wallet->pin_set) {
            return response()->json(['success' => false, 'message' => 'PIN sudah pernah dibuat. Gunakan fitur Ganti PIN.'], 422);
        }

        $request->validate([
            'pin'              => 'required|string|size:6|regex:/^[0-9]{6}$/',
            'pin_confirmation' => 'required|same:pin',
        ]);

        $wallet->update([
            'pin'     => \Illuminate\Support\Facades\Hash::make($request->pin),
            'pin_set' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'PIN berhasil dibuat. Silakan masuk.',
        ]);
    }

    public function allTransactions(Request $request)
    {
        $user   = $request->user();
        $wallet = $user->wallet;

        // Wallet transactions
        $walletTrx = $wallet ? $wallet->transactions()
            ->with('relatedWallet.user:id,name,avatar')
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn($t) => [
                'id'                    => $t->id,
                'transaction_number'    => $t->transaction_number,
                'type'                  => $t->type,
                'type_label'            => $t->type_label ?? $t->type,
                'source'                => 'wallet',
                'description'           => $t->description,
                'amount'                => (float) $t->amount,
                'fee'                   => (float) $t->fee,
                'note'                  => $t->note,
                'is_credit'             => in_array($t->type, ['top_up','transfer_in']),
                'status'                => $t->status,
                'related_user'          => $t->relatedWallet?->user ? [
                    'name'   => $t->relatedWallet->user->name,
                    'avatar' => $t->relatedWallet->user->avatar,
                ] : null,
                'related_wallet_number' => $t->relatedWallet?->wallet_number,
                'created_at'            => $t->created_at,
            ])->toArray() : [];

        // Merchant transactions
        $merchantTrx = \App\Models\MerchantTransaction::where('user_id', $user->id)
            ->with(['merchant:id,name', 'product:id,name'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn($t) => [
                'id'                 => $t->id,
                'transaction_number' => $t->reference_number ?? ('TRX-M-' . $t->id),
                'type'               => 'payment',
                'type_label'         => $t->merchant->name ?? 'Layanan Digital',
                'merchant_name'      => $t->merchant->name ?? 'Layanan Digital',
                'product_name'       => $t->product->name ?? '',
                'input_value'        => $t->target_number ?? $t->input_value ?? '',
                'source'             => 'merchant',
                'description'        => ($t->merchant->name ?? '') . ' - ' . ($t->product->name ?? ''),
                'amount'             => (float) $t->total_amount,
                'total_amount'       => (float) $t->total_amount,
                'is_credit'          => false,
                'status'             => $t->status,
                'status_label'       => $t->status_label ?? $t->status,
                'created_at'         => $t->created_at,
            ])->toArray();

        // Gabung dan sort by tanggal terbaru, dibatasi maksimal 10 transaksi
        $merged = collect(array_merge($walletTrx, $merchantTrx))
            ->sortByDesc('created_at')
            ->take(10)
            ->values();

        return response()->json([
            'status' => true,
            'data'   => $merged,
        ]);
    }

}