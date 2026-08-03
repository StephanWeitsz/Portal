<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function send(Request $request)
    {
        Mail::raw($request->message, function ($message) use ($request) {
            $message->to('riebeeckvhoa@gmail.com')
                    ->subject($request->subject)
                    ->replyTo($request->email, $request->name);
        });
        return back()->with('success', 'Message sent successfully.');
    }
}
