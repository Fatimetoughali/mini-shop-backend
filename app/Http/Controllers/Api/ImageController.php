<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;

class ImageController extends Controller
{
    public function show($path)
    {
        // Nettoyage du chemin pour éviter les traversées de répertoire
        $path = str_replace(['..', '\\'], ['', '/'], urldecode($path));

        $disk = Storage::disk('public');

        // Vérifier si le fichier existe tel quel ou avec le préfixe products/
        if (!$disk->exists($path)) {
            $filename = basename($path);
            if ($disk->exists("products/" . $filename)) {
                $path = "products/" . $filename;
            } else {
                abort(404);
            }
        }

        // Retourner le fichier directement avec response()->file()
        // C'est plus robuste pour les fichiers binaires sur Windows
        return response()->file($disk->path($path));
    }
}
