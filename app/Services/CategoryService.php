<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class CategoryService
{
    public function query(bool $includeArchived = false): Builder
    {
        return Category::with(['products' => fn (HasMany $q) => $q->where('is_active', true)->with('variants')])->when(! $includeArchived, fn (Builder $q) => $q->where('is_active', true));
    }

    public function create(array $data, User $author): Category
    {
        return DB::transaction(function () use ($data, $author): Category {
            $category = new Category($data);
            $category->user()->associate($author);
            $category->save();

            return $category->refresh();
        });
    }

    public function update(Category $category, array $data): Category
    {
        return DB::transaction(function () use ($category, $data): Category {
            $category->update($data);

            return $category->refresh();
        });
    }

    public function delete(Category $category): void
    {
        DB::transaction(fn () => $category->update(['is_active' => false]));
    }
}
