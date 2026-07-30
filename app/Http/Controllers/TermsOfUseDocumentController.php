<?php

namespace App\Http\Controllers;

use App\Models\TermsOfUse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TermsOfUseDocumentController extends Controller
{
    public function active(): Response
    {
        $term = TermsOfUse::active();

        abort_if($term === null, 404, 'Nenhum termo de uso vigente foi encontrado.');

        return response([
            'id' => $term->id,
            'title' => $term->title,
            'version' => $term->version,
            'view_url' => route('terms.view', $term),
            'download_url' => route('terms.download', $term),
        ]);
    }

    public function view(TermsOfUse $term): BinaryFileResponse
    {
        abort_unless(Storage::disk('local')->exists($term->file_path), 404);

        return response()->file(
            Storage::disk('local')->path($term->file_path),
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' .
                    addslashes($term->original_file_name) . '"',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    public function download(TermsOfUse $term): BinaryFileResponse
    {
        abort_unless(Storage::disk('local')->exists($term->file_path), 404);

        return response()->download(
            Storage::disk('local')->path($term->file_path),
            $term->original_file_name,
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}
