@php
    $contactLabel = static function (string $key) use ($contact): Illuminate\Support\HtmlString {
        $field = $contact['fields'][$key];
        return new Illuminate\Support\HtmlString(e($field['label']).'<span class="'.($field['required'] ? 'required' : 'field__hint').'"> '.e($field['required'] ? $contact['ui']['required'] : $contact['ui']['optional']).'</span>');
    };
@endphp
{{-- Keep the initial form geometry while React prepares its input handlers. --}}
<section class="contact-wizard" aria-labelledby="contact-wizard-title" aria-busy="true">
    <ol class="contact-steps" aria-label="{{ $contact['ui']['steps']['aria'] }}">
        @foreach (['input', 'confirm', 'complete'] as $contactStep)
            <li @class(['contact-step', 'is-active' => $loop->first]) @if($loop->first) aria-current="step" @endif><span class="contact-step__number">{{ $loop->iteration }}</span><span>{{ $contact['ui']['steps'][$contactStep] }}</span></li>
        @endforeach
    </ol>
    <form class="contact-form" novalidate autocomplete="off">
        <div><h2 id="contact-wizard-title">{{ $contact['ui']['input_title'] }}</h2><p class="field__hint">{{ $contact['ui']['no_connection'] }}</p></div>
        <fieldset class="field" id="contact-customerType"><legend>{{ $contactLabel('customerType') }}</legend><div class="choice-list">@foreach($contact['customerTypes'] as $customerType)<label><input type="radio" name="customerType" value="{{ $customerType['code'] }}" disabled>{{ $customerType['label'] }}</label>@endforeach</div></fieldset>
        <div class="field"><label for="contact-category">{{ $contactLabel('category') }}</label><select id="contact-category" aria-invalid="false" disabled><option value="">{{ $contact['ui']['select'] }}</option>@foreach($contact['categories'] as $category)<option value="{{ $category['code'] }}">{{ $category['label'] }}</option>@endforeach</select></div>
        @foreach([['name', 'company'], ['email', 'phone']] as $contactFields)
            <div class="contact-form__row">
                @foreach($contactFields as $contactField)
                    @php($contactInputType = match ($contactField) { 'email' => 'email', 'phone' => 'tel', default => 'text' })
                    <div class="field"><label for="contact-{{ $contactField }}">{{ $contactLabel($contactField) }}</label><input id="contact-{{ $contactField }}" type="{{ $contactInputType }}" @if($contactInputType !== 'text') inputmode="{{ $contactInputType }}" @endif value="" @if($contactField !== 'company') aria-invalid="false" @endif disabled></div>
                @endforeach
            </div>
        @endforeach
        <div class="field"><label for="contact-message">{{ $contactLabel('message') }}</label><textarea id="contact-message" aria-invalid="false" disabled></textarea><span class="field__hint">{{ $contact['ui']['message_hint'] }}</span></div>
        <div class="field" id="contact-privacy">
            @if (($contact['ui']['privacy_link'] ?? '') !== '' && ($contact['ui']['privacy_consent_after'] ?? '') !== '')
                <div class="contact-privacy-consent">
                    <input id="contact-privacy-consent" type="checkbox" aria-invalid="false" aria-describedby="contact-privacy-review-helper contact-privacy-hint" disabled>
                    <div class="contact-privacy-copy">
                        <div class="contact-privacy-main"><button type="button" class="contact-privacy-link" data-privacy-modal-open>{{ $contact['ui']['privacy_link'] }}</button><label for="contact-privacy-consent">{{ $contact['ui']['privacy_consent_after'] }}</label></div>
                        <span id="contact-privacy-review-helper" class="contact-privacy-review-helper">{{ $contact['ui']['privacy_review_helper'] }}</span>
                        <span id="contact-privacy-hint" class="field__hint">{{ $contact['privacySummary'] }}</span>
                    </div>
                </div>
            @else
                <label class="choice-list"><span><input type="checkbox" aria-invalid="false" disabled> <strong>{{ $contact['ui']['privacy_label'] }}</strong></span></label>
            @endif
            @if (!(($contact['ui']['privacy_link'] ?? '') !== '' && ($contact['ui']['privacy_consent_after'] ?? '') !== ''))
                <span class="field__hint">{{ $contact['privacySummary'] }}</span>
            @endif
        </div>
        <div aria-hidden="true" class="sr-only"><label for="contact-website">Website</label><input id="contact-website" name="website" type="text" tabindex="-1" autocomplete="off" value="" disabled></div>
        <div class="contact-actions"><button class="button" type="submit" disabled>{{ $contact['ui']['confirm_button'] }}</button></div>
    </form>
    <p class="sr-only" aria-live="polite">{{ str_replace('{step}', $contact['ui']['steps']['input'], $contact['ui']['current_screen']) }}</p>
</section>
