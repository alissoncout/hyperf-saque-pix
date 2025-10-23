<?php
namespace App\Service;

use App\Model\AccountWithdraw;
use App\Model\AccountWithdrawPix;
use App\Model\Account;
use Ramsey\Uuid\Uuid;
use Hyperf\DbConnection\Db;
use Hyperf\Contract\StdoutLoggerInterface;
use DateTimeImmutable;
use Exception;

class WithdrawService
{
    private $logger;
    private $emailService;

    public function __construct(StdoutLoggerInterface $logger, EmailService $emailService)
    {
        $this->logger = $logger;
        $this->emailService = $emailService;
    }

    public function withdraw(string $accountId, float $amount, array $pix, ?string $schedule = null): array
    {
        if ($amount <= 0) {
            return ['success'=>false, 'error'=>'Amount must be positive'];
        }

        if ($pix['type'] !== 'email' || !filter_var($pix['key'], FILTER_VALIDATE_EMAIL)) {
            return ['success'=>false, 'error'=>'Only PIX type email is supported and must be valid email'];
        }

        $now = new \DateTimeImmutable('now');

        if ($schedule !== null) {
            $scheduledAt = new \DateTimeImmutable($schedule);
            if ($scheduledAt < $now) {
                return ['success'=>false, 'error'=>'Cannot schedule in the past'];
            }
            $diff = $scheduledAt->getTimestamp() - $now->getTimestamp();
            if ($diff > 7 * 24 * 3600) {
                return ['success'=>false, 'error'=>'Cannot schedule more than 7 days in the future'];
            }
        }

        $withdrawId = Uuid::uuid4()->toString();
        $scheduledFlag = $schedule !== null;

        Db::beginTransaction();
        try {
            AccountWithdraw::create([
                'id' => $withdrawId,
                'account_id' => $accountId,
                'method' => 'PIX',
                'amount' => $amount,
                'scheduled' => $scheduledFlag,
                'scheduled_for' => $schedule ? (new \DateTimeImmutable($schedule))->format('Y-m-d H:i:s') : null,
                'done' => false,
                'error' => false,
            ]);

            AccountWithdrawPix::create([
                'account_withdraw_id' => $withdrawId,
                'type' => $pix['type'],
                'key' => $pix['key']
            ]);

            Db::commit();
        } catch (Exception $e) {
            Db::rollBack();
            $this->logger->error('Error creating withdraw: ' . $e->getMessage());
            return ['success'=>false, 'error'=>'internal'];
        }

        if (!$scheduledFlag) {
            $this->logger->info('Withdraw processed immediately: ' . $withdrawId);
            return $this->processWithdraw($withdrawId);
        }

        $this->logger->info('Withdraw scheduled: ' . $withdrawId);

        return ['success'=>true, 'message'=>'Withdraw scheduled'];
    }

    public function processWithdraw(string $withdrawId): array
    {
        Db::beginTransaction();
        try {
            $withdraw = AccountWithdraw::lockForUpdate()->find($withdrawId);
            if (!$withdraw) {
                Db::rollBack();
                return ['success'=>false, 'error'=>'withdraw_not_found'];
            }
            if ($withdraw->done) {
                Db::rollBack();
                return ['success'=>false, 'error'=>'already_processed'];
            }

            $account = Account::lockForUpdate()->find($withdraw->account_id);
            if (!$account) {
                $withdraw->error = true;
                $withdraw->error_reason = 'account_not_found';
                $withdraw->done = true;
                $withdraw->processed_at = date('Y-m-d H:i:s');
                $withdraw->save();
                Db::commit();
                return ['success'=>false, 'error'=>'account_not_found'];
            }

            if (bccomp($account->balance, $withdraw->amount, 2) < 0) {
                $withdraw->error = true;
                $withdraw->error_reason = 'insufficient_balance';
                $withdraw->done = true;
                $withdraw->processed_at = date('Y-m-d H:i:s');
                $withdraw->save();
                Db::commit();

                $this->sendEmail($withdraw, false, 'Insufficient balance');
                return ['success'=>false, 'error'=>'insufficient_balance'];
            }

            $account->balance = bcsub($account->balance, $withdraw->amount, 2);
            $account->save();

            $withdraw->done = true;
            $withdraw->error = false;
            $withdraw->processed_at = date('Y-m-d H:i:s');
            $withdraw->save();

            Db::commit();

            $this->sendEmail($withdraw, true, null);

            $this->logger->info('Withdraw processed: ' . $withdrawId);

            return ['success'=>true, 'message'=>'withdraw_processed'];
        } catch (Exception $e) {
            Db::rollBack();
            $this->logger->error('Error processing withdraw: ' . $e->getMessage());
            return ['success'=>false, 'error'=>'internal'];
        }
    }

    private function sendEmail(AccountWithdraw $withdraw, bool $success, ?string $reason)
    {
        $pix = $withdraw->pix;
        $to = $pix->key;
        $subject = $success ? 'Saque PIX realizado' : 'Saque PIX com falha';
        $body = sprintf(
            "Data/Hora: %s\nValor: R$ %s\nMétodo: %s\nStatus: %s\n%s",
            $withdraw->processed_at ?? date('Y-m-d H:i:s'),
            number_format($withdraw->amount, 2, ',', '.'),
            'PIX (email) - ' . $to,
            $success ? 'Concluído' : 'Falha: ' . $reason,
            ''
        );

        try {
            $this->emailService->sendEmail($to, $subject, $body);
        } catch (\Throwable $e) {
            $this->logger->error('Failed to send email: ' . $e->getMessage());
        }
    }
}