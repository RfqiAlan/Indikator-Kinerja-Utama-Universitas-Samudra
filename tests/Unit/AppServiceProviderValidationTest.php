<?php

use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

uses(Tests\TestCase::class);

test('app service provider custom validator formats lampiran mime error messages cleanly', function () {
    $file = UploadedFile::fake()->create('script.exe', 100);

    $validator = Validator::make(
        ['lampiran' => [$file]],
        ['lampiran.*' => 'file|mimes:pdf,jpg']
    );

    expect($validator->fails())->toBeTrue();
    $messages = $validator->errors()->all();
    expect($messages[0])->toBe('File Lampiran ke-1 harus berupa file bertipe: pdf, jpg.');
});

test('app service provider custom validator formats lampiran size limit error messages', function () {
    // 60MB file (exceeds max 51200 KB = 50MB)
    $file = UploadedFile::fake()->create('large.pdf', 60000);

    $validator = Validator::make(
        ['lampiran' => [$file]],
        ['lampiran.*' => 'file|max:51200']
    );

    expect($validator->fails())->toBeTrue();
    $messages = $validator->errors()->all();
    expect($messages[0])->toBe('File Lampiran ke-1 tidak boleh lebih dari 50 MB.');
});
