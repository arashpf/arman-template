<?php
namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Services\CourseService;
use App\Support\Theme;
use Illuminate\Http\Request;
use RuntimeException;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::published()->withCount('lessons')->paginate(12)->withQueryString();
        return view(Theme::view('growth.courses-index'), ['courses' => $courses]);
    }

    public function show(string $slug)
    {
        $course = Course::published()->where('slug', $slug)
            ->with(['lessons' => fn ($q) => $q->where('is_published', true)])->firstOrFail();
        return view(Theme::view('growth.course-show'), ['course' => $course]);
    }

    public function enroll(Request $request, string $slug)
    {
        abort_if(filled($request->input('website')), 422); // honeypot
        $course = Course::published()->where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'payment_method' => ['nullable', 'in:zibal,offline'],
        ]);
        $result = CourseService::purchase($course, $data, $request->user()?->id, $data['payment_method'] ?? 'zibal');
        $enrollment = $result['enrollment'];
        $order = $result['order'];
        if (!$order || $enrollment->isActive()) {
            return redirect()->route('courses.learn', $enrollment->access_token)
                ->with('success', $result['already_active']
                    ? 'شما قبلاً در این دوره ثبت‌نام کرده‌اید؛ این لینک دسترسی شماست.'
                    : 'ثبت‌نام شما انجام شد. این لینک دسترسی شخصی شماست؛ آن را نگه دارید.');
        }
        session(['last_order_number' => $order->number]);
        if (($data['payment_method'] ?? 'zibal') === 'offline') {
            return redirect()->route('checkout.done', $order->number)
                ->with('success', 'سفارش دوره ثبت شد. مبلغ را واریز و رسید را از همین صفحه ارسال کنید؛ پس از تأیید مدیر دسترسی دوره فعال می‌شود.');
        }
        $gateway = app(\App\Services\ZibalGateway::class);
        if (!$gateway->isConfigured()) {
            return redirect()->route('checkout.done', $order->number)
                ->with('error', 'درگاه پرداخت هنوز تنظیم نشده است؛ سفارش دوره ثبت شد و پس از هماهنگی پرداخت، دسترسی فعال می‌شود.');
        }
        try {
            return redirect()->away($gateway->request($order, route('payment.callback'), $order->balanceDue()));
        } catch (RuntimeException $e) {
            return redirect()->route('checkout.done', $order->number)->with('error', $e->getMessage());
        }
    }

    /** Student area, addressed by the unguessable access token. */
    public function learn(string $token)
    {
        $enrollment = $this->enrollment($token);
        if (!$enrollment->isActive()) {
            return redirect()->route('courses.show', $enrollment->course->slug)
                ->with('error', 'پرداخت این دوره هنوز کامل نشده است؛ پس از پرداخت موفق دسترسی فعال می‌شود.');
        }
        $course = $enrollment->course()->with(['lessons' => fn ($q) => $q->where('is_published', true)])->firstOrFail();
        return view(Theme::view('growth.course-learn'), [
            'enrollment' => $enrollment, 'course' => $course,
        ]);
    }

    public function lesson(string $token, int $lessonId)
    {
        $enrollment = $this->enrollment($token);
        $lesson = Lesson::where('course_id', $enrollment->course_id)
            ->where('is_published', true)->findOrFail($lessonId);
        abort_unless($enrollment->isActive() || $lesson->is_preview, 403, 'دسترسی این دوره فعال نیست.');
        // Strip correct answers before anything reaches the browser.
        $quiz = collect((array) $lesson->quiz)->map(fn ($q) => [
            'question' => $q['question'] ?? '',
            'options' => array_values((array) ($q['options'] ?? [])),
        ])->all();
        return view(Theme::view('growth.course-lesson'), [
            'enrollment' => $enrollment, 'lesson' => $lesson, 'quiz' => $quiz,
            'passed' => $lesson->hasQuiz() && CourseService::hasPassed($enrollment, $lesson),
        ]);
    }

    public function complete(Request $request, string $token, int $lessonId)
    {
        $enrollment = $this->enrollment($token);
        $lesson = Lesson::where('course_id', $enrollment->course_id)->findOrFail($lessonId);
        try {
            CourseService::completeLesson($enrollment, $lesson);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('courses.learn', $token)->with('success', 'درس تکمیل شد.');
    }

    public function quiz(Request $request, string $token, int $lessonId)
    {
        $enrollment = $this->enrollment($token);
        $lesson = Lesson::where('course_id', $enrollment->course_id)->findOrFail($lessonId);
        $answers = (array) $request->input('answers', []);
        try {
            $attempt = CourseService::submitQuiz($enrollment, $lesson, $answers);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with($attempt->passed ? 'success' : 'error',
            $attempt->passed
                ? 'آفرین! آزمون را با نمره '.$attempt->score_percent.'٪ گذراندید.'
                : 'نمره شما '.$attempt->score_percent.'٪ شد و به حد نصاب نرسید؛ دوباره تلاش کنید.');
    }

    public function certificate(string $token)
    {
        $enrollment = $this->enrollment($token);
        abort_unless($enrollment->isActive() && $enrollment->completed_at && $enrollment->certificate_code, 404);
        return view(Theme::view('growth.course-certificate'), [
            'enrollment' => $enrollment, 'course' => $enrollment->course,
        ]);
    }

    private function enrollment(string $token): CourseEnrollment
    {
        return CourseEnrollment::where('access_token', $token)->with('course')->firstOrFail();
    }
}
