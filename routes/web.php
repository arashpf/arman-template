<?php

use App\Models\Article;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('front.home'))->name('home');

// Articles
Route::get('/articles', function () {
    $articles = Article::published()->latest('published_at')->paginate(12);
    return view('front.articles.index', compact('articles'));
})->name('articles.index');

Route::get('/articles/{slug}', function (string $slug) {
    $article = Article::published()->where('slug', $slug)->firstOrFail();
    return view('front.articles.show', compact('article'));
})->name('articles.show');

// Products
Route::get('/products', function () {
    $products = Product::published()->paginate(12);
    return view('front.products.index', compact('products'));
})->name('products.index');

Route::get('/products/{slug}', function (string $slug) {
    $product = Product::published()->where('slug', $slug)->firstOrFail();
    return view('front.products.show', compact('product'));
})->name('products.show');