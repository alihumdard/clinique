<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArticleRequest;
use App\Models\Article;
use App\Models\Category;
use App\Services\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    use ManagesContent;

    public function __construct(private readonly MediaStorage $media)
    {
    }

    public function index(Request $request): View
    {
        $articles = $this->applyFilters(
            $this->ownRowsForMembre(Article::query()->with(['category', 'author']), $request),
            $request,
            ['title', 'excerpt']
        )
            ->latest('created_at')
            ->paginate($this->perPage($request, 10))
            ->withQueryString();

        return view('admin.news', [
            'articles' => $articles,
            // withCount, or the sidebar runs one query per category.
            'categories' => Category::ofType('article')
                ->withCount(['articles' => fn ($q) => $this->ownRowsForMembre($q, $request)])
                ->get(),
            'counts' => $this->publicationCounts(Article::class, $request),
            'filters' => $request->only(['statut', 'categorie', 'q', 'periode']),
        ]);
    }

    public function store(ArticleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $data['slug'] = $this->uniqueSlug(Article::class, $data['slug'] ?? null, $data['title'], null, 'actualite');
        $data['author_id'] = $request->user()->id;
        $data['published_at'] = $this->publicationDate($data);
        $data = $this->asMembreSubmission($request, $data);

        if ($request->hasFile('image')) {
            $data['image'] = $this->media->storeImage($request->file('image'), 'actualites');
        }

        $article = Article::create($data);

        return redirect()
            ->route('admin.news')
            ->with('status', $article->isPending()
                ? "L'actualité « {$article->title} » a été envoyée au coordinateur pour validation."
                : "L'actualité « {$article->title} » a été enregistrée.");
    }

    public function update(ArticleRequest $request, Article $article): RedirectResponse
    {
        // Student clinicians (membre) propose news; only the coordinateur
        // corrects or deletes it, even before it is published (the Clinic,
        // December 2026).
        abort_unless(
            $request->user()->managesContent(),
            403,
            'Seul le coordinateur peut corriger une actualité.'
        );

        $data = $request->validated();

        $data['slug'] = $this->uniqueSlug(Article::class, $data['slug'] ?? null, $data['title'], $article->id, 'actualite');
        $data['published_at'] = $this->publicationDate($data, $article);
        $data = $this->asMembreSubmission($request, $data);

        $data = $this->applyImage($request, $data, $article, 'image', 'actualites');

        $article->update($data);

        /*
         * Back to the screen the form was submitted from, not always the
         * actualités listing: the dashboard carries the same Modifier
         * dialog, and an administrator who edited a title there was
         * answered with a different screen. The fallback matches
         * destroy() below — without one, a submit with no previous URL
         * falls through to the public home page.
         */
        return redirect()
            ->back(fallback: route('admin.news'))
            ->with('status', "L'actualité « {$article->title} » a été mise à jour.");
    }

    /** Publish, unpublish or archive straight from the listing. */
    public function status(Request $request, Article $article): RedirectResponse
    {
        return $this->changeStatus($request, $article, $article->title);
    }
    /** A copy as a draft, ready to adapt rather than written from scratch. */
    public function duplicate(Article $article): RedirectResponse
    {
        $copy = $this->duplicateAsDraft($article, Article::class, 'title', 'actualite');

        return redirect()
            ->route('admin.news')
            ->with('status', "« {$article->title} » a été dupliquée en brouillon.");
    }

    /** Moves the article to the corbeille; the file stays until it is purged. */
    public function destroy(Article $article): RedirectResponse
    {
        $article->delete();

        return redirect()
            ->back(fallback: route('admin.news'))
            ->with('status', "L'actualité « {$article->title} » a été mise à la corbeille.");
    }

    public function restore(int $id): RedirectResponse
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $article->restore();

        return redirect()
            ->route('admin.news')
            ->with('status', "L'actualité « {$article->title} » a été restaurée.");
    }

    /** Permanent: the row and its image go for good. */
    public function forceDestroy(int $id): RedirectResponse
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $title = $article->title;

        $this->media->deleteImage($article->image);
        $article->forceDelete();

        return redirect()
            ->route('admin.news')
            ->with('status', "L'actualité « {$title} » a été supprimée définitivement.");
    }
}
