<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pratinjau tautan (WhatsApp, LinkedIn, Telegram, X): tag Open Graph dan Twitter Card lengkap.
 */
class PratinjauLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_punya_open_graph_lengkap_untuk_whatsapp(): void
    {
        $this->seed();

        $response = $this->withHeader('User-Agent', 'WhatsApp/2.23.20.0 A')->get('/');

        $response->assertOk()
            ->assertSee('<meta property="og:title" content="DeSanur', false)
            ->assertSee('<meta property="og:image" content="'.asset('images/og-desanur.jpg').'">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false)
            ->assertSee('<meta name="twitter:image"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('apple-touch-icon.png', false);

        $this->assertFileExists(public_path('images/og-desanur.jpg'));
        $this->assertFileExists(public_path('apple-touch-icon.png'));
    }

    public function test_detail_destinasi_memakai_judul_dan_deskripsi_destinasi(): void
    {
        $this->seed();

        $this->get('/destinasi/pantai-sanur')
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Pantai Sanur · DeSanur">', false)
            ->assertSee('<meta property="og:description" content="Pantai ikonik', false);
    }
}
