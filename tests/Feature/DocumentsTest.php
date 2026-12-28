<?php

namespace Tests\Feature;

use App\Services\DocumentFile;
use Database\Seeders\SfmDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocumentsTest extends TestCase
{
    private string $password;
    private string $temporary;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->temporary = sys_get_temp_dir().'/sfm-'.Str::uuid();
        app()->useStoragePath($this->temporary);
        $this->artisan('migrate')->assertSuccessful();
        $this->password = Str::random(26);
        putenv('SFM_DEMO_PASSWORD='.$this->password);
        try {
            $this->seed(SfmDemoSeeder::class);
        } finally {
            putenv('SFM_DEMO_PASSWORD');
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->temporary)) {
            File::deleteDirectory($this->temporary);
        }
        parent::tearDown();
    }

    private function loginAs(string $name): void
    {
        if (auth()->check()) {
            $this->postJson('/logout')->assertNoContent();
        }
        $this->postJson('/login', ['email' => $name.'@example.test', 'password' => $this->password])->assertOk();
    }

    private function upload(string $name): string
    {
        return $this->postJson('/archivos', ['file' => UploadedFile::fake()->createWithContent($name.'.txt', 'Documento ficticio de prueba')])
            ->assertCreated()->json('id');
    }

    public function test_matrix_for_all_accounts_and_opaque_identifiers(): void
    {
        $matrix = ['ana' => ['a', 'a'], 'leo' => ['l', 'l'], 'julia' => ['aj', 'j'],
            'mario' => ['ajm', 'ajm'], 'admin' => ['aljmx', 'aljmx']];
        $ids = [];
        foreach (array_combine(array_keys($matrix), str_split('aljmx')) as $name => $key) {
            $this->loginAs($name);
            $ids[$key] = $this->upload($name);
        }
        $this->assertDatabaseHas('documents', ['id' => $ids['x'], 'area_id' => null]);
        foreach ($matrix as $name => [$read, $delete]) {
            $this->loginAs($name);
            $result = $this->getJson('/archivos')->assertOk()->assertJsonCount(strlen($read), 'data')
                ->assertDontSee('stored_name')->json('data');
            foreach ($ids as $key => $id) {
                $url = "/archivos/$id";
                $row = collect($result)->firstWhere('id', $id);
                if (str_contains($read, $key)) {
                    $this->assertSame(str_contains($delete, $key), $row['can_delete']);
                    $response = $this->getJson($url.'/descargar')->assertOk();
                    $this->assertSame('Documento ficticio de prueba', $response->streamedContent());
                } else {
                    $this->assertNull($row);
                    $this->getJson($url.'/descargar')->assertNotFound();
                }
                if (! str_contains($delete, $key)) {
                    $this->deleteJson($url)->assertNotFound();
                }
            }
        }
        foreach (['ana' => 'a', 'julia' => 'j', 'mario' => 'm', 'admin' => 'l'] as $name => $key) {
            $this->loginAs($name);
            $this->deleteJson('/archivos/'.$ids[$key])->assertNoContent();
        }
        $this->getJson('/archivos/'.$ids['a'].'/descargar')->assertNotFound();
        $this->assertDatabaseHas('documents', ['id' => $ids['l'], 'deleted_by' => 5]);
        $this->assertSame(5, count(DocumentFile::disk()->allFiles()));
        foreach (['upload','download','delete','denied_download','denied_delete'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => $action, 'document_id' => $ids['a']]);
        }
    }

    public function test_transfer_and_loss_of_manager_scope(): void
    {
        $this->loginAs('ana');
        $old = $this->upload('antes');
        DB::table('users')->where('id', 1)->update(['area_id' => 2]);
        $this->upload('despues');
        $this->getJson('/archivos')->assertJsonCount(2, 'data');
        $this->loginAs('mario');
        $this->getJson('/archivos')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $old);
        $id = $this->upload('gerencia');
        DB::table('area_manager')->where('user_id', 4)->update(['area_id' => 2]);
        $this->getJson("/archivos/$id/descargar")->assertNotFound();
        $this->deleteJson("/archivos/$old")->assertNotFound();
        $this->assertDatabaseHas('documents', ['id' => $old, 'area_id' => 1]);
    }

    public function test_manager_removes_subordinate_file_and_selects_area(): void
    {
        $this->loginAs('julia');
        $id = $this->upload('informe');
        $this->loginAs('mario');
        $this->deleteJson("/archivos/$id")->assertNoContent();
        $this->assertDatabaseHas('documents', ['id' => $id, 'deleted_by' => 4]);
        DB::table('area_manager')->insert(['user_id' => 4, 'area_id' => 2]);
        $file = UploadedFile::fake()->createWithContent('prueba.txt', 'Área elegida por el gerente');
        $this->postJson('/archivos', ['file' => $file])->assertForbidden();
        $new = $this->postJson('/archivos', ['file' => $file, 'area_id' => 2])->assertCreated()->json('id');
        $this->assertDatabaseHas('documents', ['id' => $new, 'area_id' => 2, 'owner_role_id' => 3]);
        $this->assertDatabaseHas('audit_logs', ['document_id' => $new, 'area_snapshot' => 'Finanzas']);
    }

    public function test_validation_search_and_views(): void
    {
        $this->getJson('/archivos')->assertUnauthorized();
        $this->loginAs('ana');
        $fake = UploadedFile::fake()->createWithContent('falso.pdf', 'Solo texto');
        $this->postJson('/archivos', ['file' => $fake])->assertUnprocessable();
        $this->postJson('/archivos', ['file' => UploadedFile::fake()->create('grande.pdf', 20481)])->assertUnprocessable();
        $this->postJson('/archivos', ['file' => $fake, 'area_id' => 2])->assertForbidden();
        $this->assertDatabaseCount('documents', 0);
        for ($i = 0; $i < 11; $i++) {
            $this->upload("muestra_$i");
        }
        $this->getJson('/archivos?page=2')->assertJsonCount(1, 'data');
        $this->getJson('/archivos?q=muestra_10')->assertJsonCount(1, 'data');
        $this->get('/archivos')->assertOk()->assertSee('Confirmar eliminación');
        $this->get('/panel')->assertOk()->assertSee('Mis archivos');
    }
}
