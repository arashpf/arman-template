<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\WordPressImporter;
use App\Support\CurrentSite;
use Illuminate\Http\Request;
use RuntimeException;

/** Admin-only WordPress WXR import (upload XML, get a report). */
class WordPressImportController extends Controller
{
    public function create(Request $request)
    {
        $this->authorizeAdmin($request);
        return view('admin.wordpress-import', ['report' => session('wp_import_report')]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);
        $request->validate([
            'xml' => ['required', 'file', 'max:20480'],
            'download_media' => ['nullable', 'boolean'],
            'media_hosts' => ['nullable', 'string', 'max:500'],
            'publish' => ['nullable', 'in:keep,publish,draft'],
        ], [], ['xml' => 'فایل صادرات وردپرس']);
        $file = $request->file('xml');
        $extension = strtolower((string) $file->getClientOriginalExtension());
        if (!in_array($extension, ['xml'], true)) {
            return back()->with('error', 'فقط فایل XML صادرات وردپرس (ابزارها ← برون‌بری) پذیرفته می‌شود.');
        }
        $hosts = array_values(array_filter(array_map('trim', explode(',', (string) $request->input('media_hosts', '')))));
        try {
            $report = WordPressImporter::import((string) file_get_contents($file->getRealPath()), [
                'site_id' => CurrentSite::id(),
                'download_media' => $request->boolean('download_media'),
                'media_hosts' => $hosts ?: null,
                'publish' => match ($request->input('publish', 'keep')) {
                    'publish' => true, 'draft' => false, default => null,
                },
            ]);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('wp_import_report', $report)
            ->with('success', 'وارد کردن انجام شد: '.$report['imported'].' جدید، '
                .$report['updated'].' به‌روز، '.$report['skipped'].' ردشده، '.$report['failed'].' ناموفق.');
    }

    private function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('admin'), 403, 'فقط مدیر سایت می‌تواند واردکننده وردپرس را اجرا کند.');
    }
}
