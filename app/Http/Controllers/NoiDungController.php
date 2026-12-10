<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Services\NoiDungService;

class NoiDungController extends Controller
{
    public function __construct(private NoiDungService $service) {}

    public function news()
    {
        return view('news.index', ['items' => $this->service->news()]);
    }

    public function article(int $id)
    {
        return view('news.details', ['item' => $this->service->article($id), 'community' => app(\App\Services\CommunityService::class)->listing('news_comments', ['target' => $id])]);
    }

    public function contact()
    {
        return view('home.contact');
    }

    public function partner()
    {
        return view('home.partner');
    }

    public function saveContact(ContactRequest $r)
    {
        $this->service->contact($r->validated(), 'Contact');

        return back()->with('success', 'Đã lưu yêu cầu liên hệ của bạn.');
    }

    public function savePartner(ContactRequest $r)
    {
        $this->service->contact($r->validated(), 'Partner');

        return back()->with('success', 'Đã lưu yêu cầu hợp tác của bạn.');
    }
}
