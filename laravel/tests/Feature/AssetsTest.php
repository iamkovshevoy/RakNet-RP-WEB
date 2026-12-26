<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Files of Vite: everything that pages take is built, and nothing extra is built */
class AssetsTest extends TestCase
{
    public function test_every_file_of_the_pages_is_built(): void
    {
        preg_match_all("#'(resources/(?:css|js)/[^']+)'#", File::get(base_path('vite.config.js')), $built);
        $used = [];
        foreach (File::allFiles(resource_path('views')) as $view) {
            preg_match_all('/@vite\((.*?)\)/s', $view->getContents(), $calls);
            preg_match_all("#'(resources/[^']+)'#", implode($calls[1]), $files);
            $used = array_merge($used, $files[1]);
        }

        $this->assertEqualsCanonicalizing($built[1], array_values(array_unique($used)));
        foreach ($used as $file) {
            $this->assertFileExists(base_path($file));
        }
    }
}
