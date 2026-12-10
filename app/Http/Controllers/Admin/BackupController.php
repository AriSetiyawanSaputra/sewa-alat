<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PurePhpBackupService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly PurePhpBackupService $backupService,
    ) {}

    public function download(Request $request): StreamedResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();

        if ($actor === null || ! $actor->isAdmin()) {
            abort(403, 'Hanya administrator yang berhak mengunduh backup database.');
        }

        return $this->backupService->streamSqlDownload($actor);
    }
}
