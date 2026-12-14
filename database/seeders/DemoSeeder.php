<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketWorkflow;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Data demo yang terasa seperti 30 hari pemakaian nyata.
 *
 * Seeder ini tidak menulis langsung ke tabel tiket. Ia "memutar jam" lalu
 * menjalankan TicketWorkflow yang sama dengan aplikasi, sehingga riwayat,
 * komentar, waktu SLA, dan notifikasi selalu konsisten.
 */
class DemoSeeder extends Seeder
{
    private TicketWorkflow $workflow;

    private Randomizer $random;

    private Carbon $now;

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, Category> */
    private array $categories = [];

    /**
     * Kendala yang sering muncul di kantor. "question" dan "answer" dipakai
     * saat teknisi perlu info tambahan dari pelapor.
     *
     * @var list<array<string, string>>
     */
    private const ISSUES = [
        [
            'category' => 'Printer', 'priority' => 'sedang', 'location' => 'Lantai 2, dekat pantry',
            'title' => 'Printer lantai 2 sering paper jam',
            'description' => "Sejak pagi printer di lantai 2 macet setiap mencetak lebih dari 3 halaman. Kertas tertarik miring lalu tersangkut di bagian dalam.\nSudah coba buka tutup dan ganti kertas baru, tapi masih sama.",
            'fix' => 'Roller pengambil kertas kotor dan aus. Sudah dibersihkan, kertas lembap di tray diganti. Tes cetak 20 halaman lancar.',
            'internal' => 'Roller sudah tipis, ajukan pembelian roller cadangan bulan depan.',
        ],
        [
            'category' => 'Jaringan', 'priority' => 'tinggi', 'location' => 'Ruang Rapat Lantai 3',
            'title' => 'Wi-Fi ruang rapat sering putus',
            'description' => 'Wi-Fi di ruang rapat lantai 3 putus-sambung setiap 5–10 menit. Mengganggu rapat online dengan klien, video sering freeze.',
            'question' => 'Putusnya terjadi di semua perangkat atau hanya laptop tertentu? Nama Wi-Fi yang dipakai apa?',
            'answer' => 'Semua perangkat, HP juga ikut putus. Nama Wi-Fi-nya KANTOR-STAFF.',
            'fix' => 'Access point di ruang rapat restart sendiri karena adaptor daya rusak. Adaptor sudah diganti, sinyal stabil selama 1 jam pemantauan.',
        ],
        [
            'category' => 'Akun & Akses', 'priority' => 'sedang',
            'title' => 'Lupa kata sandi email kantor',
            'description' => 'Saya lupa kata sandi email kantor setelah cuti dua minggu. Sudah coba beberapa kali dan sekarang tidak bisa masuk.',
            'fix' => 'Kata sandi sudah direset. Kata sandi sementara diberikan langsung saat datang ke meja IT, wajib diganti saat login pertama.',
        ],
        [
            'category' => 'Software', 'priority' => 'sedang',
            'title' => 'Excel tertutup sendiri saat membuka file laporan',
            'description' => 'Setiap membuka file laporan bulanan, Excel langsung tertutup tanpa pesan error. File lain masih bisa dibuka normal.',
            'question' => 'Boleh kirim contoh file yang membuat Excel tertutup? Ukuran filenya berapa?',
            'answer' => 'Sudah saya taruh di folder bersama Keuangan/Laporan. Ukurannya sekitar 18 MB.',
            'fix' => 'Add-in lama bentrok dengan versi Office terbaru. Add-in dinonaktifkan dan Office diperbarui. File laporan sudah bisa dibuka.',
        ],
        [
            'category' => 'Hardware', 'priority' => 'sedang',
            'title' => 'Laptop sangat lambat sejak update Windows',
            'description' => 'Sejak update Windows minggu lalu, laptop butuh hampir 10 menit untuk menyala dan aplikasi sering not responding.',
            'fix' => 'Disk 100% karena HDD sudah lambat. Data dipindahkan dan HDD diganti SSD. Waktu menyala sekarang di bawah 30 detik.',
            'internal' => 'Unit ini masih HDD 5400 rpm. Masih ada 6 laptop sejenis di inventaris, usulkan upgrade SSD bertahap.',
        ],
        [
            'category' => 'Jaringan', 'priority' => 'tinggi',
            'title' => 'Tidak bisa membuka folder bersama',
            'description' => 'Folder bersama divisi tidak bisa dibuka, muncul pesan "network path not found". Rekan satu ruangan bisa membuka.',
            'fix' => 'Kredensial lama tersimpan di Windows setelah ganti kata sandi. Kredensial diperbarui dan drive dipetakan ulang.',
        ],
        [
            'category' => 'Hardware', 'priority' => 'rendah',
            'title' => 'Monitor kedua tidak terdeteksi',
            'description' => 'Monitor kedua di meja saya tidak terdeteksi sejak pindah meja. Lampu monitor menyala tapi layar hitam.',
            'fix' => 'Kabel HDMI rusak di bagian konektor. Sudah diganti kabel baru, dua monitor terdeteksi.',
        ],
        [
            'category' => 'Akun & Akses', 'priority' => 'rendah',
            'title' => 'Minta akses aplikasi akuntansi untuk staf baru',
            'description' => 'Staf baru di tim kami mulai bekerja Senin depan dan butuh akses aplikasi akuntansi dengan hak akses staf.',
            'question' => 'Mohon lampirkan persetujuan atasan dan sebutkan modul yang dibutuhkan.',
            'answer' => 'Persetujuan dari kepala divisi sudah saya teruskan lewat email. Modul yang dibutuhkan: hutang dan kas.',
            'fix' => 'Akun dibuat dengan hak akses modul hutang dan kas sesuai persetujuan. Detail login diserahkan langsung ke staf yang bersangkutan.',
        ],
        [
            'category' => 'Printer', 'priority' => 'sedang', 'location' => 'Ruang fotokopi lantai 1',
            'title' => 'Hasil scan tidak masuk ke email',
            'description' => 'Fitur scan ke email di mesin fotokopi lantai 1 tidak berfungsi. Mesin bilang terkirim, tapi email tidak pernah masuk.',
            'fix' => 'Kata sandi akun pengirim di mesin fotokopi belum diperbarui setelah kebijakan ganti kata sandi. Pengaturan SMTP sudah diperbarui, tes scan berhasil.',
        ],
        [
            'category' => 'Jaringan', 'priority' => 'kritis',
            'title' => 'Internet seluruh kantor mati',
            'description' => 'Internet di semua lantai mati sejak beberapa menit lalu. Tidak bisa membuka email maupun aplikasi online.',
            'fix' => 'Link ISP utama putus dari sisi provider. Router sudah berpindah ke ISP cadangan dan koneksi pulih. Laporan gangguan ke provider sudah dibuka.',
            'internal' => 'Failover ke ISP cadangan baru jalan setelah 3 menit. Cek ulang interval pengecekan di router.',
        ],
        [
            'category' => 'Software', 'priority' => 'tinggi',
            'title' => 'Aplikasi absensi gagal sinkronisasi',
            'description' => 'Aplikasi absensi menampilkan "sync failed" sejak kemarin sore. Data absen hari ini belum masuk ke server.',
            'fix' => 'Layanan sinkronisasi di server berhenti karena disk log penuh. Log lama diarsipkan, layanan dijalankan ulang, data absen sudah masuk.',
        ],
        [
            'category' => 'Hardware', 'priority' => 'rendah',
            'title' => 'Beberapa tombol keyboard tidak berfungsi',
            'description' => 'Tombol E, R, dan spasi kadang tidak merespons. Harus ditekan dua kali.',
            'fix' => 'Keyboard diganti unit cadangan. Unit lama dicatat rusak di inventaris.',
        ],
        [
            'category' => 'Akun & Akses', 'priority' => 'tinggi',
            'title' => 'Akun terkunci setelah salah kata sandi',
            'description' => 'Akun saya terkunci dan tidak bisa login ke komputer maupun email. Saya tidak merasa salah memasukkan kata sandi.',
            'fix' => 'Akun dibuka kembali. Penyebabnya HP lama masih mencoba login email dengan kata sandi lama. Akun email di HP lama sudah dihapus.',
        ],
        [
            'category' => 'Jaringan', 'priority' => 'sedang',
            'title' => 'VPN tidak bisa terhubung dari rumah',
            'description' => 'Saat bekerja dari rumah, VPN kantor gagal terhubung. Kemarin masih normal.',
            'question' => 'Pesan error apa yang muncul? Mohon kirim screenshot-nya.',
            'answer' => 'Pesannya "certificate validation failure". Screenshot sudah saya lampirkan di email ke tim IT.',
            'fix' => 'Sertifikat VPN di laptop sudah kedaluwarsa. Sertifikat diperbarui dari jarak jauh, VPN sudah bisa terhubung.',
        ],
        [
            'category' => 'Software', 'priority' => 'rendah',
            'title' => 'Minta instal aplikasi pengolah PDF',
            'description' => 'Untuk keperluan menggabungkan dan menandatangani dokumen kontrak, saya butuh aplikasi pengolah PDF.',
            'fix' => 'Aplikasi PDF sudah diinstal menggunakan lisensi kantor.',
        ],
        [
            'category' => 'Printer', 'priority' => 'rendah',
            'title' => 'Tinta printer warna habis',
            'description' => 'Printer warna di ruang pemasaran mencetak bergaris dan muncul peringatan tinta cyan hampir habis.',
            'fix' => 'Cartridge cyan dan magenta sudah diganti, head cleaning dilakukan. Hasil cetak normal.',
        ],
        [
            'category' => 'Hardware', 'priority' => 'kritis', 'location' => 'Meja kasir showroom',
            'title' => 'PC kasir mati total',
            'description' => 'PC kasir di showroom mati total, tidak ada lampu sama sekali. Transaksi pelanggan tertunda.',
            'fix' => 'Power supply rusak dan sudah diganti. PC kembali normal, data transaksi aman.',
            'internal' => 'Pakai PSU cadangan terakhir di gudang IT. Perlu restock.',
        ],
        [
            'category' => 'Software', 'priority' => 'rendah',
            'title' => 'Email kantor tidak sinkron di HP',
            'description' => 'Email baru tidak muncul di HP, hanya di laptop. Sudah coba hapus dan pasang ulang aplikasi email.',
            'question' => 'HP-nya Android atau iPhone? Aplikasi email yang dipakai apa?',
            'answer' => 'Android, pakai aplikasi email bawaan HP.',
            'fix' => 'Pengaturan sinkronisasi di aplikasi email hanya 1 hari dan mode hemat baterai memblokir. Sudah diatur ulang, email masuk normal.',
        ],
        [
            'category' => 'Jaringan', 'priority' => 'sedang', 'location' => 'Lantai 1, meja 14',
            'title' => 'Kabel LAN di meja 14 tidak ada koneksi',
            'description' => 'Komputer di meja 14 tidak mendapat koneksi lewat kabel LAN. Ikon jaringan menunjukkan kabel tidak tersambung.',
            'fix' => 'Port di switch mati. Kabel dipindah ke port lain dan diberi label. Koneksi normal.',
        ],
        [
            'category' => 'Hardware', 'priority' => 'tinggi', 'location' => 'Ruang Rapat Lantai 3',
            'title' => 'Proyektor ruang rapat tidak menampilkan gambar',
            'description' => 'Proyektor menyala tapi layar menampilkan "no signal". Ada presentasi ke direksi jam 2 siang.',
            'fix' => 'Adaptor HDMI longgar dan input proyektor salah. Adaptor diganti dan input disetel ke HDMI 1.',
        ],
    ];

