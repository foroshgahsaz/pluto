@include('public.forms.assets')

@if ((int) session('form_submitted') === (int) $form->id)
    <div class="form-panel">
        <div class="success-box">
            {{ $form->success_message ?: 'فرم با موفقیت ثبت شد.' }}
        </div>
    </div>
@else
    @if ($form->title)
        <h2 class="form-embed-title" style="font-size:1.15rem; margin:0 0 .6rem;">{{ $form->title }}</h2>
    @endif
    @if ($form->description)
        <p class="meta" style="margin-bottom:1rem;">{{ $form->description }}</p>
    @endif
    @include('public.forms.panel', ['form' => $form, 'site' => $site, 'returnTo' => true])
@endif
