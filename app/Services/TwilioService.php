<?php

namespace App\Services;

use Twilio\Rest\Client;

class TwilioService
{

    protected Client $client;
    protected string $from;

    public function __construct()
    {
        $this->client = new Client(config('services.twilio.sid'), config('services.twilio.auth_token'));
        $this->from = config('services.twilio.from');
    }

    public function sendSMS(string $to, string $message)
    {
        $this->client->messages->create($to, [
            'from' => $this->from,
            'body' => $message,
        ]);
    }
}
