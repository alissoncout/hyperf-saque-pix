<?php

declare(strict_types=1);

namespace App\Command;

use Hyperf\Command\Command as HyperfCommand;
use Hyperf\Command\Annotation\Command;
use Psr\Container\ContainerInterface;
use App\Model\Account;
use Ramsey\Uuid\Uuid;

#[Command]
class SeedAccountsCommand extends HyperfCommand
{
    public function __construct(protected ContainerInterface $container)
    {
        parent::__construct('seed:accounts');
    }

    public function configure()
    {
        parent::configure();
        $this->setDescription('Populate the database with some example data');
    }

    public function handle()
    {
        if (Account::count() > 0) {
            $this->info('✅ Accounts already seeded. Skipping...');
            return;
        }

        $accounts = [
            [
                'id' => Uuid::uuid4()->toString(),
                'name' => 'João Silva',
                'balance' => 1000.50,
            ],
            [
                'id' => Uuid::uuid4()->toString(),
                'name' => 'Maria Santos',
                'balance' => 2500.75,
            ],
            [
                'id' => Uuid::uuid4()->toString(),
                'name' => 'Alisson Couto',
                'balance' => 0,
            ],
        ];

        foreach ($accounts as $account) {
            Account::firstOrCreate(
                ['id' => $account['id']],
                $account
            );
        }

        $this->info('Accounts seeded successfully!');
    }
}