    public function run(TicketWorkflow $workflow): void
    {
        // Jalankan notifikasi langsung (tanpa antrean) dan jangan kirim email sungguhan,
        // supaya waktu notifikasi ikut jam simulasi.
        config([
            'queue.default' => 'sync',
            'mail.default' => 'array',
            'services.telegram.bot_token' => null,
        ]);

        $this->workflow = $workflow;
        $this->random = new Randomizer(new Mt19937(2026));
        $this->now = Carbon::now()->startOfMinute();

        try {
            $this->createUsers();
            $this->categories = Category::all()->keyBy('name')->all();

            $tickets = [...$this->pinnedScenarios(), ...$this->generatedScenarios(36)];
            usort($tickets, fn (array $a, array $b) => $a['created']->getTimestamp() <=> $b['created']->getTimestamp());

            foreach ($tickets as $scenario) {
                $this->play($scenario);
            }
        } finally {
            Carbon::setTestNow();
        }

        // Notifikasi lama dianggap sudah dibaca; sisakan yang 2 hari terakhir.
        DatabaseNotification::query()
            ->where('created_at', '<', $this->now->copy()->subDays(2))
            ->update(['read_at' => DB::raw('created_at')]);

        // Satu karyawan sudah resign: akunnya nonaktif, riwayat tiketnya tetap ada.
        $this->users['rudi']->update(['is_active' => false]);
    }

