<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $from = Carbon::parse($request->query('from', today()->subDays(29)->toDateString()))->startOfDay();
        $to = Carbon::parse($request->query('to', today()->toDateString()))->endOfDay();

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['code', 'created_at', 'type', 'status', 'customer', 'phone', 'plates', 'subtotal', 'delivery_fee', 'total', 'kcal', 'protein_g', 'carbs_g', 'fat_g']);
            Order::query()->withSum('items as plates', 'quantity')->whereBetween('created_at', [$from, $to])->orderBy('id')
                ->chunk(500, function ($orders) use ($out) {
                    foreach ($orders as $o) {
                        // Prefix values that spreadsheet apps would treat as formulas.
                        $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v;
                        fputcsv($out, array_map($safe, [$o->code, $o->created_at->toDateTimeString(), $o->type, $o->status->value, $o->customer_name, $o->customer_phone,
                            (int) $o->plates, $o->subtotal_cents / 100, $o->delivery_fee_cents / 100, $o->total_cents / 100,
                            $o->total_calories, $o->total_protein, $o->total_carbs, $o->total_fat]));
                    }
                });
            fclose($out);
        }, "foodtech-orders-{$from->toDateString()}-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv']);
    }
}
