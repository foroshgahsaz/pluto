@if (! empty($block['form']))
<section class="section">
    <div class="container">
        <div class="panel">
            @include('public.forms.embed', ['site' => $site, 'form' => $block['form']])
        </div>
    </div>
</section>
@endif
