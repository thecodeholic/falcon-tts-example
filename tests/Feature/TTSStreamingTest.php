<?php

use App\Models\User;
use App\Services\MurfFalconService;
use Symfony\Component\HttpFoundation\StreamedResponse;

test('guests can access the TTS streaming endpoint', function () {
    $this->get(route('tts.stream', ['text' => 'Hello', 'language' => 'en']))
        ->assertOk();
});

test('authenticated users can access the TTS streaming endpoint', function () {
    $this->actingAs(User::factory()->create());

    // Mock the MurfFalconService to avoid actual API calls
    $mockService = Mockery::mock(MurfFalconService::class);
    $mockService->shouldReceive('stream')
        ->once()
        ->with('Hello world', 'en')
        ->andReturn(new StreamedResponse(function () {
            echo 'fake audio data';
        }, 200, [
            'Content-Type' => 'audio/mpeg',
        ]));

    $this->app->instance(MurfFalconService::class, $mockService);

    $response = $this->get(route('tts.stream', [
        'text' => 'Hello world',
        'language' => 'en',
    ]));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'audio/mpeg');
});

test('TTS streaming requires text parameter', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('tts.stream', ['language' => 'en']));

    $response->assertStatus(302); // Validation redirect
});

test('TTS streaming requires language parameter', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('tts.stream', ['text' => 'Hello']));

    $response->assertStatus(302); // Validation redirect
});

test('TTS streaming validates language is supported', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('tts.stream', [
        'text' => 'Hello',
        'language' => 'invalid',
    ]));

    $response->assertStatus(302); // Validation redirect
});

test('TTS streaming response has correct headers for streaming', function () {
    $this->actingAs(User::factory()->create());

    // Mock the MurfFalconService
    $mockService = Mockery::mock(MurfFalconService::class);
    $mockService->shouldReceive('stream')
        ->once()
        ->andReturn(new StreamedResponse(function () {
            echo 'fake audio data';
        }, 200, [
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'X-Accel-Buffering' => 'no',
            'Transfer-Encoding' => 'chunked',
        ]));

    $this->app->instance(MurfFalconService::class, $mockService);

    $response = $this->get(route('tts.stream', [
        'text' => 'Hello',
        'language' => 'es',
    ]));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'audio/mpeg');

    // Cache-Control header should contain no-cache and must-revalidate (order may vary)
    $cacheControl = $response->headers->get('Cache-Control');
    expect($cacheControl)->toContain('no-cache');
    expect($cacheControl)->toContain('must-revalidate');
});
