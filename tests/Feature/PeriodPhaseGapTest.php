<?php

namespace Tests\Feature;

use App\Models\MasterPembobotan;
use App\Models\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Fase timeline (dashboard semua role): di jeda antar tahap, tahap yang sudah berakhir dianggap selesai dan tahap
 * berikutnya "belum dimulai" (waiting), bukan tetap tampil aktif.
 */
class PeriodPhaseGapTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makePeriod(): Period
    {
        $period = Period::create([
            'periode_start' => '2026-11-02',
            'periode_end' => '2026-12-31',
            'saq_start' => '2026-11-02',
            'saq_end' => '2026-11-08',
            'eval_start' => '2026-11-09',
            'eval_end' => '2026-11-23',
            'interview_start' => '2026-11-24',
            'interview_end' => '2026-11-30',
            'visit_start' => '2026-12-03',
            'visit_end' => '2026-12-04',
            'result_start' => '2026-12-05',
            'result_end' => '2026-12-15',
        ]);

        MasterPembobotan::create([
            'id_periode' => $period->id_periode,
            'weight_saq' => 50,
            'weight_visitasi' => 20,
            'weight_wawancara' => 30,
            'threshold_saq' => 80,
            'stage_order' => ['saq', 'wawancara', 'visitasi'],
        ]);

        return $period;
    }

    private function phaseOn(Period $period, string $date): array
    {
        Carbon::setTestNow(Carbon::parse($date.' 09:00:00'));

        return $period->fresh()->getPhaseInfo();
    }

    public function test_gap_after_wawancara_marks_visitasi_as_waiting(): void
    {
        $period = $this->makePeriod();

        $info = $this->phaseOn($period, '2026-12-01');

        $this->assertSame('Visitasi Lapangan', $info['phase']);
        $this->assertTrue($info['waiting']);
        // Stepper berhenti di tahap Wawancara (selesai), tidak maju ke Visitasi
        $this->assertSame(50, $info['stepperPercent']);

        $this->assertTrue($this->phaseOn($period, '2026-12-02')['waiting']);
    }

    public function test_stage_in_range_is_active_not_waiting(): void
    {
        $period = $this->makePeriod();

        foreach (['2026-11-24' => 'Wawancara', '2026-11-30' => 'Wawancara', '2026-12-03' => 'Visitasi Lapangan', '2026-12-05' => 'Sidang Penilaian Akhir'] as $date => $phase) {
            $info = $this->phaseOn($period, $date);
            $this->assertSame($phase, $info['phase'], $date);
            $this->assertFalse($info['waiting'], $date);
        }
    }

    public function test_before_first_stage_is_waiting_and_after_result_is_finished(): void
    {
        $period = $this->makePeriod();

        $before = $this->phaseOn($period, '2026-11-01');
        $this->assertSame('Pengisian Kuesioner', $before['phase']);
        $this->assertTrue($before['waiting']);

        $after = $this->phaseOn($period, '2026-12-16');
        $this->assertSame('Selesai / Terpublikasi', $after['phase']);
        $this->assertFalse($after['waiting']);
    }
}
