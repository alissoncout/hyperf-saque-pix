<?php
namespace App\Controller;

use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;

#[Controller(prefix: "/health")]
class HealthController
{
    #[GetMapping(path: "")]
    public function check()
    {
        return ['status' => 'ok', 'timestamp' => date('c')];
    }
}