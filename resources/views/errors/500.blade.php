@include('errors.minimal', [
    'code' => '500',
    'title' => __('Erreur serveur'),
    'description' => __("Une erreur inattendue s'est produite. Veuillez réessayer plus tard."),
])
