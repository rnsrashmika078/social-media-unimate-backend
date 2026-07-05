<?php

namespace App\Http\Controllers;

use App\Mail\WelcomeMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class MailController extends Controller
{
    public function welcomeEmail()
    {
        Mail::to('rnsrashmika078@gmail.com')->send(new WelcomeMail());

        return response()->json([
            'message' => 'Email sent succesfully!'
        ]);
    }
}
