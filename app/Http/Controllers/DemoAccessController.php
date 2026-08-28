<?php

namespace App\Http\Controllers;

use App\Services\DemoPasscodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function serve(string $demo, ?string $path = null): BinaryFileResponse|RedirectResponse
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

        return response()->file($file, [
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
