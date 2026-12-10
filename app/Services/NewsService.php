<?php

namespace App\Services;

use App\Models\News;
use App\Repositories\NewsRepository;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class NewsService
{
    public function __construct(private NewsRepository $news) {}

    public function search(string $q)
    {
        return $this->news->search($q);
    }

    public function find(int $id): News
    {
        return $this->news->find($id);
    }

    public function save(array $data, ?int $id = null): News
    {
        $item = $id ? $this->news->find($id) : null;
        $old = $item?->image_url;
        $image = ! empty($data['remove_image']) ? null : $old;
        $new = null;
        if (! empty($data['image'])) {
            $name = Str::uuid().'.'.$data['image']->extension();
            $stored = $data['image']->storeAs('news', $name, 'public');
            if (! $stored) {
                throw ValidationException::withMessages(['image' => 'Không lưu được ảnh. Vui lòng kiểm tra quyền ghi thư mục storage.']);
            }
            // Relative URL works with the existing Blade asset() calls and storage:link.
            $image = $new = 'storage/'.$stored;
        }
        $fields = ['title' => $data['title'], 'subtitle' => $data['subtitle'] ?? null, 'content' => $data['content'], 'image_url' => $image];
        try {
            if ($item) {
                $this->news->update($item, $fields);
            } else {
                $item = $this->news->create($fields);
            }
        } catch (\Throwable $e) {
            $this->removeOwnedImage($new);
            throw $e;
        }
        if ($old !== $image) {
            $this->removeOwnedImage($old);
        }

        return $item;
    }

    public function delete(int $id): void
    {
        $item = $this->news->find($id);
        $image = $item->image_url;
        $this->news->delete($item);
        $this->removeOwnedImage($image);
        if (config('nosql.enabled')) {
            try { app(\App\Repositories\NoSql\CommunityRepository::class)->purgeNews($id); }
            catch (\Throwable $e) { \Illuminate\Support\Facades\Log::warning('MongoDB: chưa dọn bình luận', ['news_id' => $id]); }
        }
    }

    private function removeOwnedImage(?string $path): void
    {
        if ($path && preg_match('~^storage/news/[a-f0-9-]+\.(jpg|jpeg|png|webp)$~D', $path)) {
            Storage::disk('public')->delete(substr($path, strlen('storage/')));
        } elseif ($path && preg_match('~^uploads/news/[a-f0-9-]+\.(jpg|jpeg|png|webp)$~D', $path)) {
            // Keep legacy uploads visible; remove only their owned file when replaced/deleted.
            File::delete(public_path($path));
        }
    }
}
