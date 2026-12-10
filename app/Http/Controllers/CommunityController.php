<?php
namespace App\Http\Controllers;
use App\Services\CommunityService;
use App\Services\RedisTripService;
use Illuminate\Http\Request;
class CommunityController extends Controller
{
    public function __construct(private CommunityService $service) {}
    private function fields(Request $r, bool $review): array
    {
        return $r->validate(['content' => ['required', 'string', 'max:2000'], ...($review ? ['rating' => ['required', 'integer', 'between:1,5']] : [])]);
    }
    public function review(Request $r, int $id)
    {
        $this->service->createReview($id, $this->fields($r, true));
        return redirect()->route('trip.detail', $id)->with('success', 'Đã gửi đánh giá.');
    }
    public function comment(Request $r, int $id)
    {
        $this->service->createComment($id, $this->fields($r, false));
        return redirect()->route('news.show', $id)->with('success', 'Đã gửi bình luận.');
    }
    public function update(Request $r, string $kind, string $id)
    {
        $this->service->update($kind, $id, $this->fields($r, $kind === 'reviews'));
        return back()->with('success', 'Đã cập nhật nội dung.');
    }
    public function destroy(string $kind, string $id)
    {
        $this->service->delete($kind, $id);
        return back()->with('success', 'Đã xóa nội dung.');
    }
    public function recent(RedisTripService $redis) { return view('community.recent', $redis->recent()); }
}
