<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\SeedsPortal;
use Tests\TestCase;

class PagesSmokeTest extends TestCase
{
    use RefreshDatabase, SeedsPortal;

    public function test_login_page_renders_like_pusat(): void
    {
        $this->get('/')->assertOk()->assertSee('Silahkan, Masuk!', false);
    }

    public function test_every_external_page_renders(): void
    {
        $ids = $this->seedPortal();
        $this->actingAs(User::find(100));
        $bad = [];

        foreach ([
            '/penilai-eksternal',
            '/penilai-eksternal/monitor-kues',
            '/penilai-eksternal/monitor-visitasi',
            '/penilai-eksternal/monitor-wawancara',
            '/penilai-eksternal/penilaian',
            $this->visitUrl($ids['visit']),
            $this->interviewUrl($ids['interview']),
            '/penilai-eksternal/review-kues/'.\App\Helpers\SecureId::encrypt($ids['submission']),
            '/profil',
        ] as $url) {
            $res = $this->get($url);
            $msg = $res->exception ? substr($res->exception->getMessage(), 0, 300).' @ '.basename($res->exception->getFile()).':'.$res->exception->getLine() : '';
            $bad[] = in_array($res->getStatusCode(), [200], true) ? null : "{$url} -> {$res->getStatusCode()} {$msg}";
        }
        $this->assertSame([], array_values(array_filter($bad)));
    }

    public function test_unassigned_assessor_sees_review_saq_with_final_saq_summary(): void
    {
        $ids = $this->seedPortal();
        // SAQ Kab/Kota sudah final: nilai total & agregat per indikator datang dari pusat.
        DB::table('result')->where('id_result', 10)->update(['ques_score' => 85]);
        DB::table('saq_indicator_scores')->insert(['id_submission' => 20, 'id_indicators' => 1, 'earned' => 8.5]);

        // Penilai 101 tidak punya penugasan apa pun.
        $this->actingAs(User::find($ids['other']));
        NavigationService::clearAssignedStagesCache();

        $monitoring = collect(NavigationService::getSidebarItems('penilai_eksternal'))->firstWhere('label', 'Monitoring Kegiatan');
        $this->assertSame(['Review SAQ', 'Penilaian Akhir'], collect($monitoring['children'])->pluck('label')->all());

        $this->get('/penilai-eksternal/monitor-kues')->assertOk()->assertSee('Review SAQ');

        Livewire::test(\App\Livewire\Evaluasi\SaqReviewSection::class)
            ->assertViewHas('countLolos', 1)
            ->assertViewHas('countDraft', 0)
            ->assertViewHas('showDraft', false)
            ->assertViewHas('indicatorScoresPerKabkot', fn ($v) => (float) $v['3501'][1] === 85.0);
    }

    public function test_review_saq_page_renders_before_first_sync(): void
    {
        $this->actingAs($this->makeBareAssessor());

        $this->get('/penilai-eksternal/monitor-kues')->assertOk()->assertSee('Belum ada data periode');
    }

    private function makeBareAssessor(): User
    {
        $role = \Spatie\Permission\Models\Role::findOrCreate('penilai_eksternal', 'web');
        DB::table('users')->insert([
            'id_user' => 900, 'name' => 'Penilai Baru', 'nama_user' => 'penilai900', 'email' => 'penilai900@example.test',
            'password' => \Illuminate\Support\Facades\Hash::make('x'), 'is_eksternal' => 1,
        ]);
        DB::table('model_has_roles')->insert(['role_id' => $role->id, 'model_type' => User::class, 'model_id' => 900]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return User::find(900);
    }
}
