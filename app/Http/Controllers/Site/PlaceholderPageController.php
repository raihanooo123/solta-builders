<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Temporary pages so menus can link to real routes before those pages exist.
 * Each method is replaced by a real controller in its build step (services and
 * areas: 5, projects: 6, quote: 7, legal and content pages: 9). Only targets
 * that would be public are shown; anything else 404s.
 */
class PlaceholderPageController extends Controller
{
    public function services(): Response
    {
        return $this->render(__('site.placeholder.titles.services'));
    }

    public function service(Service $service): Response
    {
        abort_unless($service->is_published, 404);

        return $this->render($service->name);
    }

    public function areas(): Response
    {
        return $this->render(__('site.placeholder.titles.areas'));
    }

    public function area(Area $area): Response
    {
        abort_unless($area->show_page, 404);

        return $this->render($area->name);
    }

    public function projects(): Response
    {
        return $this->render(__('site.placeholder.titles.projects'));
    }

    public function project(Project $project): Response
    {
        abort_unless($project->is_published, 404);

        return $this->render($project->title);
    }

    public function quote(): Response
    {
        return $this->render(__('site.placeholder.titles.quote'));
    }

    public function contact(): Response
    {
        return $this->render(__('site.placeholder.titles.contact'));
    }

    public function page(Page $page): Response
    {
        abort_unless($page->is_published, 404);

        return $this->render($page->title);
    }

    private function render(string $title): Response
    {
        return Inertia::render('placeholder', ['title' => $title]);
    }
}
