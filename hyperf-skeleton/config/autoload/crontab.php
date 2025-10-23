<?php

declare(strict_types=1);

use Hyperf\Crontab\Crontab;

return [
    'enable' => true,
    'crontab' => [
        (new Crontab())->setType('command')->setName('ProcessScheduledWithdraws')->setRule('* * * * *')->setCallback([
            'command' => 'withdraws:process-scheduled',
            '--disable-event-dispatcher' => true,
        ]),
    ],
];