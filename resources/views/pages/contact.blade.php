@extends('layouts.site')

@section('content')
    <x-page-hero :title="__('site.contact')" :label="__('site.contact')" :lede="tr(setting('contact.intro'))" />

    <section class="section" id="form">
        <div class="wrap item-layout" style="grid-template-columns:1.3fr .7fr">
            <div>
                @if (session('sent'))
                    <div class="success fade">
                        <h3>{{ __('site.form.sent_title') }}</h3>
                        <p class="serif" style="font-style:italic;font-size:21px;margin-top:12px;color:var(--ink-soft)">{{ __('site.form.sent_text') }}</p>
                    </div>
                @else
                    <form class="form" method="post" action="{{ lroute('contact.send') }}" novalidate>
                        @csrf
                        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">

                        @if ($topics->isNotEmpty())
                            <fieldset class="field" style="border:0">
                                <legend class="label" style="margin-bottom:12px">{{ __('site.form.topic') }}</legend>
                                <div class="topics">
                                    @foreach ($topics as $t)
                                        <label><input type="radio" name="topic" value="{{ $t['key'] }}" @checked(old('topic', $topics->first()['key']) === $t['key'])><span>{{ tr($t['label']) }}</span></label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif

                        <div class="row">
                            <div class="field">
                                <label for="c-name">{{ __('site.form.name') }}</label>
                                <input id="c-name" name="name" value="{{ old('name') }}" required autocomplete="name">
                                @error('name') <p class="err">{{ $message }}</p> @enderror
                            </div>
                            <div class="field">
                                <label for="c-email">{{ __('site.form.email') }}</label>
                                <input id="c-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                                @error('email') <p class="err">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="field">
                                <label for="c-phone">{{ __('site.form.phone') }} <span style="text-transform:none;letter-spacing:0">({{ __('site.form.optional') }})</span></label>
                                <input id="c-phone" name="phone" value="{{ old('phone') }}" autocomplete="tel">
                            </div>
                            <div class="field">
                                <label for="c-org">{{ __('site.form.organization') }} <span style="text-transform:none;letter-spacing:0">({{ __('site.form.optional') }})</span></label>
                                <input id="c-org" name="organization" value="{{ old('organization') }}" autocomplete="organization">
                            </div>
                        </div>
                        <div class="field">
                            <label for="c-body">{{ __('site.form.message') }}</label>
                            <textarea id="c-body" name="body" required>{{ old('body') }}</textarea>
                            @error('body') <p class="err">{{ $message }}</p> @enderror
                        </div>
                        <label class="check">
                            <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                            <span>{{ tr(setting('legal.form_consent')) ?: __('site.form.consent') }} <a href="{{ lroute('privacy') }}" style="border-bottom:1px solid var(--gold)">{{ __('site.privacy') }}</a></span>
                        </label>
                        @error('consent') <p class="field"><span class="err">{{ $message }}</span></p> @enderror
                        <div><button type="submit" class="btn-solid">{{ __('site.form.send') }} <x-arrow style="width:22px" /></button></div>
                    </form>
                @endif
            </div>
            <aside>
                @if ($email = setting('contact.email'))
                    <span class="label">{{ __('site.form.email') }}</span>
                    <p class="serif" style="font-size:24px;margin:6px 0 30px"><a href="mailto:{{ $email }}">{{ $email }}</a></p>
                @endif
                @if ($phone = setting('contact.phone'))
                    <span class="label">{{ __('site.form.phone') }}</span>
                    <p class="serif" style="font-size:24px;margin:6px 0 30px"><a href="tel:{{ preg_replace('/\s+/', '', $phone) }}">{{ $phone }}</a></p>
                @endif
                @if ($addr = tr(setting('contact.address')))
                    <span class="label">{{ __('site.archive_location') }}</span>
                    <p class="serif" style="font-size:21px;margin-top:6px;white-space:pre-line">{{ $addr }}</p>
                @endif
            </aside>
        </div>
    </section>
@endsection
