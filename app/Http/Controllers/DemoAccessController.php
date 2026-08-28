<?php

namespace App\Http\Controllers;

use App\Services\DemoPasscodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DemoAccessController extends Controller
{
    public function index(Request $request): View
    {
        $unlocked = (int) $request->session()->get('demo_access_expires_at', 0) > time();

        return view('demo-access.index', [
            'unlocked' => $unlocked,
            'expiresAt' => $unlocked ? (int) $request->session()->get('demo_access_expires_at') : null,
            'demos' => $unlocked ? $this->availableDemos() : [],
        ]);
    }

    public function unlock(Request $request, DemoPasscodeService $passcodes): RedirectResponse
    {
        $validated = $request->validate([
            'passcode' => ['required', 'digits:'.(int) config('demos.digits', 6)],
        ], [
            'passcode.digits' => 'Enter the '.(int) config('demos.digits', 6).'-digit passcode.',
        ]);

        if (! $passcodes->verify($validated['passcode'])) {
            return back()
                ->withErrors(['passcode' => 'That passcode is invalid or has expired.'])
                ->withInput();
        }

        $request->session()->regenerate();
        $request->session()->put(
            'demo_access_expires_at',
            now()->addMinutes(max(1, (int) config('demos.access_minutes', 120)))->timestamp
        );

        return redirect()->intended(route('demo.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['demo_access_expires_at', 'url.intended']);
        $request->session()->regenerateToken();

        return redirect()->route('demo.index');
    }

    public function serve(string $demo, ?string $path = null): BinaryFileResponse|RedirectResponse|Response
    {
        abort_unless((bool) preg_match('/\A[a-zA-Z0-9_-]+\z/', $demo), 404);

        // Captivate packages use relative URLs such as assets/js/.... Serving the
        // entry document at an explicit filename gives the browser the correct
        // /demo/{demo}/ base directory for every relative request.
        if ($path === null) {
            return redirect()->route('demo.serve', [
                'demo' => $demo,
                'path' => 'index.html',
            ]);
        }

        $root = realpath((string) config('demos.path'));
        $demoRoot = $root === false ? false : realpath($root.DIRECTORY_SEPARATOR.$demo);
        abort_unless($root !== false && $demoRoot !== false && is_dir($demoRoot), 404);
        abort_unless($demoRoot === $root.DIRECTORY_SEPARATOR.$demo, 404);

        $file = realpath($demoRoot.DIRECTORY_SEPARATOR.$path);
        abort_unless(
            $file !== false
            && is_file($file)
            && str_starts_with($file, $demoRoot.DIRECTORY_SEPARATOR),
            404
        );

        if (strtolower(pathinfo($file, PATHINFO_BASENAME)) === 'index.html') {
            return $this->serveCaptivateIndex($file);
        }

        return response()->file($file, [
            'Content-Type' => $this->contentTypeFor($file),
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    private function contentTypeFor(string $file): string
    {
        return match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            // Captivate's .json files contain JavaScript wrappers and are read as
            // responseText, so they must not be decoded as ordinary JSON.
            'json', 'txt' => 'text/plain; charset=UTF-8',
            'html', 'htm' => 'text/html; charset=UTF-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'jpg', 'jpeg' => 'image/jpeg',
            'pdf' => 'application/pdf',
            'mp3' => 'audio/mpeg',
            default => 'application/octet-stream',
        };
    }

    private function serveCaptivateIndex(string $file): Response
    {
        $html = (string) file_get_contents($file);

        // Captivate 11's message listener assumes every postMessage payload is
        // JSON text. Browser extensions commonly send objects, which makes the
        // legacy listener throw before or during playback initialization.
        $messageGuard = <<<'HTML'
<script>
window.addEventListener('message', function (event) {
    if (typeof event.data !== 'string') {
        event.stopImmediatePropagation();
    }
}, true);
</script>
HTML;

        $html = preg_replace_callback(
            '/<head\b[^>]*>/i',
            fn (array $match) => $match[0]."\n".$messageGuard,
            $html,
            1
        ) ?? $html;

        // These packages were published with autoplay disabled but without a
        // usable poster/play control (the generated control is 0x0). At this
        // callback all runtime files are loaded, but the movie has not yet been
        // initialized, making this the safe point to enable playback.
        $html = preg_replace_callback(
            '/cpXHRJSLoader\.js\(lJSFiles,function\(\)\s*\{/',
            fn (array $match) => $match[0]."\n                            cp.model.data.project_main.autoplay = true;\n                            cp.autoPlayNeedsUserClick = function () { return false; };",
            $html,
            1
        ) ?? $html;

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    private function availableDemos(): array
    {
        $root = (string) config('demos.path');
        if (! is_dir($root)) {
            return [];
        }

        $catalog = (array) config('demos.catalog', []);
        $demos = [];

        foreach (new \DirectoryIterator($root) as $entry) {
            if ($entry->isDot() || ! $entry->isDir()) {
                continue;
            }

            $slug = $entry->getFilename();
            if (! is_file($entry->getPathname().DIRECTORY_SEPARATOR.'index.html')) {
                continue;
            }

            $details = (array) ($catalog[$slug] ?? []);
            $demos[] = [
                'slug' => $slug,
                'title' => $details['title'] ?? Str::headline($slug),
                'description' => $details['description'] ?? 'Interactive e-learning sample.',
            ];
        }

        usort($demos, fn (array $a, array $b) => strnatcasecmp($a['title'], $b['title']));

        return $demos;
    }
}
