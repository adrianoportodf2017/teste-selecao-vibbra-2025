<?php

// app/Http/Controllers/DealPhotoController.php
namespace App\Http\Controllers;

use App\Models\DealPhoto;

class DealPhotoController extends Controller
{
    public function show(DealPhoto $photo)
    {
        // Se temos imagem no banco (base64), decodifica e envia
        if (!empty($photo->image_b64)) {
            $bin  = base64_decode($photo->image_b64, true);
            if ($bin === false) {
                return response()->json(['message' => 'Corrupted image'], 500);
            }

            $mime = $photo->mime ?: 'image/jpeg';
            $size = $photo->size ?: strlen($bin);
            $etag = $photo->checksum ?: md5($bin);

            $headers = [
                'Content-Type'   => $mime,
                'Content-Length' => $size,
                'Cache-Control'  => 'public, max-age=31536000, immutable',
                'ETag'           => $etag,
            ];

            if (request()->header('If-None-Match') === $etag) {
                return response('', 304, $headers);
            }

            return response($bin, 200, $headers);
        }

        // Legado: se só tiver URL em src, redireciona
        if ($photo->src) {
            return redirect()->away($photo->src, 302);
        }

        return response()->json(['message' => 'Not found'], 404);
    }
}
