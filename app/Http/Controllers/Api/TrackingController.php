<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Services\PublicTransactionLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    /**
     * Melacak status cucian berdasarkan public_token atau kode nota + 4 digit terakhir HP.
     */
    public function show(Request $request, string $transaction_code, PublicTransactionLookup $lookup): JsonResponse
    {
        $rawRequestUri = rawurldecode((string) $request->server('REQUEST_URI', ''));

        if ($lookup->containsNullByte($rawRequestUri)) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        $rawPhoneLast4 = $request->query('phone_last_4');
        $rawUri = (string) ($request->server->get('REQUEST_URI') ?? '');
        $hasRawNullByte = preg_match('/%00/i', $rawUri) === 1 || str_contains($rawUri, "\0");

        $transaction = $lookup->resolveForApi(
            rawIdentifier: $transaction_code,
            rawPhoneLast4: is_string($rawPhoneLast4) ? $rawPhoneLast4 : null,
            user: $request->user('sanctum'),
            hasRawNullByte: $hasRawNullByte,
        );

        // Kembalikan 404 generik untuk mencegah enumerasi kode nota maupun oracle verifikasi
        if ($transaction === null) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data transaksi berhasil ditemukan.',
            'data' => new TransactionResource($transaction),
        ], 200);
    }
}
