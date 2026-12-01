<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExportControllerTest extends TestCase
{
    public function test_owner_can_download_excel_compatible_csv(): void
    {
        $user = $this->createOwner();

        $response = $this->actingAs($user)->get(route('exports.answers'));
        $response->assertOk()->assertDownload();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $response->streamedContent());
    }
}