    private function createUsers(): void
    {
        $people = [
            'admin' => ['Rina Wulandari', 'admin@helpdesk.test', Role::Admin, 'IT'],
            'budi' => ['Budi Santoso', 'budi@helpdesk.test', Role::Teknisi, 'IT'],
            'andi' => ['Andi Pratama', 'andi@helpdesk.test', Role::Teknisi, 'IT'],
            'dewi' => ['Dewi Lestari', 'dewi@helpdesk.test', Role::Teknisi, 'IT'],
            'siti' => ['Siti Rahmawati', 'siti@helpdesk.test', Role::Karyawan, 'Keuangan'],
            'agus' => ['Agus Setiawan', 'agus@helpdesk.test', Role::Karyawan, 'Gudang'],
            'maya' => ['Maya Putri', 'maya@helpdesk.test', Role::Karyawan, 'Pemasaran'],
            'hendra' => ['Hendra Gunawan', 'hendra@helpdesk.test', Role::Karyawan, 'Penjualan'],
            'lina' => ['Lina Marlina', 'lina@helpdesk.test', Role::Karyawan, 'SDM'],
            'fajar' => ['Fajar Nugraha', 'fajar@helpdesk.test', Role::Karyawan, 'Operasional'],
            'rudi' => ['Rudi Hartono', 'rudi@helpdesk.test', Role::Karyawan, 'Gudang'],
        ];

        Carbon::setTestNow($this->now->copy()->subDays(60));

        foreach ($people as $key => [$name, $email, $role, $department]) {
            $this->users[$key] = User::create([
                'name' => $name,
                'email' => $email,
                'password' => 'password',
                'role' => $role,
                'department' => $department,
                'is_active' => true,
            ]);
        }
    }

