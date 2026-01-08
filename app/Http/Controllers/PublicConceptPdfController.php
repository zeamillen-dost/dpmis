<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\ConceptProposal; // <-- adjust to your actual model

class PublicConceptPdfController extends Controller
{
    // // Option A: /concept_export_to_pdf?id=12345
    // public function export(Request $request)
    // {
    //     $conceptId = (int) $request->query('id');
    //     if (!$conceptId) {
    //         abort(400, 'Missing concept_id (id).');
    //     }

    //     return $this->buildPdfResponse($conceptId);
    // }

    // Option B: /concept_export_to_pdf/12345
    public function exportPath(int $concept_id)
    {
        return $this->buildPdfResponse($concept_id);
    }

    private function buildPdfResponse(int $conceptId)
    {
        /**
         * IMPORTANT:
         * Replace this with your real data loader.
         * The goal is to gather the same data you show in SubmissionDetails.vue.
         */
        // Example only:
        // $concept = ConceptProposal::with(['user', 'details', 'sites', 'revisions'])->findOrFail($conceptId);

        // If your source-of-truth is submissions, then query by concept_id and join/with relations.
        // $submission = Submission::with([...])->where('concept_id', $conceptId)->firstOrFail();

        // For now, just fail clearly if you haven't wired it yet:
        // abort_unless($concept, 404, 'Concept not found.');

        // ✅ Replace this dummy with real payload:
        $payload = [
            'concept_id' => $conceptId,
            // 'concept' => $concept,
            // 'submission' => $submission,
        ];

        // Render a Blade view into PDF
        $pdf = Pdf::loadView('pdf.concept_export', $payload)
            ->setPaper('a4', 'portrait');

        // Inline open in browser:
        return $pdf->stream("concept_{$conceptId}.pdf");

        // Or force download:
        // return $pdf->download("concept_{$conceptId}.pdf");
    }
}
