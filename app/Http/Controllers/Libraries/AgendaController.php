<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Agenda as ModelsAgenda;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Libraries\{Agenda,AgendaItems};
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Events\AgendaUpdated; // ⬅️ add this at the top

class AgendaController extends Controller
{

    public function page()
    {
        return Inertia::render('Libraries/Agendas');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Start query using Eloquent
        $query = Agenda::with(["items"]);

        // Filter (search by title or description)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        // Sorting
        if (
            $request->filled('sort') &&
            in_array($request->sort, ['dost_agenda_id', 'title', 'description','enabled'])
        ) {
            $query->orderBy($request->sort, $request->direction === 'desc' ? 'desc' : 'asc');
        }

        // Pagination
        $perPage = $request->input('perPage', 10);
        $agendas = $query->paginate($perPage)->appends($request->all());

        return response()->json([
            'agendas' => $agendas
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
public function show(Request $request, string $slug = 'current')
    {
        try {
            $slug   = Str::of($slug)->slug('-');
            $agenda = ModelsAgenda::where('slug', $slug)->first();

            if (! $agenda) {
                return response()->json([
                    'slug'    => $slug,
                    'payload' => [
                        'header' => [
                            'title'   => '',
                            'subtitle'=> '',
                            'preface' => [],
                            'closing' => ['label' => '', 'text' => ''],
                        ],
                        'sections' => [],
                        'legend'   => ['items' => []],
                    ],
                    'updated_at' => null,
                ]);
            }

            return response()->json([
                'slug'       => $agenda->slug,
                'payload'    => $agenda->payload, // already cast to array
                'updated_at' => $agenda->updated_at,
            ]);
        } catch (\Throwable $e) {
            // DEV-ONLY: shows the real error so you can fix 500 quickly
            return response()->json([
                'message' => 'Server error while loading agenda.',
                'hint'    => $e->getMessage(),
            ], 500);
        }
    }

    // POST /agenda/{slug?} (web route, auth-protected)
    public function store(Request $request, string $slug = 'current')
    {
        // $this->authorize('edit-agenda');

        $data = $request->validate([
            'header'                    => ['required','array'],
            'header.title'              => ['nullable','string'],
            'header.subtitle'           => ['nullable','string'],
            'header.preface'            => ['nullable','array'],
            'header.preface.*.label'    => ['nullable','string'],
            'header.preface.*.text'     => ['nullable','string'],
            'header.closing'            => ['nullable','array'],
            'header.closing.label'      => ['nullable','string'],
            'header.closing.text'       => ['nullable','string'],

            'sections'                  => ['nullable','array'],
            'sections.*.divider'        => ['nullable','boolean'],
            'sections.*.title'          => [
                'nullable','string',
                function ($attribute, $value, $fail) use ($request) {
                    if (preg_match('/^sections\.(\d+)\.title$/', $attribute, $m)) {
                        $i = (int) $m[1];
                        $divider = (bool) data_get($request->input('sections'), "{$i}.divider", false);
                        if (!$divider && blank($value)) {
                            $fail('The section title is required unless this is a divider.');
                        }
                    }
                },
            ],
            'sections.*.color'          => ['nullable','string'],
            'sections.*.rows'           => ['nullable','array'],
            'sections.*.rows.*.time'    => ['nullable','string'],
            'sections.*.rows.*.program' => ['nullable','string'],
            'sections.*.rows.*.nature'  => ['nullable','string'],
            'sections.*.rows.*.agency'  => ['nullable','string'],
            'sections.*.rows.*.status'  => ['nullable','string'],
            'sections.*.rows.*.bg'      => ['nullable','string'],   // <-- this is the fix

            'legend'                    => ['nullable','array'],
            'legend.items'              => ['nullable','array'],
            'legend.items.*.code'       => ['nullable','string'],
            'legend.items.*.text'       => ['nullable','string'],
        ]);


        // $data= $request->validate([
        //     'header' => ['required','array'],
        //     'header.title' => ['nullable','string'],
        //     'header.subtitle' => ['nullable','string'],

        //     'header.preface' => ['nullable','array'],
        //     'header.preface.*.label' => ['nullable','string'],
        //     'header.preface.*.text' => ['nullable','string'],
        //     'header.closing' => ['nullable','array'],
        //     'header.closing.label' => ['nullable','string'],
        //     'header.closing.text' => ['nullable','string'],

        //     // NEW – bottom preface
        //     'header.bottomPreface' => ['nullable','array'],
        //     'header.bottomPreface.*.label' => ['nullable','string'],
        //     'header.bottomPreface.*.text' => ['nullable','string'],
        //     'header.bottomClosing' => ['nullable','array'],
        //     'header.bottomClosing.label' => ['nullable','string'],
        //     'header.bottomClosing.text' => ['nullable','string'],

        //     'sections' => ['nullable','array'],
        //     'sections.*.divider' => ['nullable','boolean'],
        //     'sections.*.title' => ['nullable','string'],
        //     'legend' => ['nullable','array'],
        //     'legend.items' => ['nullable','array'],
        //     'legend.items.*.code' => ['nullable','string'],
        //     'legend.items.*.text' => ['nullable','string'],
        //     ]);


        $payload = [
            'header'   => $data['header'],
            'sections' => $data['sections'] ?? [],
            'legend'   => $data['legend']   ?? ['items' => []],
        ];

        $slug = Str::of($slug)->slug('-');

        $agenda = ModelsAgenda::updateOrCreate(
            ['slug' => $slug],
            [
                'payload'    => $payload,
                'updated_by' => optional($request->user())->id, // no FK, just an int
                'published'  => true,
            ]
        );


         event(new AgendaUpdated($agenda->slug, $payload));
        return response()->json([
            'ok'        => true,
            'slug'      => $agenda->slug,
            'id'        => $agenda->id,
            'payload'   => $payload,       // ← add this
            'updated_at'=> $agenda->updated_at,
        ]);

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Agenda $agenda)
    {        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'enabled' => 'required|integer',
        ]);

        $agenda->update($validated);
        return response()->json($agenda);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Agenda $agenda)
    {        
        $agenda->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
