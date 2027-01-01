<?php

test('public content images use a square box with object-fit contain', function () {
    $css = file_get_contents(resource_path('css/custom.css'));

    expect($css)->toMatch('/img\.jm-square-img,\s*\.blog-post img,\s*\.jm-rich-content img\s*\{[^}]*aspect-ratio:\s*var\(--jm-img-ratio\);[^}]*object-fit:\s*contain;/s')
        ->and($css)->toMatch('/\.jm-blog-card__img img\s*\{[^}]*object-fit:\s*contain;/s')
        ->and($css)->toMatch('/\.jm-hero__media img\s*\{[^}]*object-fit:\s*contain;/s')
        ->and($css)->toMatch('/\.jm-search-result__image img\s*\{[^}]*object-fit:\s*contain;/s');
});

test('the admin image preview is a square box with object-fit contain', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    expect($css)->toMatch('/filepond--image-preview-wrapper[^}]*aspect-ratio:\s*1 \/ 1;/s')
        ->and($css)->toMatch('/filepond--image-preview,\s*\.admin-form \.fi-fo-file-upload \.filepond--media-preview\s*\{[^}]*object-fit:\s*contain;/s')
        ->and($css)->toMatch('/filepond--image-preview,\s*\.admin-form \.fi-fo-file-upload \.filepond--media-preview\s*\{[^}]*background-size:\s*contain;/s');
});

test('logos and avatars are not part of the contain rules', function () {
    $css = file_get_contents(resource_path('css/custom.css'));

    // Instagram tiles and brand marks keep their existing cover/contain rules.
    expect($css)->toMatch('/\.jm-news__insta-tile img\s*\{[^}]*object-fit:\s*cover;/s');
});
