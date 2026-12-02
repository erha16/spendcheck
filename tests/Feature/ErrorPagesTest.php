<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_http_errors_use_the_branded_error_page_without_exposing_exception_details(): void
    {
        config()->set('app.debug', false);

        Route::get('/__test/error-page/{status}', static function (int $status): never {
            abort($status);
        });

        foreach ([
            403 => 'Anda tidak memiliki akses ke halaman ini',
            404 => 'Halaman yang dicari tidak ditemukan',
            419 => 'Sesi Anda sudah berakhir',
            500 => 'Halaman belum dapat dimuat',
        ] as $status => $heading) {
            $response = $this->withoutVite()->get('/__test/error-page/'.$status);

            $response->assertStatus($status)
                ->assertSee('SpendCheck')
                ->assertSee('name="robots" content="noindex, nofollow"', false)
                ->assertSee($heading)
                ->assertDontSee('Internal Server Error');

            if ($status === 419) {
                $response->assertSee('href="'.route('login').'"', false)
                    ->assertSee('Masuk kembali');
            }
        }
    }
}
