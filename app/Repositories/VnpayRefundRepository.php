<?php

namespace App\Repositories;

use App\Models\VnpayAttempt;
use App\Models\VnpayRefund;

class VnpayRefundRepository
{
    public function attempt(int $id, bool $lock = false): VnpayAttempt
    {
        return VnpayAttempt::query()->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
    }

    public function detail(int $id): VnpayAttempt
    {
        return VnpayAttempt::with(['booking.nguoiDung', 'booking.lichChay.tuyen', 'refund', 'events.actor', 'booking.vnpayAttempts.refund'])->findOrFail($id);
    }

    public function forAttempt(int $id): VnpayRefund
    {
        return VnpayRefund::where('vnpay_attempt_id', $id)->firstOrFail();
    }

    public function lockRefund(int $id): VnpayRefund
    {
        return VnpayRefund::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function hasRefund(VnpayAttempt $a): bool
    {
        return $a->refund()->exists();
    }

    public function create(VnpayAttempt $a, array $data): VnpayRefund
    {
        return $a->refund()->create($data);
    }

    public function updateAttempt(VnpayAttempt $a, array $data): void
    {
        $a->update($data);
    }

    public function updateRefund(VnpayRefund $r, array $data): void
    {
        $r->update($data);
    }

    public function event(VnpayAttempt $a, int $actor, string $action, string $description): void
    {
        $a->events()->create(['actor_id' => $actor, 'action' => $action, 'description' => $description]);
    }
}
