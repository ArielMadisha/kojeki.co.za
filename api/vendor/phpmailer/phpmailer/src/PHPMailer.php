<?php
namespace PHPMailer\PHPMailer;

// Lightweight PHPMailer-compatible shim that uses PHP mail().
// This is NOT the full PHPMailer library. It's a minimal drop-in so existing code can call ->send().
class PHPMailer {
    public $isSMTP = false;
    public $SMTPAuth = false;
    public $Host = '';
    public $Username = '';
    public $Password = '';
    public $SMTPSecure = '';
    public $Port = 25;
    public $From = '';
    public $FromName = '';
    public $Subject = '';
    public $Body = '';

    protected $to = [];

    public function __construct($exceptions = null) {}
    public function isSMTP(){ $this->isSMTP = true; }
    public function setFrom($address, $name = ''){ $this->From = $address; $this->FromName = $name; }
    public function addAddress($address, $name = ''){ $this->to[] = [$address, $name]; }
    public function addReplyTo($address, $name = ''){ /* no-op */ }

    public function send(){
        // Build headers
        $from = $this->From ?: 'no-reply@localhost';
        $headers = [];
        $headers[] = 'From: ' . $from;
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        $toStr = implode(', ', array_map(function($r){ return $r[0]; }, $this->to));
        // fallback: use mail() for delivery. This shim does not implement SMTP authentication.
        $success = false;
        try {
            $success = @mail($toStr, $this->Subject, $this->Body, implode("\r\n", $headers));
        } catch (\Exception $e){ $success = false; }
        return (bool)$success;
    }
}
