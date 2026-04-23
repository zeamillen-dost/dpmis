<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class DownloadController extends Controller
{
    public function index()
    {
        $disk = Storage::disk('public');
        $basePath = 'Files';

        $rootFiles = collect($disk->files($basePath))
            ->map(fn ($path) => $this->formatFile($path))
            ->values();

        $folders = collect($disk->directories($basePath))
            ->map(function ($folder) use ($disk) {
                $files = collect($disk->files($folder))
                    ->map(fn ($path) => $this->formatFile($path))
                    ->values();

                return [
                    'name' => basename($folder),
                    'path' => $folder,
                    'file_count' => $files->count(),
                    'files' => $files,
                ];
            })
            ->values();

        return Inertia::render('Downloads', [
            'rootFiles' => $rootFiles,
            'folders' => $folders,
        ]);
    }

    protected function formatFile(string $path): array
    {
        return [
            'name' => basename($path),
            'path' => $path,
            'extension' => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
            'download_url' => route('downloads.file', ['path' => $path]),
        ];
    }

    public function download(Request $request)
    {
        $path = str_replace('\\', '/', (string) $request->query('path'));

        if (!$path || !str_starts_with($path, 'Files/')) {
            abort(404);
        }

        $disk = Storage::disk('public');

        if (!$disk->exists($path)) {
            abort(404, 'File not found.');
        }

        return $disk->download($path, basename($path));
    }

    protected function buildPrintViewData(array $payload): array
    {
        return [
            'submission'         => $payload['submission'] ?? [],
            'pillars'            => $payload['pillars'] ?? [],
            'priorityAreas'      => $payload['priorityAreas'] ?? [],
            'hnrda'              => $payload['hnrda'] ?? [],
            'hnrdaItems'         => $payload['hnrdaItems'] ?? [],
            'sdgs'               => $payload['sdgs'] ?? [],
            'grantTypes'         => $payload['grantTypes'] ?? [],
            'agencies'           => $payload['agencies'] ?? [],
            'sites'              => $payload['sites'] ?? [],
            'projectTeamMembers' => $payload['projectTeamMembers'] ?? [],
            'projectBudgetRows'  => $payload['projectBudgetRows'] ?? [],
            'libBudgetRows'      => $payload['libBudgetRows'] ?? [],
            'libBudgetTotals'    => $payload['libBudgetTotals'] ?? [],
            'componentProjects'  => $payload['componentProjects'] ?? [],
             'programEquipments'  => $payload['programEquipments'] ?? [],
        ];
    }

    public function rd(Request $request)
    {
        $payload = json_decode($request->input('payload', '{}'), true);

        $submission = $payload['submission'] ?? [];
        $proposalType = (int) ($submission['proposal_type'] ?? 0);

        abort_unless($proposalType === 2, 404, 'This print template is for RD Project only.');

        return view('exports.rd', $this->buildPrintViewData($payload));
    }

    public function nonrd(Request $request)
    {
        $payload = json_decode($request->input('payload', '{}'), true);

        $submission = $payload['submission'] ?? [];
        $proposalType = (int) ($submission['proposal_type'] ?? 0);

        abort_unless($proposalType === 4, 404, 'This print template is for Non-RD Project only.');

        return view('exports.nonrd', $this->buildPrintViewData($payload));
    }

    public function rdprogram(Request $request)
    {
        $payload = json_decode($request->input('payload', '{}'), true);

        $submission = $payload['submission'] ?? [];
        $proposalType = (int) ($submission['proposal_type'] ?? 0);

        // for now this will handle program templates
        abort_unless(in_array($proposalType, [1, 3], true), 404, 'This print template is for Program only.');

        return view('exports.rdprogram', $this->buildPrintViewData($payload));
    }
}