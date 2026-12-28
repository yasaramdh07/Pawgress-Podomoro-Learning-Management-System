<?php

namespace App\Http\Controllers;

use App\Services\Savings\SavingsWorkspace;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ToolController extends Controller
{
    /**
     * Katalog 6 alat Fase 5. Seluruh pemrosesan berkas berjalan di browser (tanpa endpoint unggahan).
     *
     * @var array<string, array{
     *     slug: string,
     *     route: string,
     *     title: string,
     *     short_desc: string,
     *     icon: string,
     *     primary_label: string,
     *     ready: bool
     * }>
     */
    public const TOOLS = [
        'merge-pdf' => [
            'slug' => 'merge-pdf',
            'route' => 'tools.merge-pdf',
            'title' => 'Gabung PDF',
            'short_desc' => 'Satukan beberapa PDF sesuai urutan.',
            'icon' => 'merge',
            'primary_label' => 'Gabung PDF',
            'ready' => true,
        ],
        'image-to-pdf' => [
            'slug' => 'image-to-pdf',
            'route' => 'tools.image-to-pdf',
            'title' => 'Gambar ke PDF',
            'short_desc' => 'Ubah foto JPG, PNG, atau WebP jadi PDF.',
            'icon' => 'image-pdf',
            'primary_label' => 'Buat PDF',
            'ready' => true,
        ],
        'split-pdf' => [
            'slug' => 'split-pdf',
            'route' => 'tools.split-pdf',
            'title' => 'Pisah PDF',
            'short_desc' => 'Pecah PDF per rentang atau per halaman.',
            'icon' => 'split',
            'primary_label' => 'Pisah PDF',
            'ready' => true,
        ],
        'organize-pdf' => [
            'slug' => 'organize-pdf',
            'route' => 'tools.organize-pdf',
            'title' => 'Atur halaman',
            'short_desc' => 'Putar, urutkan, atau hapus halaman PDF.',
            'icon' => 'pages',
            'primary_label' => 'Simpan susunan',
            'ready' => true,
        ],
        'pdf-to-image' => [
            'slug' => 'pdf-to-image',
            'route' => 'tools.pdf-to-image',
            'title' => 'PDF ke Gambar',
            'short_desc' => 'Simpan halaman PDF sebagai JPG atau PNG.',
            'icon' => 'pdf-image',
            'primary_label' => 'Ubah ke gambar',
            'ready' => true,
        ],
        'image-tools' => [
            'slug' => 'image-tools',
            'route' => 'tools.image-tools',
            'title' => 'Gambar',
            'short_desc' => 'Kompres, ubah ukuran, dan ubah format.',
            'icon' => 'compress',
            'primary_label' => 'Kompres gambar',
            'ready' => true,
            'cross_prefix' => 'Untuk dokumen, pakai',
            'cross_label' => 'Kompres dokumen',
            'cross_route' => 'tools.compress-doc',
        ],
        'compress-doc' => [
            'slug' => 'compress-doc',
            'route' => 'tools.compress-doc',
            'title' => 'Kompres dokumen',
            'short_desc' => 'Kecilkan PDF, PPT, Word, Excel.',
            'icon' => 'compress-doc',
            'primary_label' => 'Kecilkan berkas',
            'ready' => true,
            'cross_prefix' => 'Untuk foto, pakai',
            'cross_label' => 'Alat Gambar',
            'cross_route' => 'tools.image-tools',
        ],
    ];

    public function __construct(
        private readonly SavingsWorkspace $workspace,
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeMember($request);

        return view('pages.tools.index', [
            'tools' => array_values(self::TOOLS),
        ]);
    }

    public function mergePdf(Request $request): View
    {
        return $this->renderTool($request, 'merge-pdf');
    }

    public function imageToPdf(Request $request): View
    {
        return $this->renderTool($request, 'image-to-pdf');
    }

    public function splitPdf(Request $request): View
    {
        return $this->renderTool($request, 'split-pdf');
    }

    public function organizePdf(Request $request): View
    {
        return $this->renderTool($request, 'organize-pdf');
    }

    public function pdfToImage(Request $request): View
    {
        return $this->renderTool($request, 'pdf-to-image');
    }

    public function imageTools(Request $request): View
    {
        return $this->renderTool($request, 'image-tools');
    }

    public function compressDoc(Request $request): View
    {
        return $this->renderTool($request, 'compress-doc');
    }

    private function renderTool(Request $request, string $key): View
    {
        $this->authorizeMember($request);

        $tool = self::TOOLS[$key];

        return view("pages.tools.{$key}", [
            'tool' => $tool,
        ]);
    }

    private function authorizeMember(Request $request): void
    {
        abort_unless($this->workspace->isMember($request->user()), 403);
    }
}
