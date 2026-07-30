<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Term;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class TermDocumentController extends Controller
{
    public function view(Term $term): BinaryFileResponse
    {
        abort_if(! $term->file_path || ! Storage::disk('local')->exists($term->file_path), 404);
        return response()->file(Storage::disk('local')->path($term->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.addslashes($term->original_file_name ?? 'termo.pdf').'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(Term $term): BinaryFileResponse
    {
        abort_if(! $term->file_path || ! Storage::disk('local')->exists($term->file_path), 404);
        return response()->download(Storage::disk('local')->path($term->file_path), $term->original_file_name ?? 'termo.pdf');
    }
}
