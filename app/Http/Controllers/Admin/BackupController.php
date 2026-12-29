<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\WorkspaceBackup;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function download(Request $request, WorkspaceBackup $backup): BinaryFileResponse
    {
        $workspace = $request->validate(['workspace' => ['required', Rule::in(['PPAT', 'Notaris'])]])['workspace'];
        $path = $backup->generate($workspace);

        return response()->download($path, 'Backup-'.$workspace.'-'.now()->format('Ymd-His').'.zip', [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }
}
