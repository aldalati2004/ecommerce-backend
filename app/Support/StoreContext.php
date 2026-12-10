<?php

namespace App\Support;

use App\Models\Store;
use App\Models\StoreBranch;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

final class StoreContext
{
    public static function current(): ?Store
    {
        return app()->bound('request') ? request()->attributes->get(Store::class) : null;
    }

    public static function id(): int
    {
        return self::current()?->id ?? 1;
    }

    public static function branch(): ?StoreBranch
    {
        return app()->bound('request') ? request()->attributes->get(StoreBranch::class) : null;
    }

    public static function exists(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('store_id', self::id());
    }

    public static function unique(string $table, string $column): Unique
    {
        return Rule::unique($table, $column)->where('store_id', self::id());
    }
}
