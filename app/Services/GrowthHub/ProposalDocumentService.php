<?php

namespace App\Services\GrowthHub;

use App\Models\GrowthProposal;
use App\Models\GrowthProposalDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProposalDocumentService
{
    public function storeDocument(
        GrowthProposal $proposal,
        UploadedFile $file,
        int $versionNumber,
        ?string $remarks = null,
        ?int $uploadedBy = null
    ): GrowthProposalDocument {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $safeExt = in_array($extension, ['pdf', 'docx'], true) ? $extension : 'pdf';
        $filename = sprintf('v%d_%s.%s', $versionNumber, Str::uuid()->toString(), $safeExt);
        $path = $file->storeAs("growth-proposals/{$proposal->id}", $filename, 'local');

        return GrowthProposalDocument::create([
            'proposal_id' => $proposal->id,
            'version_number' => $versionNumber,
            'original_filename' => $file->getClientOriginalName(),
            'private_file_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => (int) $file->getSize(),
            'revision_remarks' => $remarks,
            'uploaded_by' => $uploadedBy,
        ]);
    }

    public function storeSupportingAgreementDocument(GrowthProposal $proposal, UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $safeExt = in_array($extension, ['pdf', 'docx'], true) ? $extension : 'pdf';
        $filename = sprintf('agreement_%s.%s', Str::uuid()->toString(), $safeExt);

        return $file->storeAs("growth-proposals/{$proposal->id}", $filename, 'local');
    }

    public function downloadDocument(GrowthProposalDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->private_file_path), 404, 'Document file not found.');

        return Storage::disk('local')->download(
            $document->private_file_path,
            $document->original_filename
        );
    }
}
