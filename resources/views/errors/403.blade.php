@include('errors.minimal', [
    'code' => '403',
    'title' => __('Accès refusé'),
    'description' => __("Vous n'avez pas la permission d'accéder à cette page."),
])
