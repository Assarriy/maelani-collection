<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class UserExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
    }

    /**
     * Admin can download the user data export as an Excel file.
     */
    public function test_admin_can_download_user_export_spreadsheet(): void
    {
        User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti.aminah@example.com',
            'phone' => '081234567890',
            'role' => User::ROLE_RESELLER,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('users.export.spreadsheet'));

        $response->assertOk();
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );
        $this->assertStringContainsString(
            'attachment; filename=Data-Pengguna-',
            (string) $response->headers->get('content-disposition'),
        );

        $worksheetXml = $this->readWorksheetXml($response->baseResponse->getFile()->getPathname());

        $this->assertStringContainsString('Nama', $worksheetXml);
        $this->assertStringContainsString('Email', $worksheetXml);
        $this->assertStringContainsString('WhatsApp', $worksheetXml);
        $this->assertStringContainsString('Tipe Akun', $worksheetXml);
        $this->assertStringContainsString('Siti Aminah', $worksheetXml);
        $this->assertStringContainsString('siti.aminah@example.com', $worksheetXml);
        $this->assertStringContainsString('081234567890', $worksheetXml);
        $this->assertStringContainsString('Reseller', $worksheetXml);
    }

    /**
     * The users list page exposes the export action for admins.
     */
    public function test_user_list_page_shows_export_action(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('filament.admin.resources.users.index'));

        $response->assertSuccessful();
        $response->assertSee('Export Data');
    }

    /**
     * Non-admin accounts cannot download the export.
     */
    public function test_non_admin_cannot_download_user_export_spreadsheet(): void
    {
        $reseller = User::factory()->create([
            'role' => User::ROLE_RESELLER,
        ]);

        $response = $this->actingAs($reseller)
            ->get(route('users.export.spreadsheet'));

        $response->assertForbidden();
    }

    /**
     * Guests are redirected to the login page.
     */
    public function test_guest_cannot_download_user_export_spreadsheet(): void
    {
        $response = $this->get(route('users.export.spreadsheet'));

        $response->assertRedirect(route('login'));
    }

    /**
     * Read the first worksheet XML from the generated Excel file.
     */
    private function readWorksheetXml(string $path): string
    {
        $zip = new ZipArchive;

        $this->assertTrue($zip->open($path) === true);

        $worksheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

        $zip->close();

        $this->assertIsString($worksheetXml);

        return $worksheetXml;
    }
}
