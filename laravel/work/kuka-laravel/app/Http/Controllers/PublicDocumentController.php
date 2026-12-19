<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PublicDocumentController extends Controller
{
    public function __invoke(Document $document): StreamedResponse
    {
        abort_unless($document->status === Document::STATUS_PUBLISHED && $document->published_at !== null, 404);
        $version = $document->currentVersion;
        $media = $version?->mediaAsset;
        abort_unless($media !== null && $media->mime_type === 'application/pdf', 404);
        abort_unless(Storage::disk($media->disk)->exists($media->path), 404);

        return Storage::disk($media->disk)->response($media->path, $media->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'public, max-age=300',
        ], 'inline');
    }
}
