<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class CSFController extends Controller
{
    /**
     * Return CSF feedback questions from the database
     */
    public function getQuestions()
    {
        $questions = DB::table('utxvj_pm_submission_csf_questions')
            ->where('important', 1)
            ->orderBy('csfq_id')
            ->get(['csfq_id as id', 'question', 'comments']);

        return response()->json($questions);
    }

    /**
     * Save CSF feedback response
     */
    public function submit(Request $request)
    {
        $userId = $request->input('user_id') ?? ($request->input('user')['user_id'] ?? null);

        if (!$userId) {
            return response()->json(['error' => 'User ID is required'], 422);
        }

        // Validate basic required fields
        $request->validate([
            'concept_id' => 'required|integer|exists:utxvj_pm_submissions_conceptproposal,concept_id',
            'feedback' => 'required|array',
        ]);

        // Build feedback data in required flat format
        $feedbackData = [];

        foreach ($request->input('feedback') as $index => $item) {
            $qNum = $index + 1;
            $feedbackData["csf_q{$qNum}"] = (string) ($item['response'] ?? '');
            $feedbackData["csfq_comments{$qNum}"] = (string) ($item['comment'] ?? '');
        }

        $feedbackData['csf_age']     = (string) ($request->input('user.age') ?? '');
        $feedbackData['csf_q10']     = (string) ($request->input('discovery') ?? '');
        $feedbackData['csf_q11']     = (string) ($request->input('suggestion') ?? '');
        $feedbackData['csfagreement'] = $request->input('csfagreement') === 'on' ? 'on' : '';

        DB::table('utxvj_pm_submission_csf')->insert([
            'concept_id'     => $request->input('concept_id'),
            'submission_id'  => $request->input('submission_id') ?? 0,
            'csfqset_id'     => 1,
            'feedback'       => json_encode($feedbackData),
            'user_id'        => $userId,
            'date_submitted' => now(),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return response()->json(['message' => 'CSF submitted successfully.']);
    }




    /**
     * Optional: get CSF configuration (title, subtitle, notes, etc.)
     */
    public function getCsfHeader()
    {
        $config = DB::table('utxvj_pm_submission_csfqset_data')
            ->where('csfqset_id', 1)
            ->first();

        return response()->json($config);
    }
}
