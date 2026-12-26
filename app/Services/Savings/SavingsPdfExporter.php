<?php

namespace App\Services\Savings;

use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Models\SavingsItem;
use App\Models\User;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class SavingsPdfExporter
{
    public const COLOR_FIRST_USER = '#ff6ec7';
    public const COLOR_SECOND_USER = '#c9a7ff';

    public function __construct(
        private readonly SavingsCalculator $calculator,
        private readonly SavingsWorkspace $workspace,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * Bangun nama berkas unduhan yang bersih: celengan-<slug-judul>-<YYYYmmdd>.pdf
     */
    public function filenameFor(SavingsGoal $goal): string
    {
        $cleanTitle = strip_tags((string) $goal->title);
        $slug = Str::slug(Str::ascii($cleanTitle), '-');
        $slug = trim((string) preg_replace('/[^a-z0-9\-]+/', '', $slug), '-');
        $slug = substr($slug, 0, 60);
        $slug = rtrim($slug, '-');

        if ($slug === '') {
            $slug = 'target-' . (int) $goal->getKey();
        }

        $dateStr = jkt()->format('Ymd');

        return sprintf('celengan-%s-%s.pdf', $slug, $dateStr);
    }

    /**
     * Render PDF A4 potret secara on-demand ke memori (string bytes) tanpa menyimpan berkas ke server.
     */
    public function render(SavingsGoal $goal): string
    {
        $this->ensureStorageDirectories();

        $viewData = $this->buildReportData($goal);

        $pdf = Pdf::loadView('pdf.savings-goal', $viewData)
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isPhpEnabled', false)
            ->setOption('isJavascriptEnabled', false)
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('fontDir', storage_path('fonts'))
            ->setOption('fontCache', storage_path('fonts'))
            ->setOption('tempDir', storage_path('framework/cache/dompdf'));

        $pdf->render();

        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $canvas->page_text(51.0, 804.0, 'Halaman {PAGE_NUM}/{PAGE_COUNT}', $font, 8.5, [0.35, 0.28, 0.46]);

        return $pdf->output();
    }

    /**
     * Siapkan seluruh data tampilan PDF dari SavingsCalculator (tanpa hitung ulang di Blade).
     *
     * @return array<string, mixed>
     */
    public function buildReportData(SavingsGoal $goal): array
    {
        $goal->loadMissing(['items.shares']);
        $contributions = $goal->contributions()
            ->with(['contributor', 'recorder'])
            ->orderByDesc('contributed_on')
            ->orderByDesc('id')
            ->get();
        $goal->setRelation('contributions', $contributions);

        $userIds = $this->workspace->userIds();
        sort($userIds);
        $names = $this->workspace->names();

        $firstId = $userIds[0] ?? 0;
        $secondId = $userIds[1] ?? null;
        $firstName = $names[$firstId] ?? 'Pengguna 1';
        $secondName = $secondId !== null ? ($names[$secondId] ?? 'Pengguna 2') : null;

        $today = jkt_today();

        $itemsArray = $goal->items->map(fn (SavingsItem $item): array => [
            'id' => (int) $item->getKey(),
            'name' => $item->name,
            'estimated' => $item->estimated_amount,
            'actual' => $item->actual_amount,
            'shares' => $item->sharesMap(),
        ])->all();

        $contributionsArray = $contributions->map(fn (SavingsContribution $c): array => [
            'id' => (int) $c->getKey(),
            'user_id' => (int) $c->user_id,
            'amount' => (int) $c->amount,
            'date' => $c->contributed_on?->format('Y-m-d'),
        ])->all();

        $summary = $this->calculator->summarize(
            $itemsArray,
            $goal->manual_target_amount,
            $userIds,
            $contributionsArray,
            $goal->deadline,
            $today
        );

        $charts = $this->calculator->charts(
            $itemsArray,
            $goal->manual_target_amount,
            $userIds,
            $contributionsArray,
            $firstId,
            $names,
            $goal->deadline,
            $today
        );

        $isOverdue = $goal->status === SavingsGoal::STATUS_ACTIVE
            && $summary['days_left'] !== null
            && $summary['days_left'] < 0
            && ! $summary['achieved'];

        $statusText = match (true) {
            $goal->status === SavingsGoal::STATUS_ACHIEVED => 'Tercapai',
            $goal->status === SavingsGoal::STATUS_ARCHIVED => 'Arsip',
            $isOverdue => 'Lewat deadline',
            default => 'Aktif',
        };

        $firstSegPct = (int) ($summary['bar_segments'][$firstId] ?? 0);
        $secondSegPct = $secondId !== null ? (int) ($summary['bar_segments'][$secondId] ?? 0) : 0;
        $remainSegPct = (int) ($summary['remain_segment'] ?? max(0, 100 - $firstSegPct - $secondSegPct));

        $peopleRows = [];
        foreach ($userIds as $index => $uid) {
            $p = $summary['per_person'][$uid] ?? [
                'obligation' => 0,
                'contributed' => 0,
                'remaining' => 0,
                'excess' => 0,
                'bar_percent' => 0,
                'progress_percent' => null,
                'need_to_save' => ['state' => 'done', 'amount' => null, 'unit' => null, 'periods' => null, 'remaining' => 0],
            ];

            $remainOrExcess = $p['excess'] > 0
                ? ('lebih ' . Money::format((int) $p['excess']))
                : Money::format((int) $p['remaining']);

            $peopleRows[] = [
                'name' => $names[$uid] ?? ('Pengguna ' . ($index + 1)),
                'color' => $index === 0 ? self::COLOR_FIRST_USER : self::COLOR_SECOND_USER,
                'obligation_fmt' => Money::format((int) $p['obligation']),
                'contributed_fmt' => Money::format((int) $p['contributed']),
                'remain_or_excess_fmt' => $remainOrExcess,
                'need_fmt' => $this->formatNeedToSave($p['need_to_save']),
                'bar_percent' => (int) $p['bar_percent'],
                'progress_label' => $p['progress_percent'] !== null ? ($p['progress_percent'] . '%') : '—',
            ];
        }

        // Batang proporsional sederhana per keperluan (lebar % dihitung dari SavingsCalculator::chartItems)
        $chartItemsById = [];
        foreach ($charts['items']['bars'] as $bar) {
            if ($bar['id'] !== null) {
                $maxW = max(1, (int) $charts['items']['max_bar_width']);
                $totalPct = (int) intdiv((int) $bar['total_width'] * 100, $maxW);
                $est = max(1, (int) $bar['estimated']);
                $firstPctOfBar = (int) intdiv((int) $bar['me_portion'] * 100, $est);
                $secondPctOfBar = (int) $bar['partner_portion'] > 0 ? max(0, 100 - $firstPctOfBar) : 0;

                $chartItemsById[(int) $bar['id']] = [
                    'bar_width_pct' => max(4, min(100, $totalPct)),
                    'first_pct' => $firstPctOfBar,
                    'second_pct' => $secondPctOfBar,
                ];
            }
        }

        $itemRows = [];
        foreach ($summary['items'] as $row) {
            $firstPortion = (int) ($row['portions'][$firstId] ?? 0);
            $secondPortion = $secondId !== null ? (int) ($row['portions'][$secondId] ?? 0) : 0;

            $portionParts = [];
            if ($row['has_estimate']) {
                if ($firstPortion > 0) {
                    $portionParts[] = $firstName . ' ' . Money::format($firstPortion);
                }
                if ($secondName !== null && $secondPortion > 0) {
                    $portionParts[] = $secondName . ' ' . Money::format($secondPortion);
                }
            }

            $itemRows[] = [
                'name' => $row['name'],
                'estimated_fmt' => $row['has_estimate'] ? Money::format((int) $row['estimated']) : 'belum ada perkiraan',
                'actual_fmt' => $row['actual'] !== null ? Money::format((int) $row['actual']) : '—',
                'variance_fmt' => $this->formatVariance($row['variance']),
                'share_label' => $this->logger->shareLabel($row['shares']),
                'portions_fmt' => $portionParts !== [] ? implode(' · ', $portionParts) : '—',
                'bar' => ($row['id'] !== null && isset($chartItemsById[(int) $row['id']]))
                    ? $chartItemsById[(int) $row['id']]
                    : null,
            ];
        }

        $itemsTotal = $summary['items_total'];
        $totalPortionParts = [$firstName . ' ' . Money::format((int) ($itemsTotal['portions'][$firstId] ?? 0))];
        if ($secondName !== null && $secondId !== null) {
            $totalPortionParts[] = $secondName . ' ' . Money::format((int) ($itemsTotal['portions'][$secondId] ?? 0));
        }

        $contributionRows = $contributions->map(function (SavingsContribution $c) use ($names): array {
            $contributorName = $c->contributor?->name ?? ($names[$c->user_id] ?? 'Pengguna');
            $recorderName = $c->recorder?->name ?? ($names[$c->created_by] ?? 'Pengguna');

            return [
                'date_fmt' => $c->contributed_on?->locale('id')->translatedFormat('j M Y') ?? '—',
                'contributor_name' => $contributorName,
                'amount_fmt' => Money::format((int) $c->amount),
                'note' => filled($c->note) ? (string) $c->note : '—',
                'recorder_name' => $recorderName,
            ];
        })->all();

        $remainingDisplay = '—';
        if ($summary['remaining'] !== null) {
            $remainingDisplay = $summary['excess'] > 0
                ? (Money::format(0) . ' (lebih ' . Money::format((int) $summary['excess']) . ')')
                : Money::format((int) $summary['remaining']);
        }

        return [
            'logoDataUri' => $this->logoDataUri(),
            'goalTitle' => $goal->title,
            'goalNote' => $goal->note,
            'categoryLabel' => $goal->categoryLabel(),
            'statusLabel' => $statusText,
            'activityDateLabel' => $goal->activity_date
                ? $goal->activity_date->locale('id')->translatedFormat('j M Y')
                : 'Belum diatur',
            'deadlineLabel' => $goal->deadline
                ? $goal->deadline->locale('id')->translatedFormat('j M Y')
                : 'Belum diatur',
            'printedAtLabel' => jkt()->locale('id')->translatedFormat('j M Y, H:i') . ' WIB',
            'summaryView' => [
                'has_target' => $summary['target'] !== null && $summary['target'] > 0,
                'target_fmt' => $summary['target'] !== null ? Money::format((int) $summary['target']) : 'Belum diatur',
                'collected_fmt' => Money::format((int) $summary['collected']),
                'remaining_fmt' => $remainingDisplay,
                'progress_fmt' => $summary['progress_percent'] !== null ? ($summary['progress_percent'] . '%') : '—',
                'need_fmt' => $this->formatNeedToSave($summary['need_to_save']),
                'first_name' => $firstName,
                'first_color' => self::COLOR_FIRST_USER,
                'first_collected_fmt' => Money::format((int) ($summary['collected_by'][$firstId] ?? 0)),
                'first_seg_pct' => $firstSegPct,
                'second_name' => $secondName,
                'second_color' => self::COLOR_SECOND_USER,
                'second_collected_fmt' => $secondId !== null
                    ? Money::format((int) ($summary['collected_by'][$secondId] ?? 0))
                    : Money::format(0),
                'second_seg_pct' => $secondSegPct,
                'remain_seg_pct' => $remainSegPct,
            ],
            'peopleRows' => $peopleRows,
            'itemRows' => $itemRows,
            'itemsTotalView' => [
                'estimated_fmt' => Money::format((int) $itemsTotal['estimated']),
                'actual_fmt' => $itemsTotal['actual'] !== null ? Money::format((int) $itemsTotal['actual']) : '—',
                'variance_fmt' => $this->formatVariance($itemsTotal['variance']),
                'portions_fmt' => implode(' · ', $totalPortionParts),
            ],
            'contributionRows' => $contributionRows,
        ];
    }

    private function logoDataUri(): ?string
    {
        $path = public_path('assets/brand/logo-pawgress.png');
        if (! is_file($path)) {
            return null;
        }

        $bytes = @file_get_contents($path);
        if ($bytes === false || $bytes === '') {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($bytes);
    }

    private function ensureStorageDirectories(): void
    {
        foreach ([storage_path('fonts'), storage_path('framework/cache/dompdf')] as $dir) {
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $need
     */
    private function formatNeedToSave(array $need): string
    {
        $state = (string) ($need['state'] ?? '');

        return match ($state) {
            'done' => 'Terpenuhi',
            'no_deadline' => 'Deadline belum diatur',
            'overdue' => 'Lewat deadline (sisa ' . Money::format((int) ($need['remaining'] ?? 0)) . ')',
            'ok' => $need['amount'] !== null
                ? (Money::format((int) $need['amount']) . ' / ' . ($need['unit'] === 'week' ? 'minggu' : 'bulan'))
                : '—',
            default => '—',
        };
    }

    private function formatVariance(?int $variance): string
    {
        if ($variance === null) {
            return '—';
        }

        if ($variance > 0) {
            return '+' . Money::format($variance);
        }

        if ($variance < 0) {
            return '-' . Money::format(abs($variance));
        }

        return Money::format(0);
    }
}