    /**
     * Skenario tetap untuk akun demo, supaya setiap peran langsung melihat hal menarik.
     *
     * @return list<array<string, mixed>>
     */
    private function pinnedScenarios(): array
    {
        ['admin' => $admin, 'budi' => $budi, 'andi' => $andi, 'dewi' => $dewi] = $this->users;
        $u = $this->users;
        $issue = fn (string $title) => collect(self::ISSUES)->firstWhere('title', $title);

        return [
            // Siti: menunggu konfirmasinya (tiket sudah ditandai selesai).
            [
                'requester' => $u['siti'], 'issue' => $issue('Printer lantai 2 sering paper jam'),
                'created' => $this->ago(26 * 60),
                'steps' => [
                    [25, 'assign', [$budi]],
                    [50, 'status', [TicketStatus::Diproses, $budi]],
                    [70, 'comment', [$budi, 'Saya cek ke lokasi sekarang ya, Bu.']],
                    [24 * 60, 'status', [TicketStatus::Selesai, $budi, $issue('Printer lantai 2 sering paper jam')['fix']]],
                ],
            ],
            // Siti: teknisi menunggu jawabannya.
            [
                'requester' => $u['siti'], 'issue' => $issue('VPN tidak bisa terhubung dari rumah'),
                'created' => $this->ago(5 * 60),
                'steps' => [
                    [20, 'assign', [$budi]],
                    [3 * 60, 'status', [TicketStatus::Diproses, $budi]],
                    [4 * 60, 'status', [TicketStatus::MenungguPengguna, $budi, $issue('VPN tidak bisa terhubung dari rumah')['question']]],
                ],
            ],
            // Siti: tiket baru yang belum ditugaskan.
            [
                'requester' => $u['siti'],
                'issue' => [
                    'category' => 'Software', 'priority' => 'tinggi',
                    'title' => 'Aplikasi akuntansi error saat cetak laporan pajak',
                    'description' => "Saat mencetak laporan PPN bulan ini muncul pesan \"Report engine error 0x80\". Batas lapor pajak tinggal 2 hari.\nLaporan bulan lalu masih bisa dicetak.",
                ],
                'created' => $this->ago(40),
                'steps' => [],
            ],
            // Siti: pernah dibuka kembali karena belum beres, lalu selesai.
            [
                'requester' => $u['siti'], 'issue' => $issue('Excel tertutup sendiri saat membuka file laporan'),
                'created' => $this->ago(9 * 1440 + 120),
                'steps' => [
                    [30, 'assign', [$andi]],
                    [60, 'status', [TicketStatus::Diproses, $andi]],
                    [90, 'status', [TicketStatus::MenungguPengguna, $andi, $issue('Excel tertutup sendiri saat membuka file laporan')['question']]],
                    [150, 'comment', [$u['siti'], $issue('Excel tertutup sendiri saat membuka file laporan')['answer']]],
                    [300, 'status', [TicketStatus::Selesai, $andi, 'Office sudah diperbarui ke versi terbaru. Silakan dicoba lagi.']],
                    [420, 'status', [TicketStatus::Diproses, $u['siti'], 'Masih tertutup sendiri kalau membuka sheet rekap.']],
                    [460, 'comment', [$andi, 'Kemungkinan dari add-in lama. Saya remote ke laptop Ibu sekarang.']],
                    [600, 'status', [TicketStatus::Selesai, $andi, $issue('Excel tertutup sendiri saat membuka file laporan')['fix']]],
                    [700, 'status', [TicketStatus::Ditutup, $u['siti']]],
                ],
            ],
            // Agus: internet gudang mati, kritis dan melewati SLA.
            [
                'requester' => $u['agus'],
                'issue' => [
                    'category' => 'Jaringan', 'priority' => 'kritis', 'location' => 'Gudang utama',
                    'title' => 'Internet gudang mati, scanner barcode tidak bisa kirim data',
                    'description' => 'Semua perangkat di gudang tidak dapat internet sejak pagi. Scanner barcode tidak bisa mengirim data stok, pengiriman tertahan.',
                ],
                'created' => $this->ago(6 * 60),
                'steps' => [
                    [10, 'assign', [$budi]],
                    [20, 'status', [TicketStatus::Diproses, $budi, 'Sedang dicek. Sementara catat stok manual dulu ya, Pak.']],
                    [90, 'comment', [$budi, 'Switch di gudang mati total, kemungkinan kena lonjakan listrik. Unit pengganti harus diambil dari kantor pusat.', true]],
                    [150, 'comment', [$admin, 'Unit pengganti sedang dikirim kurir, estimasi tiba sore ini.', true]],
                ],
            ],
            // Maya: baru masuk, menunggu penugasan.
            [
                'requester' => $u['maya'], 'issue' => $issue('Proyektor ruang rapat tidak menampilkan gambar'),
                'created' => $this->ago(25),
                'steps' => [],
            ],
            // Hendra: sudah ditugaskan, belum dikerjakan.
            [
                'requester' => $u['hendra'], 'issue' => $issue('Laptop sangat lambat sejak update Windows'),
                'created' => $this->ago(3 * 60),
                'steps' => [
                    [35, 'assign', [$andi]],
                ],
            ],
            // Fajar: prioritas dinaikkan admin, sedang diproses.
            [
                'requester' => $u['fajar'], 'issue' => [...$issue('Akun terkunci setelah salah kata sandi'), 'priority' => 'sedang'],
                'created' => $this->ago(2 * 60),
                'steps' => [
                    [10, 'priority', [TicketPriority::Tinggi, $admin]],
                    [12, 'assign', [$dewi]],
                    [40, 'status', [TicketStatus::Diproses, $dewi]],
                ],
            ],
            // Lina: dipindah dari Andi ke Dewi, lalu menunggu jawaban.
            [
                'requester' => $u['lina'],
                'issue' => [
                    'category' => 'Akun & Akses', 'priority' => 'rendah',
                    'title' => 'Minta akses aplikasi HRIS untuk karyawan baru',
                    'description' => 'Karyawan baru bagian SDM mulai bekerja minggu depan. Mohon dibuatkan akses aplikasi HRIS dengan hak akses staf SDM.',
                ],
                'created' => $this->ago(1440 + 180),
                'steps' => [
                    [60, 'assign', [$andi]],
                    [180, 'assign', [$dewi]],
                    [200, 'comment', [$admin, 'Dipindah ke Dewi karena Andi sedang tugas di cabang.', true]],
                    [240, 'status', [TicketStatus::Diproses, $dewi]],
                    [260, 'status', [TicketStatus::MenungguPengguna, $dewi, 'Mohon kirim nama lengkap, email, dan tanggal mulai kerja karyawan baru tersebut.']],
                ],
            ],
            // Agus: tiket lama yang terlewat, belum ditugaskan dan sudah melewati SLA.
            [
                'requester' => $u['agus'], 'issue' => $issue('Monitor kedua tidak terdeteksi'),
                'created' => $this->ago(4 * 1440),
                'steps' => [],
            ],
        ];
    }

