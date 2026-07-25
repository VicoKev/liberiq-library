@include('errors.minimal', [
    'code' => '404',
    'title' => __('Page introuvable'),
    'description' => __("La page que vous cherchez n'existe pas ou a été déplacée."),
])
