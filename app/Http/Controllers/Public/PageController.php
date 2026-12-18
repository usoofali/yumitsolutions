<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function about(): Response
    {
        return Inertia::render('public/About');
    }

    public function approach(): Response
    {
        return Inertia::render('public/Approach');
    }
}
