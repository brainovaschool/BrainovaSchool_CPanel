<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\WebsiteSetup\Page;
use App\Models\WebsiteSetup\Program;
use App\Models\WebsiteSetup\ProgramCategory;
use App\Repositories\Frontend\FrontendRepository;

/**
 * /sitemap.xml - lists only real public pages that currently have content.
 *
 * Left out on purpose: logins, result search, signed meeting links, test and
 * preview pages, categories with no active program, and the sections hidden
 * from the menu for now (Community and Resources). Built from the database on
 * each request, so newly published courses appear without a code change.
 */
class SitemapController extends Controller
{
    public function index(FrontendRepository $repo)
    {
        $urls = [
            [route('frontend.home'), null],
            [route('frontend.about'), null],
            [route('frontend.our-approach'), null],
            [route('frontend.courses'), null],
            [route('frontend.register-assessment'), null],
            [route('frontend.online-admission'), null],
            [route('frontend.contact'), null],
        ];

        if (setting('free_trial_page_mode') !== 'off') {
            $urls[] = [route('frontend.book-free-trial'), null];
        }

        $categories = ProgramCategory::where('status', Status::ACTIVE)
            ->whereHas('programs', fn ($q) => $q->where('status', Status::ACTIVE))
            ->orderBy('sort_order')->get();
        foreach ($categories as $category) {
            $urls[] = [route('frontend.program-category', $category->slug), $category->updated_at];
        }

        $programs = Program::query()->active()->orderBy('sort_order')->orderBy('title')->get(['id', 'slug', 'updated_at']);
        foreach ($programs as $program) {
            $urls[] = [route('frontend.course-detail', $program->slug), $program->updated_at];
        }

        if ($repo->events()->total() > 0) {
            $urls[] = [route('frontend.events'), null];
        }

        $news = News::where('status', Status::ACTIVE)
            ->where('publish_date', '<=', date('Y-m-d'))
            ->orderByDesc('id')->get();
        if ($news->where('type', 'news')->isNotEmpty()) {
            $urls[] = [route('frontend.news'), null];
        }
        if ($news->where('type', 'blog')->isNotEmpty()) {
            $urls[] = [route('frontend.news', ['type' => 'blog']), null];
        }
        foreach ($news as $item) {
            $urls[] = [route('frontend.news-detail', $item->id), $item->updated_at];
        }

        // Same pages the footer links to.
        $pages = Page::where('menu_show', 'footer')->where('active_status', Status::ACTIVE)->get(['id', 'slug', 'updated_at']);
        foreach ($pages as $page) {
            $urls[] = [route('frontend.page', $page->slug), $page->updated_at];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as [$loc, $updatedAt]) {
            $xml .= '  <url><loc>' . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>'
                . ($updatedAt ? '<lastmod>' . $updatedAt->toAtomString() . '</lastmod>' : '')
                . "</url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
