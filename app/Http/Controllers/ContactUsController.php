<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Mail\ContactUsMailable;
use Illuminate\Support\Facades\Mail;

class ContactUsController extends Controller
{
    public function index(){
        return view('contactUs.index');
    }
    public function store(Request $request){
        
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);
    $email = new ContactUsMailable($request->all());
    Mail::to('levifv.barcelona@gmail.com')->send($email);

    return redirect()->route('contactUs.index')->with('info',__('Message sent'));
    }
}
