@include('errors.minimal', [
    'code' => '403',
    'title' => 'This action is not available',
    'message' => $exception->getMessage() ?: 'You do not have permission to open this page or file.',
])
