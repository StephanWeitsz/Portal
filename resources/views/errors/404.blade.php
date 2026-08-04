@include('errors.minimal', [
    'code' => '404',
    'title' => 'We could not find that',
    'message' => $exception->getMessage() ?: 'The page or file may have moved, expired, or is not ready yet.',
])
