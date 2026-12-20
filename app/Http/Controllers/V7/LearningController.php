<?php
namespace App\Http\Controllers\V7;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\LearningPath;
use App\Services\Industries\LearningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Education front (v8 Blade + v7 JSON compatibility, URLs unchanged).
 * /learning-paths and /assignments render for browsers; /learning-paths/{slug}
 * is the new v8 detail page. JSON consumers keep the exact v7 payloads.
 */
class LearningController extends V7Controller
{
    public function paths(Request $request)
    {
        $paths = LearningPath::published()->get();
        if ($this->wantsJson($request)) {
            return response()->json(['data' => $paths->map(fn (LearningPath $p) => [
                'id' => $p->id, 'title' => $p->title, 'slug' => $p->slug,
                'description' => $p->description, 'level' => $p->level,
                'courses' => $p->courses()->map(fn ($c) => [
                    'id' => $c->id, 'title' => $c->title, 'slug' => $c->slug, 'price' => (int) $c->price,
                ])->all(),
            ])->all()]);
        }
        $courses = Schema::hasTable('courses')
            ? Course::published()->withCount('lessons')->limit(12)->get()
            : collect();

        return $this->industryView('education.paths', [
            'paths' => $paths,
            'courses' => $courses,
        ]);
    }

    /** v8 detail page for one learning path (new URL, nothing replaced). */
    public function pathShow(Request $request, string $slug)
    {
        $path = LearningPath::published()->where('slug', $slug)->firstOrFail();
        if ($this->wantsJson($request)) {
            return response()->json(['data' => [
                'id' => $path->id, 'title' => $path->title, 'slug' => $path->slug,
                'description' => $path->description, 'level' => $path->level,
                'courses' => $path->courses()->map(fn ($c) => [
                    'id' => $c->id, 'title' => $c->title, 'slug' => $c->slug, 'price' => (int) $c->price,
                ])->all(),
            ]]);
        }

        return $this->industryView('education.path-show', [
            'path' => $path,
            'courses' => $path->courses(),
        ]);
    }

    public function assignments(Request $request)
    {
        $assignments = Assignment::published()->get();
        if ($this->wantsJson($request)) {
            return response()->json(['data' => $assignments->map(fn (Assignment $a) => [
                'id' => $a->id, 'title' => $a->title, 'course_id' => $a->course_id,
                'learning_path_id' => $a->learning_path_id,
                'due_at' => $a->due_at?->toIso8601String(), 'max_score' => (int) $a->max_score,
                'is_open' => $a->isOpen(),
            ])->all()]);
        }

        return $this->industryView('education.assignments', ['assignments' => $assignments]);
    }

    public function submit(Request $request, int $assignmentId)
    {
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:20000'],
            'file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,zip,doc,docx,txt,png,jpg'],
        ]);
        $assignment = Assignment::published()->findOrFail($assignmentId);
        $path = null;
        if ($request->hasFile('file')) {
            // Private disk; never web-accessible directly.
            $path = $request->file('file')->store('assignment-submissions/'.$request->user()->id, 'local');
        }
        try {
            $submission = LearningService::submit($assignment, $request->user(), $data['body'] ?? null, $path);
        } catch (RuntimeException $e) {
            return $this->fail($request, $e);
        }
        return $this->respond($request, ['id' => $submission->id, 'status' => $submission->status],
            'پاسخ تکلیف ارسال شد.', 201);
    }

    public function mySubmissions(Request $request)
    {
        $items = AssignmentSubmission::where('user_id', $request->user()->id)
            ->with('assignment')->latest('id')->paginate($this->perPage($request));
        if ($this->wantsJson($request)) {
            return response()->json($items->through(fn (AssignmentSubmission $s) => [
                'id' => $s->id, 'assignment' => $s->assignment?->title, 'status' => $s->status,
                'score' => $s->score, 'feedback' => $s->feedback,
                'submitted_at' => $s->submitted_at?->toIso8601String(),
            ]));
        }

        return $this->industryView('education.my-submissions', ['submissions' => $items]);
    }
}
