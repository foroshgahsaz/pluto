<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Models\Site;
use App\Services\Forms\SubmitFormService;
use App\Services\PublicSite\PublicSiteViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FormController extends Controller
{
    public function __construct(
        protected PublicSiteViewData $viewData,
        protected SubmitFormService $submitter,
    ) {}

    public function show(Site $site, string $slug): View
    {
        $form = $this->findActiveForm($site, $slug);

        return view('public.forms.show', [
            'site' => $site,
            'branding' => $this->viewData->branding($site),
            'menu' => $this->viewData->primaryMenu($site),
            'form' => $form->load('fields'),
            'submitted' => false,
        ]);
    }

    public function submit(Request $request, Site $site, string $slug): RedirectResponse|View
    {
        $form = $this->findActiveForm($site, $slug);

        try {
            $this->submitter->handle(
                $form,
                $request->all(),
                $request->user(),
                $request->ip(),
                $request->userAgent(),
            );
        } catch (ValidationException $exception) {
            return back()
                ->withErrors($exception->errors())
                ->withInput($request->except(array_keys($request->allFiles())));
        }

        $returnPath = $this->validatedReturnPath($request, $site);
        if ($returnPath) {
            return redirect($returnPath)->with('form_submitted', $form->id);
        }

        return view('public.forms.show', [
            'site' => $site,
            'branding' => $this->viewData->branding($site),
            'menu' => $this->viewData->primaryMenu($site),
            'form' => $form->load('fields'),
            'submitted' => true,
        ]);
    }

    protected function validatedReturnPath(Request $request, Site $site): ?string
    {
        $raw = $request->input('_return');
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $path = parse_url($raw, PHP_URL_PATH);
        $host = parse_url($raw, PHP_URL_HOST);
        if (! is_string($path) || $path === '') {
            return null;
        }
        if (is_string($host) && $host !== '' && $host !== $request->getHost()) {
            return null;
        }
        if (str_contains($path, '..') || str_contains($path, '//')) {
            return null;
        }

        $prefix = '/'.$site->slug;
        if ($path !== $prefix && ! str_starts_with($path, $prefix.'/')) {
            return null;
        }

        return $path;
    }

    protected function findActiveForm(Site $site, string $slug): Form
    {
        $form = Form::query()
            ->where('site_id', $site->id)
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        abort_unless($form, 404);

        return $form;
    }
}
