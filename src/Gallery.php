<?php

declare(strict_types=1);

namespace Hermes\Gallery;

use RuntimeException;

/**
 * Gallery — galeria de imagens a partir de uma pasta, sem framework.
 *
 * Le as fotos de um diretorio apontado pelo usuario (as imagens ja podem vir
 * processadas por crop/marca d'agua/upload multiplo), monta a grade responsiva
 * e o slider/lightbox em JS puro. Zero dependencias (so PHP 8.2+).
 *
 * Uso rapido:
 *   $g = new Gallery(__DIR__ . '/fotos');
 *   $imagens = $g->imagens();
 *   echo $g->grade($imagens); // + incluir assets/gallery.css e gallery.js
 */
final class Gallery
{
    /** @var array{extensoes: array<int, string>, ordenar: string, thumbs: ?string, url_base: ?string, legenda: bool} */
    private array $opcoes;

    /**
     * @param array{extensoes?: array<int, string>, ordenar?: string,
     *               thumbs?: ?string, url_base?: ?string, legenda?: bool} $opcoes
     */
    public function __construct(
        private string $pasta,
        array $opcoes = [],
    ) {
        $pasta = rtrim($pasta, '/\\');
        if (!is_dir($pasta)) {
            throw new RuntimeException("Pasta de galeria nao encontrada: {$pasta}");
        }

        $this->pasta = $pasta;
        $this->opcoes = array_merge([
            'extensoes' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'ordenar' => 'nome',        // nome | data | aleatorio
            'thumbs' => null,           // subpasta com thumbs (ex: 'thumbs'); null = usa a original
            'url_base' => null,         // URL publica da pasta (se null, deriva do caminho)
            'legenda' => true,          // mostra o nome do arquivo como legenda
        ], $opcoes);
    }

    /** Lista as imagens da pasta. */
    public function imagens(): array
    {
        $lista = [];
        foreach ($this->opcoes['extensoes'] as $ext) {
            foreach (glob($this->pasta . '/*.' . $ext) ?: [] as $caminho) {
                $nome = basename($caminho);
                $lista[$nome] = [
                    'nome' => $nome,
                    'caminho' => $caminho,
                    'url' => $this->urlDe($nome),
                    'thumb' => $this->thumbDe($nome),
                    'tamanho' => filesize($caminho) ?: 0,
                    'modificado' => filemtime($caminho) ?: 0,
                ];
            }
        }

        if ($lista === []) {
            return [];
        }

        $ordenar = $this->opcoes['ordenar'];
        if ($ordenar === 'data') {
            uasort($lista, fn (array $a, array $b) => $b['modificado'] <=> $a['modificado']);
        } elseif ($ordenar === 'aleatorio') {
            $chaves = array_keys($lista);
            shuffle($chaves);
            $reordenado = [];
            foreach ($chaves as $k) {
                $reordenado[$k] = $lista[$k];
            }
            return array_values($reordenado);
        } else {
            ksort($lista, SORT_NATURAL | SORT_FLAG_CASE);
        }

        return array_values($lista);
    }

    public function total(): int
    {
        return count($this->imagens());
    }

    /**
     * Fatia as imagens para uma pagina (integra com iscosta77/paginator).
     *
     * @return array{itens: array<int, array<string, mixed>>, pagina: int,
     *               por_pagina: int, total: int, total_paginas: int}
     */
    public function pagina(int $pagina = 1, int $porPagina = 12): array
    {
        $imagens = $this->imagens();
        $total = count($imagens);
        $totalPaginas = max(1, (int) ceil($total / max(1, $porPagina)));
        $pagina = max(1, min($pagina, $totalPaginas));

        return [
            'itens' => array_slice($imagens, ($pagina - 1) * $porPagina, $porPagina),
            'pagina' => $pagina,
            'por_pagina' => $porPagina,
            'total' => $total,
            'total_paginas' => $totalPaginas,
        ];
    }

    /** Gera o HTML da grade (o JS gallery.js transforma em slider/lightbox). */
    public function grade(array $imagens, array $opcoes = []): string
    {
        $id = 'hg-' . bin2hex(random_bytes(4));
        $legenda = $opcoes['legenda'] ?? $this->opcoes['legenda'];

        $html = '<div class="hermes-galeria" id="' . $id . '" data-galeria>';
        foreach ($imagens as $img) {
            $alt = htmlspecialchars($img['nome'], ENT_QUOTES, 'UTF-8');
            $thumb = $img['thumb'] ?? $img['url'];
            $html .= '<figure class="hermes-galeria-item" data-src="' . htmlspecialchars($img['url'], ENT_QUOTES, 'UTF-8') . '">';
            $html .= '<img src="' . htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') . '" alt="' . $alt . '" loading="lazy">';
            if ($legenda) {
                $html .= '<figcaption>' . $alt . '</figcaption>';
            }
            $html .= '</figure>';
        }
        $html .= '</div>';

        return $html;
    }

    /** URL publica de uma imagem (usando url_base ou derivando do caminho). */
    private function urlDe(string $nome): string
    {
        $base = $this->opcoes['url_base'] ?? $this->pasta;
        return rtrim($base, '/\\') . '/' . $nome;
    }

    /** URL do thumb (subpasta 'thumbs' se existir; senao a propria imagem). */
    private function thumbDe(string $nome): string
    {
        $thumbs = $this->opcoes['thumbs'];
        if ($thumbs !== null && is_file($this->pasta . '/' . trim($thumbs, '/\\') . '/' . $nome)) {
            return $this->urlDe(trim($thumbs, '/\\') . '/' . $nome);
        }
        return $this->urlDe($nome);
    }
}
