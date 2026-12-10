<?php
namespace App\Services;

use App\Models\DatVe;
use App\Models\LichChay;
use App\Models\News;
use App\Repositories\NoSql\CommunityRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Client\RequestException;

class CommunityService
{
    public function __construct(private CommunityRepository $store, private ActivityService $activity) {}
    public function listing(string $kind, array $filters = []): array
    {
        $page = max(1, min(10000, (int) request('community_page', 1)));
        try {
            $data = $this->store->list($kind, $filters + ['page' => $page]);
            // Hide comments whose MySQL parent was deleted even if cleanup failed.
            if ($kind === 'news_comments') {
                $existing = News::whereIn('id', array_column($data['items'], 'newsId'))->pluck('id')->all();
                $data['items'] = array_values(array_filter($data['items'], fn ($x) => in_array($x['newsId'], $existing)));
            }
            $items = new LengthAwarePaginator($data['items'], $data['total'], 10, $page, ['path' => request()->url(), 'pageName' => 'community_page', 'query' => request()->query()]);
            return ['items' => $items, 'available' => true];
        } catch (\Throwable $e) {
            return ['items' => new LengthAwarePaginator([], 0, 10, $page), 'available' => false];
        }
    }
    public function reviewContext(LichChay $trip): array
    {
        $rating = (int) request('rating', 0);
        $listing = $this->listing('reviews', ['target' => $trip->id, 'rating' => ($rating >= 1 && $rating <= 5) ? $rating : null]);
        $stats = ['count' => 0, 'average' => 0];
        $own = null;
        if ($listing['available']) {
            try {
                $stats = $this->store->stats($trip->id)['items'][0] ?? $stats;
                if (auth()->id()) $own = $this->store->list('reviews', ['target' => $trip->id, 'user' => auth()->id()])['items'][0] ?? null;
            } catch (\Throwable $e) { $listing['available'] = false; }
        }
        return ['community' => $listing, 'reviewStats' => $stats, 'ownReview' => $own, 'canReview' => auth()->id() && $this->eligible($trip, (int) auth()->id())];
    }
    private function eligible(LichChay $trip, int $user): bool
    {
        return $trip->khoi_hanh_at->isPast() && DatVe::where('nguoi_dung_id', $user)->where('lich_chay_id', $trip->id)->whereIn('trang_thai', ['Paid', 'Issued'])->whereHas('ve')->exists();
    }
    public function createReview(int $tripId, array $data): void
    {
        $trip = LichChay::findOrFail($tripId);
        if (! $this->eligible($trip, (int) auth()->id())) throw ValidationException::withMessages(['content' => 'Bạn cần có vé đã thanh toán của chuyến đã khởi hành để đánh giá.']);
        $this->write(fn () => $this->store->create('reviews', $this->author($data) + ['lichChayId' => $trip->id, 'tuyenId' => $trip->tuyen_id]));
        $this->activity->record('REVIEW', $tripId);
    }
    public function createComment(int $newsId, array $data): void
    {
        News::findOrFail($newsId);
        $this->write(fn () => $this->store->create('news_comments', $this->author($data) + ['newsId' => $newsId]));
        $this->activity->record('COMMENT_NEWS', $newsId);
    }
    private function author(array $data): array { return $data + ['userId' => (int) auth()->id(), 'displayName' => auth()->user()->ho_ten]; }
    public function update(string $kind, string $id, array $data): void
    {
        $this->write(fn () => $this->store->update($kind, $id, $data + ['actorId' => (int) auth()->id()]));
        $this->activity->record($kind === 'reviews' ? 'REVIEW' : 'COMMENT_NEWS', $id);
    }
    public function delete(string $kind, string $id): void
    {
        $this->write(fn () => $this->store->delete($kind, $id, ['actorId' => (int) auth()->id(), 'isAdmin' => auth()->user()->role === 'Admin']));
        $this->activity->record($kind === 'reviews' ? 'DELETE_REVIEW' : 'DELETE_COMMENT', $id);
    }
    private function write(callable $fn): void
    {
        try { $fn(); }
        catch (RequestException $e) {
            $status = $e->response->status();
            $message = in_array($status, [404, 409, 422]) ? ($e->response->json('detail') ?: 'Dữ liệu không hợp lệ.') : 'Chưa lưu được nội dung. Vui lòng thử lại khi dịch vụ dữ liệu sẵn sàng.';
            throw ValidationException::withMessages(['content' => is_string($message) ? $message : 'Dữ liệu không hợp lệ.']);
        } catch (\Throwable $e) { throw ValidationException::withMessages(['content' => 'Chưa lưu được nội dung. Vui lòng thử lại khi dịch vụ dữ liệu sẵn sàng.']); }
    }
}
