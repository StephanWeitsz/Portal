<?php

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    Storage::fake('tmp-for-tests');
    TrustProxies::flushState();
    Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_PROTO);

    Route::get('/proxy-check', function (Request $request) {
        return [
            'secure' => $request->isSecure(),
            'upload_url' => URL::temporarySignedRoute('livewire.upload-file', now()->addMinutes(5)),
        ];
    });
});

afterEach(function () {
    TrustProxies::flushState();
    Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_PROTO);
});

it('generates HTTPS upload URLs and accepts uploads through the configured proxy', function () {
    config(['proxy.trusted' => '*']);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
        ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'untrusted.example'])
        ->get('/proxy-check');

    $response->assertOk()->assertJsonPath('secure', true);
    $url = $response->json('upload_url');
    expect($url)->toStartWith('https://localhost/');

    // Keep the backend request HTTP; the forwarded scheme must validate the URL.
    $path = parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY);
    $this->post($path, ['files' => [UploadedFile::fake()->createWithContent('vehicles.csv', "property_number,street,plate_number\n")]])
        ->assertOk()->assertJsonStructure(['paths']);
});

it('ignores forwarded HTTPS when proxy trust is not configured', function () {
    config(['proxy.trusted' => null]);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
        ->withHeaders(['X-Forwarded-Proto' => 'https'])
        ->get('/proxy-check')->assertOk()->assertJsonPath('secure', false);
});
