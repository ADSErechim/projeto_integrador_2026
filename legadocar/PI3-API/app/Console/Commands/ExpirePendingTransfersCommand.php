<?php

namespace App\Console\Commands;

use App\Models\VehicleTransfer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('app:expire-pending-transfers-command')]
#[Description('Cancela tokens de transferência veicular vencidos')]
class ExpirePendingTransfersCommand extends Command
{
    /**
     * @return int
     * @throws Throwable
     */
    public function handle()
    {
        $expiredTransfers = VehicleTransfer::query()
            ->where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->get();

        if ($expiredTransfers->isEmpty()) {
            return self::SUCCESS;
        }

        $count = 0;

        foreach ($expiredTransfers as $transfer) {
            DB::transaction(function () use ($transfer, &$count) {
                $transfer->update([
                    'status' => 'expired',
                ]);
                $count++;
            });
        }

        $this->info("Sucesso: {$count} transferência(s) expirada(s).");
        Log::info("Rotina: {$count} transferência(s) de veículo expirada(s) por decurso de prazo.");

        return self::SUCCESS;
    }
}
