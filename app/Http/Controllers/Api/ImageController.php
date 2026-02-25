<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;

class ImageController extends Controller
{
    public function show($path)
    {
        // Nettoyage du chemin
        $path = str_replace(['..', '\\', 'storage/', 'public/'], ['', '/', '', ''], urldecode($path));

        $disk = Storage::disk('public');

        // Tentative 1: Chemin direct
        if ($disk->exists($path)) {
            return response()->file($disk->path($path));
        }

        // Tentative 2: Dans products/
        $filename = basename($path);
        if ($disk->exists("products/" . $filename)) {
            return response()->file($disk->path("products/" . $filename));
        }

        // Tentative 3: Dans payment_proofs/
        if ($disk->exists("payment_proofs/" . $filename)) {
            return response()->file($disk->path("payment_proofs/" . $filename));
        }

        // Fallback: Image placeholder pour éviter le crash visuel
        return response()->redirectTo("https://via.placeholder.com/400x300?text=Image+Not+Found");
    }
}
