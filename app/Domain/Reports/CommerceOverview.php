<?php

namespace App\Domain\Reports;

use App\Models\Payment;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreBranch;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class CommerceOverview
{
    private const ZONE = 'Asia/Damascus';

    public function read(?Store $store, ?StoreBranch $branch, string $period, string $currency, bool $seeOrders, bool $seePayments): array
    {
        $now = CarbonImmutable::now(self::ZONE);
        $days = match ($period) { 'today' => 1, '30d' => 30, default => 7 };
        $to = $period === 'today' ? $now : $now->startOfDay();
        $from = $period === 'today' ? $now->startOfDay() : $to->subDays($days);
        $priorFrom = $from->subDays($days);
        $priorTo = $to->subDays($days);
        $orders = DB::table('sale_orders')->whereNull('sale_orders.deleted_at');
        $payments = DB::table('payments')->whereNull('payments.deleted_at')->where('payments.status', 'paid')->where('payments.currency_code', $currency);
        foreach (['sale_orders' => $orders, 'payments' => $payments] as $table => $query) {
            $query->when($store, fn (Builder $q) => $q->where($table.'.store_id', $store->id))
                ->when($branch, fn (Builder $q) => $q->where($table.'.branch_id', $branch->id));
        }

        $current = $seeOrders ? $this->window($orders, 'created_at', $from, $to) : null;
        $previous = $seeOrders ? $this->window($orders, 'created_at', $priorFrom, $priorTo) : null;
        $paid = $seePayments ? $this->window($payments, 'paid_at', $from, $to) : null;
        $priorPaid = $seePayments ? $this->window($payments, 'paid_at', $priorFrom, $priorTo) : null;
        $review = $seePayments ? Payment::withoutGlobalScopes(['store', 'branch'])
            ->when($store, fn ($query) => $query->where('store_id', $store->id))
            ->when($branch, fn ($query) => $query->where('branch_id', $branch->id))
            ->awaitingVerification()->count() : null;

        $dates = array_map(fn (int $day) => $from->addDays($day), range(0, $days - 1));
        $dailyOrders = $current ? $this->buckets($current, 'created_at', $dates, 'COUNT(*)') : [];
        $dailyPaid = $paid ? $this->buckets($paid, 'paid_at', $dates, $this->sumExpression()) : [];
        $recent = $current ? (clone $current)->select('id', 'store_id', 'branch_id', 'status', 'total', 'total_local', 'currency_code', 'created_at')
            ->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get() : collect();
        $storeSlugs = Store::whereIn('id', $recent->pluck('store_id'))->pluck('slug', 'id');
        $branchSlugs = StoreBranch::whereIn('id', $recent->pluck('branch_id'))->pluck('slug', 'id');

        $metrics = [
            'sales' => [$this->sum($paid), $this->sum($priorPaid)],
            'orders' => [$current?->count(), $previous?->count()],
            'buyers' => [$this->customers($paid), $this->customers($priorPaid)],
            'verification' => [$review, null],
        ];
        return [
            'currency' => $currency,
            'period' => $period,
            'timezone' => self::ZONE,
            'window' => ['from' => $from->toIso8601String(), 'to' => $to->toIso8601String(), 'previous_from' => $priorFrom->toIso8601String(), 'previous_to' => $priorTo->toIso8601String()],
            'metrics' => $metrics,
            'trends' => array_map(fn (array $pair) => self::trend(...$pair), array_diff_key($metrics, ['verification' => true])),
            'series' => array_map(fn (CarbonImmutable $date, int $day) => [
                'date' => $date->toDateString(),
                'orders' => $seeOrders ? (int) ($dailyOrders[$day] ?? 0) : null,
                'sales' => $seePayments ? $this->money($dailyPaid[$day] ?? 0) : null,
            ], $dates, array_keys($dates)),
            'recent_orders' => $recent->map(fn ($order) => [
                ...((array) $order), 'store' => $storeSlugs[$order->store_id], 'branch' => $branchSlugs[$order->branch_id],
            ]),
            'order_statuses' => $current ? (clone $current)->select('status')->selectRaw('COUNT(*) AS count')->groupBy('status')->pluck('count', 'status') : (object) [],
            'top_products' => $paid && $seeOrders ? $this->topProducts($paid) : [],
        ];
    }

    public static function trend(string|int|null $current, string|int|null $previous): array
    {
        if ($current === null || $previous === null) {
            return ['kind' => 'missing'];
        }
        $difference = BigDecimal::of($current)->minus($previous);
        if ($difference->isZero()) {
            return ['kind' => 'steady'];
        }
        if (BigDecimal::of($previous)->isZero()) {
            return ['kind' => 'no_baseline'];
        }

        return ['kind' => $difference->isPositive() ? 'up' : 'down',
            'percent' => (string) $difference->multipliedBy(100)->dividedBy($previous, 1, RoundingMode::HalfUp)];
    }

    private function window(Builder $query, string $column, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return (clone $query)->where($column, '>=', $from->utc())->where($column, '<', $to->utc());
    }

    private function buckets(Builder $query, string $column, array $dates, string $aggregate): array
    {
        $cuts = [];
        $bindings = [];
        foreach (array_slice($dates, 1) as $day => $date) {
            $cuts[] = "WHEN {$column} < ? THEN {$day}";
            $bindings[] = $date->utc()->toDateTimeString();
        }
        $bucket = $cuts ? 'CASE '.implode(' ', $cuts).' ELSE '.count($cuts).' END' : 'CAST(0 AS INTEGER)';

        return (clone $query)->selectRaw("{$bucket} AS bucket, {$aggregate} AS value", $bindings)
            ->groupBy('bucket')->pluck('value', 'bucket')->all();
    }

    private function sumExpression(): string
    {
        return DB::getDriverName() === 'sqlite' ? 'SUM(CAST(ROUND(amount * 10000) AS INTEGER))' : 'SUM(amount)';
    }

    private function money(mixed $value): string
    {
        $decimal = BigDecimal::of((string) $value);

        return (string) (DB::getDriverName() === 'sqlite' ? $decimal->dividedBy(10000, 4) : $decimal);
    }

    private function sum(?Builder $payments): ?string
    {
        return $payments ? $this->money((clone $payments)->selectRaw($this->sumExpression().' AS amount_total')->value('amount_total') ?? 0) : null;
    }

    private function customers(?Builder $payments): ?int
    {
        return $payments ? (clone $payments)->join('sale_orders', 'sale_orders.id', '=', 'payments.sale_order_id')
            ->distinct()->count('sale_orders.user_id') : null;
    }

    private function topProducts(Builder $payments): array
    {
        $leaders = (clone $payments)->join('sale_order_items', 'sale_order_items.sale_order_id', '=', 'payments.sale_order_id')
            ->join('product_variants', 'product_variants.id', '=', 'sale_order_items.product_variant_id')
            ->select('product_variants.product_id')->selectRaw('SUM(sale_order_items.quantity) AS units')
            ->groupBy('product_variants.product_id')->orderByDesc('units')->orderBy('product_variants.product_id')->limit(5)->get();
        $products = Product::withoutGlobalScope('store')->with(['thumbnail' => fn ($query) => $query->withoutGlobalScope('store')])
            ->whereIn('id', $leaders->pluck('product_id'))->get()->keyBy('id');

        return $leaders->map(function ($row) use ($products) {
            $product = $products->get($row->product_id);

            return $product ? ['id' => $product->id, 'name' => $product->name, 'units' => (int) $row->units,
                'image' => $product->thumbnail ? Storage::disk('public')->url($product->thumbnail->path) : null] : null;
        })->filter()->values()->all();
    }
}
