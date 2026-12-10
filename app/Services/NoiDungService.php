<?php

namespace App\Services;

use App\Repositories\LienHeRepository;
use App\Repositories\NewsRepository;

class NoiDungService
{
    public function __construct(private NewsRepository $news, private LienHeRepository $contacts) {}

    public function news()
    {
        return $this->news->all();
    }

    public function article(int $id)
    {
        return $this->news->find($id);
    }

    public function contact(array $data, string $type): void
    {
        $this->contacts->create(array_merge($data, ['loai' => $type]));
    }
}
