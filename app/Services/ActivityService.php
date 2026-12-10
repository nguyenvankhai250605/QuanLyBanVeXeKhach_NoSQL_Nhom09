<?php
namespace App\Services;
use App\Repositories\NoSql\Gateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
class ActivityService
{
    public function __construct(private Gateway $gateway) {}
    public function record(string $action, int|string|null $target = '', ?int $userId = null, string $description = ''): void
    {
        $userId ??= auth()->id();
        if (! config('nosql.enabled') || ! $userId) return;
        DB::afterCommit(function () use ($action, $target, $userId, $description) {
            try {
                $this->gateway->request('POST', '/events', ['user_id' => (int) $userId, 'action_type' => $action, 'target_id' => (string) $target, 'description' => mb_substr($description, 0, 300)]);
            } catch (\Throwable $e) {
                Log::warning('Cassandra: không ghi được sự kiện', ['action' => $action, 'user_id' => $userId, 'error_type' => get_class($e)]);
            }
        });
    }
}
