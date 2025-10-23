<?php
namespace App\Command;

use Hyperf\Command\Command as HyperfCommand;
use Hyperf\Command\Annotation\Command;
use App\Model\AccountWithdraw;
use App\Service\WithdrawService;

#[Command]
class ProcessScheduledWithdrawsCommand extends HyperfCommand
{
    protected ?string $name = 'withdraws:process-scheduled';
    private WithdrawService $service;

    public function __construct(WithdrawService $service)
    {
        parent::__construct();
        $this->service = $service;
    }

    public function configure()
    {
        parent::configure();
        $this->setDescription('Process scheduled PIX withdraws ready to run');
    }

    public function handle()
    {
        $now = date('Y-m-d H:i:s');
        $this->line("🕒 Checking scheduled withdraws at {$now}");
        $withdraws = AccountWithdraw::where('scheduled', true)
            ->where('done', false)
            ->whereNotNull('scheduled_for')
            ->where('scheduled_for', '<=', $now)
            ->get();
        
        $this->line("📋 Found {$withdraws->count()} scheduled withdraws to process");

        $successCount = 0;
        $errorCount = 0;

        foreach ($withdraws as $w) {
            $this->line("🔄 Processing withdraw {$w->id} (account {$w->account_id}) scheduled for {$w->scheduled_for}");

            try {
                $res = $this->service->processWithdraw($w->id);
                if (isset($res['success']) && $res['success']) {
                    $this->line("✅ Processed ok: {$w->id}");
                    $successCount++;
                } else {
                    $this->line("❌ Processed with error: {$w->id} - " . json_encode($res));
                    $errorCount++;
                }
            } catch (\Exception $e) {
                $this->line("💥 Exception processing withdraw {$w->id}: " . $e->getMessage());
                $errorCount++;
            }
        }

        $this->line("🎉 Finished: {$successCount} successful, {$errorCount} errors");
    }
}