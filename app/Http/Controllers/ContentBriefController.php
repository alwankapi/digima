<?php

namespace App\Http\Controllers;

use App\Models\Content;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ContentBriefController extends Controller
{
    public function download(Request $request, Content $content): Response
    {
        $user = $request->user();

        // Ownership check: Content Planner owner OR assigned Editor
        abort_unless(
            $content->planner_id === $user->id || $content->editor_id === $user->id,
            403,
            'Anda tidak memiliki akses ke brief konten ini.'
        );

        $content->load(['campus', 'pillar', 'type', 'planner', 'editor', 'talent', 'platforms']);

        $pdf = Pdf::loadView('content-brief.pdf', ['content' => $content]);

        if ($request->boolean('preview')) {
            return $pdf->stream("brief-{$content->content_code}.pdf");
        }

        return $pdf->download("brief-{$content->content_code}.pdf");
    }
}
