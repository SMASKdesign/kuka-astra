@include('public.partials.legal-content', [
    'legalDocument' => $privacy,
    'legalContext' => $privacyContext ?? '',
    'legalIdPrefix' => 'privacy',
])
