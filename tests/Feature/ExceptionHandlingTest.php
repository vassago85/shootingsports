<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\MissingFileUploadsTraitException;

it('returns 422 without logging when a hostile Livewire _startUpload probe hits a component that lacks WithFileUploads', function () {
    Route::get('/__test/missing-upload-trait', function () {
        throw new MissingFileUploadsTraitException(new class extends Component
        {
            public function getName(): string
            {
                return 'upgrade-prompt';
            }

            public function render()
            {
                return '<div></div>';
            }
        });
    });

    Log::spy();

    $this->get('/__test/missing-upload-trait')->assertStatus(422);

    Log::shouldNotHaveReceived('error');
    Log::shouldNotHaveReceived('critical');
});
