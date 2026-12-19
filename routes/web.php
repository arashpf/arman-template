<?php

use App\Models\Article;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('front.home'))->name('home');

Route::get('/articles', function () {
    $articles = Article::published()->latest('published_at')->paginate(12);
    return view('front.articles.index', compact('articles'));
})->name('articles.index');

Route::get('/articles/{slug}', function (string $slug) {
    $article = Article::published()->where('slug', $slug)->firstOrFail();
    return view('front.articles.show', compact('article'));
})->name('articles.show');