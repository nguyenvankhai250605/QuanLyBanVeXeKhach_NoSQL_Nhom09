<?php
namespace App\Http\Controllers;
use App\Models\NguoiDung;
use App\Models\Tuyen;
use App\Models\LichChay;
use App\Repositories\NoSql\Gateway;
use App\Repositories\NoSql\CommunityRepository;
use App\Services\CommunityService;
use Illuminate\Http\Request;
class AdminNoSqlController extends Controller
{
    public function index(Request $r, Gateway $gateway, CommunityRepository $repo, CommunityService $community)
    {
        $d = $r->validate(['kind' => 'nullable|in:reviews,news_comments', 'q' => 'nullable|string|max:100', 'target' => 'nullable|integer|min:1', 'rating' => 'nullable|integer|between:1,5', 'group' => 'nullable|in:lichChayId,tuyenId']);
        $kind = $d['kind'] ?? 'reviews';
        $data = $community->listing($kind, ['q' => $d['q'] ?? '', 'target' => $d['target'] ?? null, 'rating' => $d['rating'] ?? null]);
        $health = ['mongodb' => 'unavailable', 'redis' => 'unavailable', 'cassandra' => 'unavailable', 'arangodb' => 'unavailable'];
        $stats = []; $labels = [];
        try { $health = $gateway->request('GET', '/health'); } catch (\Throwable $e) {}
        try {
            $stats = $repo->stats(null, $d['group'] ?? 'lichChayId')['items'];
            $ids = array_column($stats, 'targetId');
            $labels = ($d['group'] ?? 'lichChayId') === 'tuyenId' ? Tuyen::whereIn('id', $ids)->get()->mapWithKeys(fn ($x) => [$x->id => $x->ten_tuyen])->all() : LichChay::with('tuyen')->whereIn('id', $ids)->get()->mapWithKeys(fn ($x) => [$x->id => $x->tuyen->ten_tuyen.' · '.$x->ngay_khoi_hanh->format('d/m/Y')])->all();
        } catch (\Throwable $e) {}
        return view('admin.nosql.index', compact('kind', 'data', 'health', 'stats', 'labels'));
    }
    public function events(Request $r, Gateway $gateway)
    {
        $d = $r->validate(['user' => 'nullable|integer|min:1', 'month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $items = []; $available = true;
        $month = $d['month'] ?? now()->format('Y-m');
        if (! empty($d['user'])) {
            NguoiDung::findOrFail($d['user']);
            try { $items = $gateway->request('GET', '/events', ['user' => $d['user'], 'month' => $month])['items']; }
            catch (\Throwable $e) { $available = false; }
        }
        $users = NguoiDung::orderBy('id')->get(['id','ho_ten','email']);
        return view('admin.nosql.events', compact('items', 'available', 'month', 'users'));
    }
}
