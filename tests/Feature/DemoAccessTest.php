<?php

namespace Tests\Feature;

use App\Services\DemoPasscodeService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DemoAccessTest extends TestCase
{
    private string $demoRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->demoRoot = storage_path('framework/testing/demo-access');
        config()->set('demos.path', $this->demoRoot);
        config()->set('demos.secret', 'test-demo-secret');
        File::ensureDirectoryExists($this->demoRoot.'/client-sample/assets');
        File::put($this->demoRoot.'/client-sample/index.html', '<h1>Protected demo</h1>');
        File::put($this->demoRoot.'/client-sample/assets/player.js', 'window.demo = true;');
        File::put($this->demoRoot.'/client-sample/assets/player.css', '.demo { display: block; }');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->demoRoot);
        parent::tearDown();
    }

    public function test_demo_package_requires_a_passcode(): void
    {
        $this->get('/demo/client-sample')->assertRedirect(route('demo.index'));
    }

    public function test_invalid_passcode_is_rejected(): void
    {
        $this->from('/demo')->post('/demo/unlock', ['passcode' => '000000'])
            ->assertRedirect('/demo')
            ->assertSessionHasErrors('passcode');
    }

    public function test_valid_passcode_unlocks_index_and_assets(): void
    {
        $code = app(DemoPasscodeService::class)->currentCode();

        $this->post('/demo/unlock', ['passcode' => $code])->assertRedirect(route('demo.index'));
        $this->get('/demo')->assertOk()->assertSee('Client Sample');
        $this->get('/demo/client-sample')
            ->assertRedirect(route('demo.serve', ['demo' => 'client-sample', 'path' => 'index.html']));

        $indexResponse = $this->get('/demo/client-sample/index.html')->assertOk();
        $indexResponse->assertSee('Protected demo', false);

        $assetResponse = $this->get('/demo/client-sample/assets/player.js')->assertOk();
        $this->assertSame(
            realpath($this->demoRoot.'/client-sample/assets/player.js'),
            $assetResponse->baseResponse->getFile()->getPathname()
        );
    }

    public function test_path_traversal_is_not_served(): void
    {
        $this->withSession(['demo_access_expires_at' => time() + 60])
            ->get('/demo/client-sample/../.env')
            ->assertNotFound();
    }

    public function test_direct_html_link_is_restored_after_unlocking(): void
    {
        $this->get('/demo/client-sample/index.html')->assertRedirect(route('demo.index'));

        $code = app(DemoPasscodeService::class)->currentCode();
        $this->post('/demo/unlock', ['passcode' => $code])
            ->assertRedirect('/demo/client-sample/index.html');
    }

    public function test_captivate_index_receives_the_compatibility_shim(): void
    {
        File::put(
            $this->demoRoot.'/client-sample/index.html',
            '<html><head></head><body><script>cpXHRJSLoader.js(lJSFiles,function(){ initializeCP(); });</script></body></html>'
        );

        $response = $this->withSession(['demo_access_expires_at' => time() + 60])
            ->get('/demo/client-sample/index.html')
            ->assertOk();

        $response->assertSee("typeof event.data !== 'string'", false);
        $response->assertSee('cp.model.data.project_main.autoplay = true;', false);
        $response->assertSee('cp.autoPlayNeedsUserClick = function () { return false; };', false);
    }

    public function test_demo_stylesheets_are_served_with_a_browser_safe_mime_type(): void
    {
        $this->withSession(['demo_access_expires_at' => time() + 60])
            ->get('/demo/client-sample/assets/player.css')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/css; charset=UTF-8');
    }
}
