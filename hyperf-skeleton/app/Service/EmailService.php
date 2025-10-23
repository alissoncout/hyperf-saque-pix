<?php

namespace App\Service;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use Hyperf\Contract\ConfigInterface;

class EmailService
{
    private array $config;

    public function __construct(private ConfigInterface $configInterface)
    {
        $this->loadConfig();
    }

    private function loadConfig(): void
    {
        $mailConfig = $this->configInterface->get('mail.default', []);
        
        $this->config = [
            'host' => $mailConfig['host'],
            'port' => $mailConfig['port'],
            'from_address' => $mailConfig['mail_from']['address'],
            'from_name' => $mailConfig['mail_from']['name'],
        ];
    }

    public function sendEmail($to, $subject, $body)
    {
        try {
            $mail = new PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->Port = $this->config['port'];
            $mail->SMTPAuth = false;
            
            // Recipients
            $mail->setFrom($this->config['from_address'], $this->config['from_name']);
            $mail->addAddress($to);
            
            // Content
            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body = $body;
            
            $mail->send();
            
            return ['success' => true, 'message' => 'Email sent successfully'];
            
        } catch (PHPMailerException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}