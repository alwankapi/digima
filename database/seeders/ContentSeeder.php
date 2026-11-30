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

        $extendedThemes = [
            ['title' => 'Tips Hemat Uang Jajan Mahasiswa', 'pillar' => 'Lifestyle', 'type' => 'Reels', 'brief' => 'Video tips mengatur keuangan mahasiswa dengan gaya santai.'],
            ['title' => 'Rutinitas Pagi Mahasiswa Produktif', 'pillar' => 'Lifestyle', 'type' => 'Story', 'brief' => 'Behind the scenes rutinitas pagi untuk produktivitas maksimal.'],
            ['title' => 'Cara Membuat Catatan Efektif', 'pillar' => 'Education', 'type' => 'Carousel', 'brief' => 'Teknik note-taking yang terbukti efektif untuk mahasiswa.'],
            ['title' => 'Rekomendasi Tempat Nongkrong Murah', 'pillar' => 'Lifestyle', 'type' => 'Feed', 'brief' => 'Spot favorit mahasiswa dengan budget ramah kantong.'],
            ['title' => 'Persiapan UTS yang Tepat', 'pillar' => 'Education', 'type' => 'Reels', 'brief' => 'Strategi belajar menghadapi ujian tengah semester.'],
            ['title' => 'Alumni Sukses Berbicara', 'pillar' => 'Inspiration', 'type' => 'Feed', 'brief' => 'Wawancara dengan alumni yang sudah berkarir di perusahaan ternama.'],
            ['title' => 'Fasilitas Lab Terbaru', 'pillar' => 'Promotion', 'type' => 'Carousel', 'brief' => 'Showcase laboratorium dan teknologi terkini yang tersedia.'],
            ['title' => 'Organisasi Mahasiswa Pilihan', 'pillar' => 'Lifestyle', 'type' => 'Story', 'brief' => 'Pengenalan berbagai UKM dan organisasi kemahasiswaan.'],
            ['title' => 'Cara Membuat CV Menarik', 'pillar' => 'Education', 'type' => 'Carousel', 'brief' => 'Panduan lengkap membuat CV yang eye-catching untuk fresh graduate.'],
            ['title' => 'Vlog Event Campus Fair', 'pillar' => 'Promotion', 'type' => 'Reels', 'brief' => 'Coverage acara campus fair dengan berbagai tenant menarik.'],
            ['title' => 'Trik Presentasi Tanpa Gugup', 'pillar' => 'Education', 'type' => 'Feed', 'brief' => 'Tips mengatasi nervous saat presentasi di depan kelas.'],
            ['title' => 'Spot Foto Instagramable Kampus', 'pillar' => 'Lifestyle', 'type' => 'Carousel', 'brief' => 'Lokasi aesthetic untuk foto di area kampus.'],
            ['title' => 'Momen Wisuda Memorable', 'pillar' => 'Inspiration', 'type' => 'Reels', 'brief' => 'Kompilasi momen haru dan bahagia wisuda mahasiswa.'],
            ['title' => 'Tutorial Daftar Beasiswa', 'pillar' => 'Education', 'type' => 'Story', 'brief' => 'Step by step mendaftar beasiswa untuk mahasiswa aktif.'],
            ['title' => 'Kolaborasi dengan Industri', 'pillar' => 'Promotion', 'type' => 'Feed', 'brief' => 'Highlight kerjasama kampus dengan perusahaan industri.'],
            ['title' => 'Life Hack Mahasiswa Kos', 'pillar' => 'Lifestyle', 'type' => 'Reels', 'brief' => 'Trik hidup praktis untuk mahasiswa yang tinggal di kosan.'],
            ['title' => 'Testimoni Mahasiswa Baru', 'pillar' => 'Inspiration', 'type' => 'Story', 'brief' => 'Pengalaman dan kesan mahasiswa baru selama semester pertama.'],
            ['title' => 'Perpustakaan Digital Guide', 'pillar' => 'Education', 'type' => 'Carousel', 'brief' => 'Cara mengakses dan memanfaatkan perpustakaan digital kampus.'],
            ['title' => 'Behind The Scenes Produksi Konten', 'pillar' => 'Lifestyle', 'type' => 'Reels', 'brief' => 'Proses pembuatan konten dari ide hingga publikasi.'],
            ['title' => 'Program Magang Tersedia', 'pillar' => 'Promotion', 'type' => 'Feed', 'brief' => 'Info program magang dan internship untuk mahasiswa.'],
            ['title' => 'Motivasi Hadapi Skripsi', 'pillar' => 'Inspiration', 'type' => 'Carousel', 'brief' => 'Support dan tips untuk mahasiswa tingkat akhir mengerjakan skripsi.'],
            ['title' => 'Tutorial Zoom Meeting Efektif', 'pillar' => 'Education', 'type' => 'Story', 'brief' => 'Panduan mengikuti kuliah online dengan produktif.'],
            ['title' => 'Campus Tour Virtual', 'pillar' => 'Promotion', 'type' => 'Reels', 'brief' => 'Keliling kampus secara virtual untuk calon mahasiswa.'],
            ['title' => 'Workout Ringan Anti Pegal', 'pillar' => 'Lifestyle', 'type' => 'Feed', 'brief' => 'Gerakan stretching untuk mahasiswa yang sering duduk lama.'],
        ];

        $seedCreatedAt = now()->subYear()->startOfMinute();

        DB::transaction(function () use ($planners, $campuses, $pillars, $types, $platforms, $talents, $themes, $extendedThemes, &$seedCreatedAt): void {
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
                            $seedCreatedAt = $seedCreatedAt->copy()->addMinute();
                            $content->timestamps = false;
                            $content->forceFill(['created_at' => $seedCreatedAt, 'updated_at' => $seedCreatedAt]);
                            $content->save();
                            $content->timestamps = true;
                            $content->platforms()->sync($platforms);
                        }
                    }
                }
            }

            $instagramPlatform = Platform::where('name', 'Instagram')->first();
            $statuses = [ContentStatus::Uploaded, ContentStatus::Done, ContentStatus::OnProgress, ContentStatus::ForReview];
            $editLink = 'https://drive.google.com/drive/folders/12vu_4DJymB0wxD2syF_qFoWiW0dY5AhX?usp=sharing';

            foreach ($planners as $planner) {
                foreach ($campuses as $campus) {
                    $campusTalents = $talents->get($campus->id);
                    $monthCounter = 0;

                    for ($month = 9; $month <= 11; $month++) {
                        $daysInMonth = match ($month) {
                            9 => 30,
                            10 => 31,
                            11 => 30,
                        };

                        $contentsPerMonth = rand(6, 8);
                        for ($i = 0; $i < $contentsPerMonth; $i++) {
                            $theme = $extendedThemes[array_rand($extendedThemes)];
                            $dayOffset = rand(1, $daysInMonth);
                            $baseDate = now()->setDate(2026, $month, 1)->addDays($dayOffset - 1);

                            $status = $statuses[array_rand($statuses)];
                            $needsProductionLink = in_array($status, [ContentStatus::Uploaded, ContentStatus::Done, ContentStatus::ForReview], true);

                            $content = Content::firstOrCreate(
                                ['content_code' => sprintf('SEED-2026%02d-%d-%d-%d', $month, $planner->id, $campus->id, $monthCounter++)],
                                [
                                    'title' => $theme['title'].' - '.$campus->name,
                                    'campus_id' => $campus->id,
                                    'section' => $planner->affiliation === 'Rankpillar' ? null : 'DIGIMA',
                                    'content_pillar_id' => $pillars[$theme['pillar']]->id,
                                    'content_type_id' => $types[$theme['type']]->id,
                                    'planner_id' => $planner->id,
                                    'talent_id' => $campusTalents?->random()?->id,
                                    'draft_date' => $baseDate->copy()->subDays(5),
                                    'shooting_date' => $baseDate->copy()->subDays(3),
                                    'production_deadline' => $baseDate->copy()->subDays(1)->setTime(17, 0),
                                    'publication_date' => $baseDate->copy()->setTime(rand(9, 15), 0),
                                    'brief' => $theme['brief'],
                                    'status' => $status,
                                    'production_result_url' => $needsProductionLink ? $editLink : null,
                                    'production_uploaded' => $needsProductionLink,
                                    'is_priority' => rand(1, 10) > 8,
                                ]
                            );

                            if ($content->wasRecentlyCreated) {
                                $seedCreatedAt = $seedCreatedAt->copy()->addMinute();
                                $content->timestamps = false;
                                $content->forceFill(['created_at' => $seedCreatedAt, 'updated_at' => $seedCreatedAt]);
                                $content->save();
                                $content->timestamps = true;
                                $content->platforms()->sync($platforms);

                                if ($status === ContentStatus::Uploaded && $instagramPlatform) {
                                    $content->linkUploads()->create([
                                        'platform_id' => $instagramPlatform->id,
                                        'link' => 'https://instagram.com/p/'.bin2hex(random_bytes(5)),
                                        'uploaded_by' => $planner->id,
                                    ]);
                                }
                            }
                        }
                    }
                }
            }
        });
    }
}
