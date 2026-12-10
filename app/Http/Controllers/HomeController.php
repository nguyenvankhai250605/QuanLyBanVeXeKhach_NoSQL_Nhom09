<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchTripRequest;
use App\Services\ChuyenXeService;

class HomeController extends Controller
{
    public function __construct(private ChuyenXeService $service) {}

    public function index(SearchTripRequest $r)
    {
        if ($r->hasAny(['from', 'to', 'date', 'bus_type', 'min_price', 'max_price', 'time_from', 'time_to'])) app(\App\Services\ActivityService::class)->record('SEARCH_TRIP');
        return view('home.index', $this->service->home($r->validated()));
    }

    public function detail(int $id)
    {
        $data = $this->service->detail($id);
        app(\App\Services\RedisTripService::class)->remember($id);
        app(\App\Services\ActivityService::class)->record('VIEW_TRIP', $id);
        return view('home.detail', $data + app(\App\Services\CommunityService::class)->reviewContext($data['trip']));
    }

    public function seats(int $id)
    {
        return response()->json(['booked' => $this->service->bookedSeats($id), 'canBook' => $this->service->canBook($id)])->header('Cache-Control', 'no-store');
    }
}
