<?php

declare(strict_types=1);

namespace App\Modules\Shared\Filament\Tables;

use App\Modules\Shared\Support\PersianDigits;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The «شناسه» column at the start of every admin table that lists records (owner, 2026-12-22): the row's id shown as
 * «#123», the way the marketing suggestions and other admin pages refer to a record, and sortable. Tables with a search
 * box also make it searchable: «123», «#123» or «۱۲۳» finds exactly that row. Sorting and searching use the qualified
 * column, so relation managers that join a pivot table never hit an ambiguous «id».
 */
final class IdColumn
{
    public static function make(string $column = 'id', bool $searchable = false): TextColumn
    {
        return TextColumn::make($column)
            ->label('شناسه')
            ->formatStateUsing(fn (int|string $state): string => '#'.$state)
            ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy($query->qualifyColumn($column), $direction === 'desc' ? 'desc' : 'asc'))
            ->searchable($searchable, query: fn (Builder $query, string $search): Builder => self::searchExactly($query, $column, $search))
            ->grow(false);
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private static function searchExactly(Builder $query, string $column, string $search): Builder
    {
        $digits = ltrim(PersianDigits::toLatin(trim($search)), '#');

        if ($digits === '' || ! ctype_digit($digits) || strlen($digits) > 18) {
            return $query;
        }

        return $query->where($query->qualifyColumn($column), (int) $digits);
    }
}
