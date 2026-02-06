<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Chatbot;
use App\Models\Chatbot2;



class ChatbotController extends Controller
{
    public function ask(Request $request)
    {
        $validated = $request->validate([
            'query' => 'required|string|max:500',
        ]);

        $q = trim($validated['query']);
        $qLower = mb_strtolower($q);
// normalize some common taglish words
        $qLower = str_replace([' sa ', ' ng ', ' mga '], [' in ', ' of ', ' '], $qLower);

        /*
        |--------------------------------------------------------------------------
        | DYNAMIC: HOW MANY ONGOING PROJECTS IN <LOCATION>
        | Example: "how many ongoing projects in laguna"
        |--------------------------------------------------------------------------
        */
        if (preg_match('/how many\s+ongoing\s+projects?\s+in\s+([a-z0-9\s\-]+)\??/i', $qLower, $m)) {
            $location = trim($m[1]);
            $locationTitle = ucwords($location);

            $count = Chatbot2::query()
                ->where('status', 'LIKE', '%Ongoing%')
                ->where('location', 'LIKE', '%' . $location . '%')
                ->count();

            return response()->json([
                'answer' => "There are {$count} ongoing project(s) in {$locationTitle}.",
                'matched' => true,
                'type' => 'dynamic_count_ongoing_location'
            ]);
        }
            /*
            |--------------------------------------------------------------------------
            | HOW MANY PROJECTS IN LOCATION (Taglish + English)
            |--------------------------------------------------------------------------
            */
            if (preg_match('/(how many|ilan)\s+(ongoing\s+)?projects?\s+(in|sa)\s+([a-z0-9\s\-]+)/i', $qLower, $m)) {
                $isOngoing = !empty($m[2]);
                $location = trim($m[4]);
                $locationTitle = ucwords($location);

                $query = Chatbot2::query()
                    ->where('location', 'LIKE', '%' . $location . '%');

                if ($isOngoing) {
                    $query->where('status', 'LIKE', '%Ongoing%');
                }

                $count = $query->count();

                $typeText = $isOngoing ? "ongoing project(s)" : "project(s)";

                return response()->json([
                    'answer' => "May {$count} {$typeText} sa {$locationTitle}.",
                    'matched' => true,
                    'type' => 'dynamic_count_taglish'
                ]);
            }


        /*
        |--------------------------------------------------------------------------
        | DYNAMIC: HOW MANY ONGOING PROJECTS?
        | Example: "how many ongoing projects"
        |--------------------------------------------------------------------------
        */
        if (preg_match('/how many\s+ongoing\s+projects?\??/i', $qLower)) {
            $count = Chatbot2::query()
                ->where('status', 'LIKE', '%Ongoing%')
                ->count();

            return response()->json([
                'answer' => "There are {$count} ongoing project(s).",
                'matched' => true,
                'type' => 'dynamic_count_ongoing'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | DYNAMIC: LIST PROJECTS IN <LOCATION>
        | Example: "list projects in laguna"
        |--------------------------------------------------------------------------
        */
        if (preg_match('/(list|pakita|show)\s+projects?\s+(in|sa)\s+([a-z0-9\s\-]+)/i', $qLower, $m)) {
            $location = trim($m[3]);
            $locationTitle = ucwords($location);

            $items = Chatbot2::where('location', 'LIKE', "%$location%")->get();

            if ($items->isEmpty()) {
                return response()->json([
                    'answer' => "Walang projects sa {$locationTitle}.",
                    'matched' => true
                ]);
            }

            $lines = $items->values()->map(function ($p, $i) {
                return ($i+1).". {$p->title} — {$p->status}";
            })->implode("\n");

            return response()->json([
                'answer' => "Ito ang projects sa {$locationTitle}:\n".$lines,
                'matched' => true
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | DYNAMIC: PROJECTS BY STATUS
        | Example: "projects by status"
        |--------------------------------------------------------------------------
        */
        if (preg_match('/projects\s+(by|per)\s+status\??/i', $qLower)) {
            $rows = Chatbot2::query()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->orderByDesc('total')
                ->get();

            if ($rows->isEmpty()) {
                return response()->json([
                    'answer' => "Wala pang project data to summarize by status.",
                    'matched' => true,
                    'type' => 'dynamic_projects_by_status'
                ]);
            }

            $lines = $rows->map(function ($r) {
                return "- {$r->status}: {$r->total}";
            })->implode("\n");

            return response()->json([
                'answer' => "Projects by status:\n" . $lines,
                'matched' => true,
                'type' => 'dynamic_projects_by_status'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | DYNAMIC: AVERAGE BUDGET
        | Example: "average budget"
        |--------------------------------------------------------------------------
        */
        if (preg_match('/(average|avg|magkano\s+average)\s+budget/i', $qLower)) {
            $avg = Chatbot2::avg('budget');

            return response()->json([
                'answer' => "Ang average budget ng projects ay ₱".number_format($avg,2),
                'matched' => true
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | DYNAMIC: TOTAL BUDGET IN <LOCATION>
        | Example: "total budget in laguna"
        |--------------------------------------------------------------------------
        */
        if (preg_match('/(total|magkano|budget)\s+(budget\s+)?(in|sa)\s+([a-z0-9\s\-]+)/i', $qLower, $m)) {
            $location = trim($m[4]);
            $locationTitle = ucwords($location);

            $sum = Chatbot2::where('location', 'LIKE', "%$location%")->sum('budget');

            return response()->json([
                'answer' => "Ang total budget sa {$locationTitle} ay ₱".number_format($sum,2),
                'matched' => true
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | DYNAMIC: BUDGET PER REGION (VISUAL / GRAPH)
        | Examples:
        | - "budget per region"
        | - "graph budget per region"
        | - "pakita budget per region"
        |--------------------------------------------------------------------------
        */
        if (preg_match('/(budget\s+per\s+region|budget\s+by\s+region|graph\s+budget\s+per\s+region|pakita\s+budget\s+per\s+region)/i', $qLower)) {

            $rows = Chatbot2::query()
                ->selectRaw('region, SUM(budget) as total_budget')
                ->whereNotNull('region')
                ->groupBy('region')
                ->orderByDesc('total_budget')
                ->get();

            if ($rows->isEmpty()) {
                return response()->json([
                    'answer' => "Wala pang data to show budget per region.",
                    'matched' => true,
                    'type' => 'chart_budget_per_region'
                ]);
            }

            $labels = $rows->pluck('region')->values()->toArray();
            $values = $rows->pluck('total_budget')->map(fn($v) => (float)$v)->values()->toArray();

            return response()->json([
                'answer' => "Here’s the budget per region (bar chart).",
                'matched' => true,
                'type' => 'chart_budget_per_region',
                'chart' => [
                    'chart_type' => 'bar',
                    'title' => 'Budget per Region',
                    'labels' => $labels,
                    'values' => $values,
                    'value_format' => 'currency_php'
                ],
            ]);
        }



        /*
        |--------------------------------------------------------------------------
        | FALLBACK: Knowledge Base (Chatbot table)
        |--------------------------------------------------------------------------
        */
        $best = Chatbot::query()
            ->where('is_active', 1)
            ->where('question', 'LIKE', '%' . $q . '%')
            ->orderByRaw('LENGTH(question) ASC')
            ->first();

        if (!$best) {
            $tokens = preg_split('/\s+/', mb_strtolower($q));
            $best = Chatbot::query()
                ->where('is_active', 1)
                ->where(function ($sub) use ($tokens) {
                    foreach ($tokens as $t) {
                        if (mb_strlen($t) >= 3) {
                            $sub->orWhere('keywords', 'LIKE', '%' . $t . '%')
                                ->orWhere('question', 'LIKE', '%' . $t . '%');
                        }
                    }
                })
                ->first();
        }

        if (!$best) {
            return response()->json([
                'answer' => "Sorry, wala pa akong sagot diyan for now. Please try rephrasing.",
                'matched' => false,
            ]);
        }

        return response()->json([
            'answer' => $best->answer,
            'matched' => true,
            'matched_question' => $best->question,
        ]);
    }

}
