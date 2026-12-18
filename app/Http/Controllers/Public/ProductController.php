<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SaasProduct;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __invoke(): Response
    {
        $products = SaasProduct::query()
            ->publiclyListed()
            ->orderBy('name')
            ->get();

        return Inertia::render('public/Products', [
            'products' => $products,
        ]);
    }
}
