<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\AuditLog;
use App\Models\DigitalEntitlement;
use App\Models\Order;
use App\Models\Product;
use App\Policies\OrderPolicy;
use App\Services\Auth\AdminAccess;
use App\Services\Auth\IranianMobile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController
{
    public function download(Request $request, string $token, OrderPolicy $orderPolicy): StreamedResponse|JsonResponse
    {
        // Keep private order tokens out of URLs and access logs.
        if ($request->query->has('orderToken') || $request->query->has('token')) {
            return response()->json([
                'error' => 'ارسال توکن خصوصی سفارش در آدرس URL مجاز نیست. از هدر X-Order-Token یا کوکی HttpOnly استفاده کنید.',
                'code' => 'ORDER_TOKEN_IN_URL_FORBIDDEN',
            ], 400);
        }

        $cleanToken = trim($token);
        if (! preg_match('/^dl_[a-f0-9]{16,96}$/i', $cleanToken)) {
            return response()->json([
                'error' => 'فرمت لینک دانلود معتبر نیست یا دسترسی غیرمجاز است.',
                'code' => 'INVALID_DOWNLOAD_TOKEN',
            ], 403);
        }

        $entitlement = DigitalEntitlement::find($cleanToken);

        if (! $entitlement) {
            return response()->json([
                'error' => 'لینک دانلود معتبر نیست یا دسترسی غیرمجاز است.',
                'code' => 'INVALID_DOWNLOAD_TOKEN',
            ], 403);
        }

        $order = Order::find($entitlement->order_id);
        if (! $order) {
            return response()->json(['error' => 'لینک دانلود معتبر نیست.', 'code' => 'INVALID_DOWNLOAD_TOKEN'], 403);
        }

        $user = $request->user();
        if (AdminAccess::verified($user, $request) && $user->must_change_password) {
            return response()->json(['error' => 'ابتدا رمز عبور مدیریت را تغییر دهید.', 'code' => 'PASSWORD_CHANGE_REQUIRED'], 403);
        }
        $headerToken = trim((string) ($request->header('X-Order-Token') ?? $request->bearerToken()));
        $providedToken = $headerToken ?: ($user === null ? (string) $request->cookie('wl_order_token_' . $order->id, '') : '');

        if (! $orderPolicy->view($user, $order, $providedToken)) {
            return $providedToken === ''
                ? response()->json(['error' => 'برای دانلود وارد حساب شوید یا سفارش را با کلید دسترسی بازیابی کنید.', 'code' => 'DOWNLOAD_AUTHORIZATION_REQUIRED'], 401)
                : response()->json(['error' => 'دسترسی به این فایل مجاز نیست.', 'code' => 'DOWNLOAD_OWNERSHIP_MISMATCH'], 403);
        }

        $providedOrderId = $request->header('X-Order-Id') ?? $request->query('orderId', '');
        $providedPhone = $request->header('X-Customer-Phone') ?? $request->query('phone', '');
        if (! is_string($providedOrderId) || ! is_string($providedPhone)) {
            return response()->json(['error' => 'اطلاعات سفارش معتبر نیست.', 'code' => 'INVALID_ORDER_DETAILS'], 422);
        }

        $phone = IranianMobile::normalize((string) $entitlement->customer_phone);
        if (trim($providedPhone) !== '' && (! $phone || $phone !== IranianMobile::normalize($providedPhone))) {
            return response()->json([
                'error' => 'شماره تماس مشتری با مالک این مجوز دانلود همخوانی ندارد.',
                'code' => 'WRONG_CUSTOMER_ENTITLEMENT',
            ], 403);
        }

        if (trim($providedOrderId) !== '' && ! hash_equals((string) $entitlement->order_id, trim($providedOrderId))) {
            return response()->json([
                'error' => 'شناسه سفارش ارسال‌شده با این مجوز دانلود همخوانی ندارد.',
                'code' => 'WRONG_ORDER_ENTITLEMENT',
            ], 403);
        }

        // Lock the order before the entitlement, matching refund reconciliation.
        $txResult = DB::transaction(function () use ($cleanToken, $order, $request): array {
            $currentOrder = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $currentOrder || $currentOrder->payment_status !== 'paid') {
                return ['status' => 403, 'code' => 'ORDER_NOT_PAID', 'error' => 'سفارش مرتبط پرداخت و نهایی نشده است.'];
            }
            /** @var DigitalEntitlement|null $locked */
            $locked = DigitalEntitlement::where('token', $cleanToken)->where('order_id', $order->id)->lockForUpdate()->first();
            if (! $locked || $locked->is_revoked) {
                return ['status' => 403, 'code' => 'DOWNLOAD_ACCESS_REVOKED', 'error' => 'دسترسی دانلود معتبر نیست.'];
            }

            if (! $locked->expires_at || $locked->expires_at->isPast()) {
                return [
                    'status' => 410,
                    'code' => 'DOWNLOAD_LINK_EXPIRED',
                    'error' => 'مهلت زمانی لینک دانلود به پایان رسیده است.',
                ];
            }

            if ($locked->downloads_used >= $locked->max_downloads) {
                return [
                    'status' => 429,
                    'code' => 'DOWNLOAD_QUOTA_EXCEEDED',
                    'error' => 'سقف مجاز تعداد دانلود این فایل تکمیل شده است.',
                ];
            }

            $product = Product::find($locked->product_id);
            $filePath = $product?->private_file_path ?: "{$locked->product_id}.pdf";

            if (! Storage::disk('private_downloads')->exists($filePath)) {
                return [
                    'status' => 404,
                    'code' => 'PRIVATE_FILE_NOT_FOUND',
                    'error' => 'فایل برنامه تمرینی در فضای خصوصی سرور یافت نشد (سهمیه دانلود شما کسر نشد).',
                ];
            }

            $locked->downloads_used = $locked->downloads_used + 1;
            $locked->save();

            $redactedToken = substr($cleanToken, 0, 10) . '...[REDACTED]';

            AuditLog::create([
                'action' => 'DIGITAL_ASSET_DOWNLOADED',
                'actor' => $locked->customer_phone,
                'ip_address' => (string) $request->ip(),
                'details' => "دانلود مجاز محصول {$locked->product_id} از سفارش {$order->id} با توکن {$redactedToken} ({$locked->downloads_used}/{$locked->max_downloads})",
                'created_at' => now(),
            ]);

            return [
                'status' => 200,
                'filePath' => $filePath,
                'productId' => $locked->product_id,
            ];
        });

        if ($txResult['status'] !== 200) {
            return response()->json([
                'error' => $txResult['error'],
                'code' => $txResult['code'],
            ], $txResult['status']);
        }

        return Storage::disk('private_downloads')->download(
            $txResult['filePath'],
            "training-program-{$txResult['productId']}.pdf",
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'Referrer-Policy' => 'no-referrer',
                'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            ]
        );
    }
}