    /**
     * Tiket acak (tapi selalu sama setiap seeding) selama 30 hari terakhir.
     *
     * @return list<array<string, mixed>>
     */
    private function generatedScenarios(int $count): array
    {
        $requesters = ['siti', 'agus', 'maya', 'hendra', 'lina', 'fajar', 'rudi'];
        $technicians = ['budi', 'budi', 'andi', 'andi', 'dewi'];
        $scenarios = [];

        for ($i = 0; $i < $count; $i++) {
            $issue = self::ISSUES[$this->random->getInt(0, count(self::ISSUES) - 1)];
            $daysAgo = $this->random->getInt(0, 30);
            $requesterKey = $requesters[$this->random->getInt(0, count($requesters) - 1)];

            // Rudi hanya membuat tiket sebelum resign.
            if ($requesterKey === 'rudi' && $daysAgo < 20) {
                $requesterKey = 'hendra';
            }

            $created = $this->now->copy()->subDays($daysAgo)->setTime($this->random->getInt(8, 16), $this->random->getInt(0, 59));

            // Tiket "hari ini" tidak boleh berada di masa depan (misalnya seeding dijalankan pagi hari).
            if ($created->isAfter($this->ago(30))) {
                $created = $this->ago($this->random->getInt(30, 300));
            }
            $requester = $this->users[$requesterKey];
            $tech = $this->users[$technicians[$this->random->getInt(0, count($technicians) - 1)]];
            $priority = TicketPriority::from($issue['priority']);
            $sla = $priority->slaHours() * 60;

            $steps = [];
            $t = $priority === TicketPriority::Kritis ? $this->random->getInt(3, 15) : $this->random->getInt(10, 90);
            $steps[] = [$t, 'assign', [$tech]];
            $t += $this->random->getInt(5, 45);
            $steps[] = [$t, 'status', [TicketStatus::Diproses, $tech]];

            if (isset($issue['question']) && $this->random->getInt(1, 100) <= 60) {
                $t += $this->random->getInt(10, 60);
                $steps[] = [$t, 'status', [TicketStatus::MenungguPengguna, $tech, $issue['question']]];
                $t += $this->random->getInt(20, 300);
                $steps[] = [$t, 'comment', [$requester, $issue['answer']]];
            }

            // Sebagian kecil tiket beberapa hari terakhir masih tertahan.
            $stuck = $daysAgo <= 3 && $this->random->getInt(1, 100) <= 40;

            if (! $stuck) {
                $late = $this->random->getInt(1, 100) <= 15;
                $resolveAt = $late
                    ? $sla + $this->random->getInt(30, 600)
                    : $t + $this->random->getInt(20, max(30, (int) (($sla - $t) * 0.8)));
                $resolveAt = max($resolveAt, $t + $this->random->getInt(20, 90));

                if (isset($issue['internal']) && $this->random->getInt(1, 100) <= 70) {
                    $steps[] = [intdiv($t + $resolveAt, 2), 'comment', [$tech, $issue['internal'], true]];
                }

                $steps[] = [$resolveAt, 'status', [TicketStatus::Selesai, $tech, $issue['fix']]];

                $steps[] = $this->random->getInt(1, 100) <= 80
                    ? [$resolveAt + $this->random->getInt(20, 1440), 'status', [TicketStatus::Ditutup, $requester]]
                    : [$resolveAt + 3 * 1440, 'status', [TicketStatus::Ditutup, $this->users['admin'], 'Ditutup karena tidak ada tanggapan dari pelapor selama 3 hari.']];
            }

            $scenarios[] = ['requester' => $requester, 'issue' => $issue, 'created' => $created, 'steps' => $steps];
        }

        return $scenarios;
    }

