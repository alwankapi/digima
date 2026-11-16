<?php

namespace Database\Seeders;

use App\ContentStatus;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\Talent;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $planners = User::where('role', UserRole::ContentPlanner)
            ->where('is_active', true)->whereNull('archived_at')->orderBy('id')->get();

        if ($planners->isEmpty()) {
            $this->command?->warn('Tidak ada content planner aktif. Konten contoh tidak dibuat.');

            return;
        }

        $campuses = Campus::orderBy('id')->get();
        $pillars = ContentPillar::all()->keyBy('name');
        $types = ContentType::all()->keyBy('name');
        $platforms = Platform::whereIn('name', ['Instagram', 'TikTok'])->pluck('id');
        $talents = Talent::orderBy('id')->get()->groupBy('campus_id');
        $themes = [
            ['title' => 'Sehari Jadi Mahasiswa', 'pillar' => 'Lifestyle', 'type' => 'Reels', 'brief' => 'Video vertikal 30–45 detik: perjalanan ke kampus, suasana kelas, kegiatan organisasi, dan penutup ajakan berbagi pengalaman kuliah.'],
            ['title' => '5 Tips Mengatur Waktu Kuliah', 'pillar' => 'Education', 'type' => 'Carousel', 'brief' => 'Buat 6 slide: pembuka, susun prioritas, gunakan kalender, bagi waktu belajar, sisihkan waktu istirahat, dan ajakan menyimpan tips.'],
            ['title' => 'Kenali Fasilitas Kampus', 'pillar' => 'Promotion', 'type' => 'Story', 'brief' => 'Buat rangkaian story pengenalan fasilitas yang tersedia. Verifikasi informasi dengan pihak kampus sebelum produksi dan tutup dengan stiker tanya jawab.'],
            ['title' => 'Cerita Perjalanan Mahasiswa', 'pillar' => 'Inspiration', 'type' => 'Feed', 'brief' => 'Wawancarai mahasiswa tentang tantangan kuliah dan cara mengatasinya. Gunakan foto dengan izin narasumber, kutipan asli, dan caption motivasi tanpa klaim prestasi yang belum diverifikasi.'],
        ];

        if ($campuses->isEmpty() || $platforms->isEmpty()
            || collect($themes)->contains(fn (array $theme): bool => ! isset($pillars[$theme['pillar']], $types[$theme['type']]))) {
            throw new RuntimeException('Data master belum lengkap. Jalankan php artisan db:seed sebelum ContentSeeder.');
        }

        DB::transaction(function () use ($planners, $campuses, $pillars, $types, $platforms, $talents, $themes): void {
            foreach ($planners as $planner) {
                foreach ($campuses as $campus) {
                    foreach ($themes as $index => $theme) {
                        $content = Content::firstOrCreate(
                            ['content_code' => 'SEED-CP-'.$planner->id.'-'.$campus->id.'-'.($index + 1)],
                            [
                                'title' => $theme['title'].' - '.$campus->name,
                                'campus_id' => $campus->id,
                                'section' => $planner->affiliation === 'Rankpillar' ? null : 'DIGIMA',
                                'content_pillar_id' => $pillars[$theme['pillar']]->id,
                                'content_type_id' => $types[$theme['type']]->id,
                                'planner_id' => $planner->id,
                                'talent_id' => $talents->get($campus->id)?->first()?->id,
                                'draft_date' => today(),
                                'shooting_date' => today()->addDays($index + 2),
                                'production_deadline' => today()->addDays($index + 4)->setTime(17, 0),
                                'publication_date' => today()->addDays($index + 6)->setTime(10, 0),
                                'brief' => $theme['brief'],
                                'status' => ContentStatus::ToDo,
                                'is_priority' => $index === 2,
                            ],
                        );

                        if ($content->wasRecentlyCreated) {
                            $content->platforms()->sync($platforms);
                        }
                    }
                }
            }
        });
    }
}
