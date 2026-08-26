<?php

declare(strict_types=1);

namespace Hermes\Gallery\Tests;

use Hermes\Gallery\Gallery;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class GalleryTest extends TestCase
{
    private string $pasta;

    protected function setUp(): void
    {
        $this->pasta = sys_get_temp_dir() . '/hermes-galeria-' . bin2hex(random_bytes(4));
        mkdir($this->pasta);
        foreach (['foto1.jpg', 'foto2.png', 'nota.txt', 'foto3.webp'] as $nome) {
            file_put_contents($this->pasta . '/' . $nome, 'x');
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->pasta . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->pasta);
    }

    public function testListaSomenteImagens(): void
    {
        $g = new Gallery($this->pasta);
        $imagens = $g->imagens();

        self::assertCount(3, $imagens);
        self::assertSame('foto1.jpg', $imagens[0]['nome']);
        self::assertArrayHasKey('url', $imagens[0]);
        self::assertArrayHasKey('thumb', $imagens[0]);
    }

    public function testTotal(): void
    {
        self::assertSame(3, (new Gallery($this->pasta))->total());
    }

    public function testPaginaFatia(): void
    {
        $g = new Gallery($this->pasta);
        $p = $g->pagina(1, 2);

        self::assertCount(2, $p['itens']);
        self::assertSame(3, $p['total']);
        self::assertSame(2, $p['total_paginas']);
        self::assertSame(1, $p['pagina']);
    }

    public function testPaginaForaDoLimiteAjusta(): void
    {
        $g = new Gallery($this->pasta);
        $p = $g->pagina(99, 2);

        self::assertSame(2, $p['pagina']);
        self::assertCount(1, $p['itens']);
    }

    public function testOrdenacaoPorData(): void
    {
        touch($this->pasta . '/foto2.png', time() + 60);
        $g = new Gallery($this->pasta, ['ordenar' => 'data']);
        $imagens = $g->imagens();

        self::assertSame('foto2.png', $imagens[0]['nome']);
    }

    public function testThumbsQuandoExistem(): void
    {
        mkdir($this->pasta . '/thumbs');
        file_put_contents($this->pasta . '/thumbs/foto1.jpg', 'x');

        $g = new Gallery($this->pasta, ['thumbs' => 'thumbs']);
        $imagens = $g->imagens();
        $foto1 = null;
        foreach ($imagens as $i) {
            if ($i['nome'] === 'foto1.jpg') {
                $foto1 = $i;
            }
        }

        self::assertNotNull($foto1);
        self::assertStringContainsString('thumbs/foto1.jpg', $foto1['thumb']);
    }

    public function testGradeGeraHtml(): void
    {
        $g = new Gallery($this->pasta);
        $html = $g->grade($g->imagens());

        self::assertStringContainsString('hermes-galeria', $html);
        self::assertStringContainsString('data-galeria', $html);
        self::assertStringContainsString('foto1.jpg', $html);
        self::assertStringContainsString('<img', $html);
    }

    public function testPastaInexistenteLancaExcecao(): void
    {
        $this->expectException(RuntimeException::class);
        new Gallery(sys_get_temp_dir() . '/pasta-que-nao-existe-' . bin2hex(random_bytes(6)));
    }

    public function testPastaVaziaRetornaVazio(): void
    {
        $vazia = sys_get_temp_dir() . '/hermes-galeria-vazia-' . bin2hex(random_bytes(4));
        mkdir($vazia);

        try {
            $g = new Gallery($vazia);
            self::assertSame([], $g->imagens());
            self::assertSame(0, $g->total());
        } finally {
            @rmdir($vazia);
        }
    }
}