    /**
     * @param  array{requester: User, issue: array<string, string>, created: Carbon, steps: list<array{0: int, 1: string, 2: array<int, mixed>}>}  $scenario
     */
    private function play(array $scenario): void
    {
        Carbon::setTestNow($scenario['created']);

        $issue = $scenario['issue'];
        $ticket = $this->workflow->create($scenario['requester'], [
            'title' => $issue['title'],
            'description' => $issue['description'],
            'category_id' => $this->categories[$issue['category']]->id,
            'priority' => $issue['priority'],
            'location' => $issue['location'] ?? null,
        ]);

        foreach ($scenario['steps'] as [$minutes, $action, $args]) {
            $at = $scenario['created']->copy()->addMinutes($minutes);

            if ($at->isAfter($this->now)) {
                break;
            }

            $this->flagBreachBefore($ticket, $at);
            Carbon::setTestNow($at);

            match ($action) {
                'assign' => $this->workflow->assign($ticket, $args[0], $this->users['admin']),
                'status' => $this->workflow->changeStatus($ticket, $args[0], $args[1], $args[2] ?? null),
                'comment' => $this->workflow->addComment($ticket, $args[0], $args[1], $args[2] ?? false),
                'priority' => $this->workflow->changePriority($ticket, $args[0], $args[1]),
            };
        }

        $this->flagBreachBefore($ticket, $this->now);
    }

    /**
     * Jadwal tickets:check-sla berjalan tiap 15 menit; tiru hasilnya untuk tiket
     * yang masih terbuka saat melewati batas waktu.
     */
    private function flagBreachBefore(Ticket $ticket, Carbon $until): void
    {
        if (! $ticket->status->isOpen() || $ticket->sla_breach_notified_at !== null) {
            return;
        }

        $checkAt = $ticket->due_at->copy()->addMinutes(15 - $ticket->due_at->minute % 15)->startOfMinute();

        if ($checkAt->isAfter($until)) {
            return;
        }

        Carbon::setTestNow($checkAt);
        $this->workflow->flagSlaBreach($ticket->loadMissing('assignee'));
    }

    private function ago(int $minutes): Carbon
    {
        return $this->now->copy()->subMinutes($minutes);
    }
}
