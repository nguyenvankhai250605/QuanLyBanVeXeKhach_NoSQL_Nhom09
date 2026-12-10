<?php

namespace App\Repositories;

use App\Models\DatVe;
use App\Models\VnpayAttempt;

class VnpayRepository
{
    public function find(string $reference): ?VnpayAttempt
    {
        return VnpayAttempt::where('reference', $reference)->first();
    }

    public function lock(string $reference): VnpayAttempt
    {
        return VnpayAttempt::where('reference', $reference)->lockForUpdate()->firstOrFail();
    }

    public function latest(int $id): ?VnpayAttempt
    {
        return VnpayAttempt::where('dat_ve_id', $id)->latest('id')->first();
    }

    public function hasReview(int $id): bool
    {
        return VnpayAttempt::where('dat_ve_id', $id)->where('status', 'Review')->exists();
    }

    public function pending(int $id): ?VnpayAttempt
    {
        return VnpayAttempt::where('dat_ve_id', $id)->where('status', 'Pending')->where('expires_at', '>', now())->latest('id')->first();
    }

    public function create(array $data): VnpayAttempt
    {
        return VnpayAttempt::create($data);
    }

    public function update(VnpayAttempt $attempt, array $data): void
    {
        $attempt->update($data);
    }

    public function otherTransaction(string $number, int $id): bool
    {
        return VnpayAttempt::where('transaction_no', $number)->where('id', '!=', $id)->exists();
    }

    public function adminList()
    {
        return DatVe::with(['nguoiDung', 'lichChay.tuyen', 'vnpayAttempts.refund'])
            ->whereHas('vnpayAttempts')
            ->orderByDesc(VnpayAttempt::selectRaw('MAX(id)')->whereColumn('dat_ve_id', 'dat_ve.id'))
            ->paginate(15);
    }
}
