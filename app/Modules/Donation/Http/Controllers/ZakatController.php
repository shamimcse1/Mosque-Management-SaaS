<?php

namespace App\Modules\Donation\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ZakatController extends Controller
{
    public function index(): View
    {
        return view('donations.zakat');
    }
}
