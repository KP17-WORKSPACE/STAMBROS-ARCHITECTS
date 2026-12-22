<?php

namespace Tests\Feature;

use App\Admin\Registry;
use App\Models\Article;
use App\Models\Client;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\SeededTestCase;

class AdminTest extends SeededTestCase
{
    public function test_every_admin_address_needs_a_login()
    {
        foreach (Route::getRoutes() as $route) {
            if (strpos((string) $route->getName(), 'admin.') !== 0) {
                continue;
            }
            $method = $route->methods()[0];
            $url = '/' . preg_replace(['/\{resource\}/', '/\{key\}/', '/\{\w+\}/'], ['services', 'services', '1'], $route->uri());
            $this->call($method, $url)->assertRedirect(route('login'));
        }
    }

    public function test_every_admin_address_checks_permission()
    {
        $this->actingAs(User::factory()->create()); // No role at all.
        $open = ['admin.dashboard', 'admin.logout', 'admin.profile', 'admin.profile.update', 'admin.notifications'];
        $lead = Lead::create(['name' => 'L', 'email' => 'l@example.com']);
        $lead->followUps()->create(['type' => 'call', 'due_at' => now()]);
        $lead->documents()->create(['original_name' => 'a', 'path' => 'a', 'mime_type' => 'a', 'size' => 1]);
        Media::create(['path' => 'a', 'original_name' => 'a', 'mime_type' => 'image/png', 'size' => 1, 'sha1' => str_repeat('a', 40)]);
        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            if (strpos($name, 'admin.') !== 0 || in_array($name, $open, true)) {
                continue;
            }
            $url = '/' . preg_replace(['/\{resource\}/', '/\{key\}/', '/\{type\}/', '/\{\w+\}/'], ['services', 'services', 'leads', '1'], $route->uri());
            $status = $this->call($route->methods()[0], $url)->getStatusCode();
            $this->assertSame(403, $status, $route->methods()[0] . ' ' . $url);
        }
        $this->get('/admin')->assertOk();
    }

    public function test_login_throttle_and_blocked_user()
    {
        $user = $this->user('Admin');
        $user->update(['password' => Hash::make('correct-password')]);
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'correct-password'])->assertRedirect('/admin');
        $this->assertAuthenticated();
        $this->get('/admin')->assertOk();
        $user->fresh()->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();
        $this->get('/admin')->assertRedirect(route('login'));
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'correct-password'])->assertSessionHasErrors('email');
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/admin/login', ['email' => $user->email, 'password' => 'x']);
        }
        $this->assertStringContainsString('Too many attempts', session('errors')->first());
    }

    public function test_password_can_be_changed()
    {
        $user = $this->user('Admin');
        $this->actingAs($user)->get(route('admin.profile'))->assertOk();
        $this->put(route('admin.profile.update'), ['current_password' => 'wrong', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])->assertSessionHasErrors('current_password');
        $this->put(route('admin.profile.update'), ['current_password' => 'password', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
        $this->get('/admin')->assertOk();
    }

    public function test_every_module_lists_opens_and_saves()
    {
        $this->actingAs($this->user());
        $client = Client::create(['name' => 'C']);
        $samples = [
            'pages' => ['title' => 'P', 'template' => 'default', 'status' => 'draft'],
            'services' => ['name' => 'S', 'position' => 9, 'status' => 'draft'],
            'portfolio' => ['title' => 'P', 'position' => 9, 'status' => 'draft', 'images' => [['path' => 'media/a.jpg', 'alt' => 'x', 'caption' => '']]],
            'portfolio-categories' => ['name' => 'PC', 'position' => 1],
            'articles' => ['title' => 'A', 'status' => 'published', 'body' => '<p>Text</p>', 'categories' => [1]],
            'article-categories' => ['name' => 'AC', 'position' => 1],
            'article-tags' => ['name' => 'T'],
            'authors' => ['name' => 'Au'],
            'testimonials' => ['client_name' => 'T', 'content' => 'Good', 'position' => 1],
            'team' => ['name' => 'T', 'position' => 1, 'is_active' => 1],
            'menu-items' => ['menu_id' => 1, 'label' => 'L', 'url' => '/services', 'style' => 'link', 'position' => 1],
            'redirects' => ['from_path' => '/old/', 'to_url' => '/services', 'status_code' => 301, 'is_active' => 1],
            'clients' => ['name' => 'C2', 'email' => 'c@example.com'],
            'projects' => ['title' => 'P', 'client_id' => $client->id, 'status' => 'planning', 'progress' => 0],
            'users' => ['name' => 'U', 'email' => 'u@example.com', 'role' => 'Admin', 'password' => 'long-password', 'is_active' => 1],
        ];
        $this->assertSame(array_keys(Registry::RESOURCES), array_keys($samples));
        foreach ($samples as $key => $data) {
            $model = Registry::find($key)->model;
            $before = $model::max('id');
            $this->get(route('admin.resource.create', $key))->assertOk();
            $this->post(route('admin.resource.store', $key), [])->assertSessionHasErrors();
            $this->post(route('admin.resource.store', $key), $data)->assertSessionHasNoErrors();
            $id = $model::max('id');
            $this->assertGreaterThan($before, $id, $key);
            $this->get(route('admin.resource.index', [$key, 'q' => 'a']))->assertOk();
            $this->get(route('admin.resource.edit', [$key, $id]))->assertOk();
            $this->put(route('admin.resource.update', [$key, $id]), array_diff_key($data, ['password' => 1]))->assertSessionHasNoErrors();
            $this->delete(route('admin.resource.destroy', [$key, $id]))->assertSessionHas('success');
            $this->assertNull($model::find($id), $key);
            if (Registry::find($key)->softDeletes()) {
                $this->get(route('admin.resource.index', [$key, 'trash' => 1]))->assertOk();
                $this->post(route('admin.resource.restore', [$key, $id]))->assertRedirect();
                $this->assertNotNull($model::find($id));
            }
        }
    }

    public function test_changed_slug_redirects_without_chains()
    {
        $this->actingAs($this->user());
        $article = Article::create(['title' => 'A', 'slug' => 'one', 'body' => '<p>x</p>', 'status' => 'published']);
        foreach (['two', 'three'] as $slug) {
            $this->put(route('admin.resource.update', ['articles', $article->id]), ['title' => 'A', 'slug' => $slug, 'body' => '<p>x</p>', 'status' => 'published'])->assertSessionHasNoErrors();
        }
        $this->get('/journal/one')->assertRedirect('/journal/three');
        $this->get('/journal/two')->assertRedirect('/journal/three');
        $this->put(route('admin.resource.update', ['articles', $article->id]), ['title' => 'A', 'slug' => 'one', 'body' => '<p>x</p>', 'status' => 'published']);
        $this->get('/journal/one')->assertOk();
        $this->get('/journal/three')->assertRedirect('/journal/one');
    }

    public function test_redirect_loops_are_refused()
    {
        $this->actingAs($this->user());
        Redirect::create(['from_path' => '/b', 'to_url' => '/a']);
        $save = function ($from, $to) {
            return $this->post(route('admin.resource.store', 'redirects'), ['from_path' => $from, 'to_url' => $to, 'status_code' => 301, 'is_active' => 1]);
        };
        $save('/a', '/b')->assertSessionHasErrors('to_url');
        $save('/x', '/x')->assertSessionHasErrors('to_url');
        $save('/c', '/b')->assertSessionHasErrors('to_url');
        $save('/admin/login', '/')->assertSessionHasErrors('from_path');
        $save('/d', 'javascript:alert(1)')->assertSessionHasErrors('to_url');
    }

    public function test_homepage_draft_preview_and_publish()
    {
        $this->actingAs($this->user('Content Editor'));
        $section = Page::home()->sections->firstWhere('type', 'hero');
        $this->get(route('admin.home.edit'))->assertOk();
        foreach (Page::home()->sections as $item) {
            $this->get(route('admin.sections.edit', $item))->assertOk();
        }
        $content = ['heading' => "New <b>words</b>\n*here*"] + $section->content;
        $this->put(route('admin.sections.update', $section), ['content' => $content, 'action' => 'draft'])->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('New &lt;b&gt;', false);
        $this->get(route('admin.preview', ['pages', Page::home()->id]))->assertOk()->assertSee('New &lt;b&gt;words&lt;/b&gt;<br><em>here</em>', false)->assertSee('noindex');
        $this->post(route('admin.sections.publish', Page::home()));
        $this->get('/')->assertSee('New &lt;b&gt;', false);

        $this->post(route('admin.sections.toggle', $section));
        $this->get('/')->assertDontSee('class="hero"', false);
        $this->post(route('admin.sections.move', Page::home()->sections[1]), ['direction' => 'up']);
        $this->assertSame('intro', Page::home()->sections[0]->type);
        $this->delete(route('admin.sections.destroy', $section))->assertSessionHas('error');
        $this->put(route('admin.home.seo'), ['seo' => ['title' => 'New title', 'is_indexable' => 1, 'is_followable' => 1]])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('<title>New title</title>', false);
    }

    public function test_settings_change_the_site()
    {
        $this->actingAs($this->user());
        $this->get(route('admin.settings.edit'))->assertOk();
        $data = ['footer_tagline' => 'Changed tagline'] + Setting::cached();
        $this->put(route('admin.settings.update'), $data)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Changed tagline');
        $this->put(route('admin.settings.update'), ['map_embed_url' => 'https://evil.example/'] + $data)->assertSessionHasErrors('map_embed_url');
    }

    public function test_images_are_resized_reused_and_protected()
    {
        Storage::fake('public');
        $this->actingAs($this->user('Content Editor'));
        $file = UploadedFile::fake()->image('My House.jpg', 1200, 800);
        $item = $this->postJson(route('admin.media.store'), ['files' => [$file]])->assertOk()->json('items.0');
        $media = Media::find($item['id']);
        $this->assertSame([480, 960, 1200], array_keys($media->variants));
        Storage::disk('public')->assertExists(array_values($media->variants));
        $this->postJson(route('admin.media.store'), ['files' => [$file]]);
        $this->assertSame(1, Media::count());

        $php = UploadedFile::fake()->createWithContent('shell.php.jpg', '<?php echo 1;');
        $this->postJson(route('admin.media.store'), ['files' => [$php]])->assertStatus(422);

        Service::first()->update(['body' => '<p>x</p>', 'featured_image' => $media->path]);
        $this->get(Service::first()->publicPath())->assertSee('srcset=', false);
        $this->delete(route('admin.media.destroy', $media))->assertSessionHas('error');
        Service::first()->update(['featured_image' => null]);
        $this->delete(route('admin.media.destroy', $media))->assertSessionHas('success');
        Storage::disk('public')->assertMissing($media->path);
    }

    public function test_documents_are_private()
    {
        Storage::fake('local');
        $project = Project::create(['title' => 'P', 'client_id' => Client::create(['name' => 'C'])->id]);
        $this->actingAs($this->user('Project Manager'));
        $url = route('admin.documents.store', ['projects', $project->id]);
        $this->post($url, ['category' => 'contract', 'files' => [UploadedFile::fake()->create('run.php', 5)]])->assertSessionHasErrors();
        $this->post($url, ['category' => 'contract', 'files' => [UploadedFile::fake()->create('contract.pdf', 5)]])->assertSessionHasNoErrors();
        $document = Document::first();
        $this->get(route('admin.documents.show', $document))->assertOk()->assertHeader('Content-Disposition', 'attachment; filename=contract.pdf');
        $this->get('/storage/' . $document->path)->assertNotFound();
        $this->actingAs($this->user('Content Editor'))->get(route('admin.documents.show', $document))->assertForbidden();
    }

    public function test_an_admin_cannot_become_or_change_a_super_admin()
    {
        $super = $this->user();
        $admin = $this->user('Admin');
        $this->actingAs($admin);
        $data = ['name' => 'X', 'email' => 'x@example.com', 'password' => 'long-password', 'is_active' => 1];
        $this->post(route('admin.resource.store', 'users'), $data + ['role' => 'Super Admin'])->assertSessionHasErrors('role');
        $this->put(route('admin.resource.update', ['users', $super->id]), ['email' => $super->email, 'role' => 'Admin'] + $data)->assertSessionHas('error');
        $this->delete(route('admin.resource.destroy', ['users', $super->id]))->assertSessionHas('error');
        $this->assertTrue($super->fresh()->hasRole('Super Admin'));
        $this->put(route('admin.resource.update', ['users', $admin->id]), ['name' => 'X', 'email' => $admin->email, 'role' => 'Sales Executive', 'is_active' => 1])->assertSessionHasErrors('role');
    }
}
