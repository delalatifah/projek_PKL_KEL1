<?php

namespace App\Http\Controllers\Profile\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProfilSekolah;
use App\Models\Organisasi;
use App\Models\Fasilitas;
use App\Models\Ekstrakurikuler;
use App\Models\Berita;
use App\Models\Galeri;
use App\Models\Prestasi;
use Carbon\Carbon;

class DashboardController extends Controller
{
     public function index()
    {
        /*
        |--------------------------------------------------------------------------
        | 1. MODEL YANG DIHITUNG
        |--------------------------------------------------------------------------
        */

        $models = [
            ProfilSekolah::class,
            Organisasi::class,
            Fasilitas::class,
            Ekstrakurikuler::class,
            Berita::class,
            Galeri::class,
            Prestasi::class,
        ];


        /*
        |--------------------------------------------------------------------------
        | 2. TOTAL SELURUH DATA
        |--------------------------------------------------------------------------
        */

        $counts = [
            'profile' => ProfilSekolah::count(),
            'organization' => Organisasi::count(),
            'facility' => Fasilitas::count(),
            'extracurricular' => Ekstrakurikuler::count(),
            'news' => Berita::count(),
            'gallery' => Galeri::count(),
            'achievement' => Prestasi::count(),
        ];


        /*
        |--------------------------------------------------------------------------
        | 3. FUNGSI MENGHITUNG DATA BARU
        |--------------------------------------------------------------------------
        */

        $countData = function ($start, $end) use ($models) {

            $total = 0;

            foreach ($models as $model) {

                $total += $model::whereBetween('created_at', [
                    $start,
                    $end
                ])->count();

            }

            return $total;
        };


        /*
        |--------------------------------------------------------------------------
        | 4. FUNGSI MENGHITUNG PERSENTASE
        |--------------------------------------------------------------------------
        */

        $calculatePercentage = function ($current, $previous) {

            if ($previous == 0) {
                return null;
            }

            return round(
                (($current - $previous) / $previous) * 100,
                1
            );

        };


        /*
        |--------------------------------------------------------------------------
        | 5. STATISTIK MINGGUAN
        |--------------------------------------------------------------------------
        */

        $today = Carbon::now();

        // Awal minggu: Senin
        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);

        // Akhir minggu sampai waktu sekarang
        $weekEnd = $today->copy();

        // Periode minggu sebelumnya dengan rentang hari yang sama
        $previousWeekStart = $weekStart->copy()->subWeek();

        $previousWeekEnd = $weekEnd->copy()->subWeek();


        // Total data minggu ini
        $weeklyCurrentTotal = $countData(
            $weekStart,
            $weekEnd
        );


        // Total data minggu sebelumnya
        $weeklyPreviousTotal = $countData(
            $previousWeekStart,
            $previousWeekEnd
        );


        // Persentase mingguan
        $weeklyPercentage = $calculatePercentage(
            $weeklyCurrentTotal,
            $weeklyPreviousTotal
        );


        // Grafik harian minggu ini
        $weeklyLabels = [];
        $weeklyValues = [];

        $dayNames = [
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
            7 => 'Min',
        ];

        $currentDay = $weekStart->copy();

        while ($currentDay->lte($weekEnd)) {

            $dayStart = $currentDay->copy()->startOfDay();
            $dayEnd = $currentDay->copy()->endOfDay();

            // Hari ini dibatasi sampai waktu sekarang
            if ($dayEnd->gt($today)) {
                $dayEnd = $today->copy();
            }

            $weeklyLabels[] = $dayNames[$currentDay->dayOfWeekIso];

            $weeklyValues[] = $countData(
                $dayStart,
                $dayEnd
            );

            $currentDay->addDay();

        }


        /*
        |--------------------------------------------------------------------------
        | 6. STATISTIK BULANAN
        |--------------------------------------------------------------------------
        */

        // Awal bulan ini
        $monthStart = $today->copy()->startOfMonth();

        // Akhir periode bulan ini sampai waktu sekarang
        $monthEnd = $today->copy();


        // Awal bulan sebelumnya
        $previousMonthStart = $monthStart->copy()->subMonth();

        // Membandingkan jumlah hari yang sama
        $previousMonthEnd = $previousMonthStart->copy()
            ->addDays($today->day - 1)
            ->endOfDay();

        // Batasi jika bulan sebelumnya lebih pendek
        $previousMonthLastDay = $previousMonthStart->copy()
            ->endOfMonth();

        if ($previousMonthEnd->gt($previousMonthLastDay)) {
            $previousMonthEnd = $previousMonthLastDay;
        }


        // Total data bulan ini
        $monthlyCurrentTotal = $countData(
            $monthStart,
            $monthEnd
        );


        // Total data bulan sebelumnya
        $monthlyPreviousTotal = $countData(
            $previousMonthStart,
            $previousMonthEnd
        );


        // Persentase bulanan
        $monthlyPercentage = $calculatePercentage(
            $monthlyCurrentTotal,
            $monthlyPreviousTotal
        );


        // Grafik harian bulan ini
        $monthlyLabels = [];
        $monthlyValues = [];

        $currentDate = $monthStart->copy();

        while ($currentDate->lte($today)) {

            $dayStart = $currentDate->copy()->startOfDay();
            $dayEnd = $currentDate->copy()->endOfDay();

            // Hari ini dibatasi sampai waktu sekarang
            if ($dayEnd->gt($today)) {
                $dayEnd = $today->copy();
            }

            $monthlyLabels[] = $currentDate->format('d/m');

            $monthlyValues[] = $countData(
                $dayStart,
                $dayEnd
            );

            $currentDate->addDay();

        }


        /*
        |--------------------------------------------------------------------------
        | 7. ALAMAT SEKOLAH
        |--------------------------------------------------------------------------
        */

        $schoolAddress = 'SDN 8 Panjalu, Ciamis';


        /*
        |--------------------------------------------------------------------------
        | 8. KIRIM DATA KE DASHBOARD
        |--------------------------------------------------------------------------
        */

        return view('adminprofile.dashboard', compact(

            'counts',

            'weeklyLabels',
            'weeklyValues',
            'weeklyPercentage',
            'weeklyCurrentTotal',
            'weeklyPreviousTotal',

            'monthlyLabels',
            'monthlyValues',
            'monthlyPercentage',
            'monthlyCurrentTotal',
            'monthlyPreviousTotal',

            'schoolAddress'

        ));
    }
}