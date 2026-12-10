<?php

namespace App\Repositories;

use App\Models\News;

class NewsRepository
{
    public function search(string $q)
    {
        return News::when($q !== '', fn ($b) => $b->where(fn ($x) => $x->where('title', 'like', "%$q%")->orWhere('subtitle', 'like', "%$q%")))->orderByDesc('id')->paginate(10)->withQueryString();
    }

    public function create(array $data): News
    {
        return News::create($data);
    }

    public function update(News $item, array $data): void
    {
        $item->update($data);
    }

    public function delete(News $item): void
    {
        $item->delete();
    }

    public function latest()
    {
        return News::latest()->take(6)->get();
    }

    public function all()
    {
        return News::latest()->paginate(9);
    }

    public function find(int $id): News
    {
        return News::findOrFail($id);
    }
}
