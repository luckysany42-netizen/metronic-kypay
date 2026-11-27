<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyCheckin;
use App\Models\MerchantVoucher;
use App\Models\Transaction;
use App\Models\UserVoucher;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DailyLoginController extends Controller
{
    private const REWARDS = [
        1 => ['type' => 'balance', 'amount' => 500,   'label' => 'Rp 500'],
        2 => ['type' => 'balance', 'amount' => 1000,  'label' => 'Rp 1.000'],
        3 => ['type' => 'balance', 'amount' => 1500,  'label' => 'Rp 1.500'],
        4 => ['type' => 'balance', 'amount' => 2000,  'label' => 'Rp 2.000'],
        5 => ['type' => 'balance', 'amount' => 2500,  'label' => 'Rp 2.500'],
        6 => ['type' => 'balance', 'amount' => 3000,  'label' => 'Rp 3.000'],
        7 => ['type' => 'voucher', 'amount' => 5000,  'label' => 'Rp 5.000 + Voucher Diskon'],
    ];

    /**
     * GET /api/daily-login/status
     * Status check-in hari ini dan streak 7 hari
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        $todayCheckin = DailyCheckin::where('user_id', $user->id)
            ->whereDate('checkin_date', $today)
            ->first();

        $yesterdayCheckin = DailyCheckin::where('user_id', $user->id)
            ->whereDate('checkin_date', $yesterday)
            ->first();

        // Tentukan streak saat ini
        if ($todayCheckin) {
            $currentStreak = $todayCheckin->streak_day;
        } elseif ($yesterdayCheckin) {
            $currentStreak = ($yesterdayCheckin->streak_day >= 7) ? 1 : ($yesterdayCheckin->streak_day + 1);
        } else {
            $currentStreak = 1;
        }

        $schedule = [];
        for ($day = 1; $day <= 7; $day++) {
            $reward = self::REWARDS[$day];
            $status = 'locked';

            if ($todayCheckin) {
                if ($day <= $todayCheckin->streak_day) {
                    $status = 'claimed';
                }
            } else {
                if ($day < $currentStreak) {
                    $status = 'claimed';
                } elseif ($day === $currentStreak) {
                    $status = 'available';
                }
            }

            $schedule[] = [
                'day'         => $day,
                'reward_type' => $reward['type'],
                'amount'      => $reward['amount'],
                'label'       => $reward['label'],
                'status'      => $status,
            ];
        }

        $history = DailyCheckin::where('user_id', $user->id)
            ->orderBy('checkin_date', 'desc')
            ->limit(7)
            ->get();

        return response()->json([
            'status'  => true,
            'data'    => [
                'checked_in_today' => (bool) $todayCheckin,
                'current_streak'   => $currentStreak,
                'schedule'         => $schedule,
                'today_reward'     => self::REWARDS[$currentStreak],
                'history'          => $history,
            ],
        ]);
    }

    /**
     * POST /api/daily-login/claim
     * Klaim reward login harian
     */
    public function claim(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        $todayCheckin = DailyCheckin::where('user_id', $user->id)
            ->whereDate('checkin_date', $today)
            ->first();

        if ($todayCheckin) {
            return response()->json([
                'status'  => false,
                'message' => 'Anda sudah melakukan check-in hari ini. Kembali lagi besok ya!',
            ], 422);
        }

        $yesterdayCheckin = DailyCheckin::where('user_id', $user->id)
            ->whereDate('checkin_date', $yesterday)
            ->first();

        $streakDay = 1;
        if ($yesterdayCheckin && $yesterdayCheckin->streak_day < 7) {
            $streakDay = $yesterdayCheckin->streak_day + 1;
        }

        $rewardConfig = self::REWARDS[$streakDay];
        $rewardAmount = (float) $rewardConfig['amount'];
        $rewardType   = $rewardConfig['type'];

        return DB::transaction(function () use ($user, $today, $streakDay, $rewardConfig, $rewardAmount, $rewardType) {
            $wallet = $user->wallet;
            if (!$wallet) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Wallet user tidak ditemukan.',
                ], 422);
            }

            $bonusVoucher = null;
            if ($streakDay === 7) {
                // Hari ke-7: Dapatkan bonus voucher merchant aktif
                $voucher = MerchantVoucher::where('is_active', true)
                    ->where(function ($q) {
                        $q->whereNull('end_date')->orWhere('end_date', '>=', now());
                    })
                    ->first();

                if (!$voucher) {
                    // Buat voucher default jika belum ada
                    $voucher = MerchantVoucher::create([
                        'code'            => 'CHECKIN7-' . strtoupper(substr(uniqid(), -4)),
                        'title'           => 'Voucher Spesial Check-In 7 Hari',
                        'description'     => 'Diskon Rp 5.000 untuk transaksi merchant apa saja',
                        'discount_type'   => 'fixed',
                        'discount_amount' => 5000,
                        'min_transaction' => 10000,
                        'quota'           => 1000,
                        'is_active'       => true,
                    ]);
                }

                $userVoucher = UserVoucher::create([
                    'user_id'    => $user->id,
                    'voucher_id' => $voucher->id,
                    'is_used'    => false,
                    'expires_at' => now()->addDays(7),
                ]);

                $bonusVoucher = [
                    'id'          => $voucher->id,
                    'title'       => $voucher->title,
                    'code'        => $voucher->code,
                    'description' => $voucher->description,
                ];
            }

            // Tambah saldo wallet
            $balanceBefore = (float) $wallet->balance;
            $wallet->increment('balance', $rewardAmount);
            $wallet->update(['last_transaction_at' => now()]);

            // Catat transaksi
            Transaction::create([
                'transaction_number' => Transaction::generateTransactionNumber(),
                'type'               => 'top_up',
                'wallet_id'          => $wallet->id,
                'related_wallet_id'  => null,
                'amount'             => $rewardAmount,
                'balance_before'     => $balanceBefore,
                'balance_after'      => $balanceBefore + $rewardAmount,
                'fee'                => 0,
                'status'             => 'success',
                'description'        => "Reward Login Harian (Hari ke-{$streakDay})",
                'reference_type'     => 'daily_checkin',
                'reference_id'       => null,
            ]);

            // Catat checkin
            $checkin = DailyCheckin::create([
                'user_id'       => $user->id,
                'checkin_date'  => $today,
                'streak_day'    => $streakDay,
                'reward_type'   => $rewardType,
                'reward_amount' => $rewardAmount,
                'voucher_id'    => $bonusVoucher ? $bonusVoucher['id'] : null,
            ]);

            return response()->json([
                'status'  => true,
                'message' => "Selamat! Check-in hari ke-{$streakDay} berhasil. Kamu mendapatkan {$rewardConfig['label']}!",
                'data'    => [
                    'checkin'       => $checkin,
                    'streak_day'    => $streakDay,
                    'reward_amount' => $rewardAmount,
                    'bonus_voucher' => $bonusVoucher,
                    'new_balance'   => $balanceBefore + $rewardAmount,
                ],
            ]);
        });
    }
}
