@include('errors.minimal', [
    'code' => '419',
    'title' => __('Session expirée'),
    'description' => __('Votre session a expiré par mesure de sécurité. Veuillez réessayer.'),
])
