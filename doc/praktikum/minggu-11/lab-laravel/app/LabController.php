<?php

namespace Lab;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LabUser extends Model
{
    protected $table = 'lab_users';
}

/**
 * Praktikum Minggu 11 – SQL Injection. LAB ONLY, tidak pernah dipasang di aplikasi Polibatam Verify.
 * Setiap respons menyertakan `sql` dan `bindings` yang benar-benar dikirim ke MySQL sebagai evidence.
 */
class LabController
{
    // LAB ONLY 
    public function vulnerableSearch(Request $request): JsonResponse
    {
        $email = $request->query('email');

        $sql = "SELECT id, name, email
                FROM lab_users
                WHERE email = '" . $email . "'";

        return $this->jawab(fn () => DB::select($sql));
    }

    // Langkah 4 - parameterized query
    public function safeSearch(Request $request): JsonResponse
    {
        $email = $request->query('email');

        return $this->jawab(fn () => DB::select(
            'SELECT id, name, email
             FROM lab_users
             WHERE email = ?',
            [$email]
        ));
    }

    // Langkah 5 - Query Builder
    public function builderSearch(Request $request): JsonResponse
    {
        $email = $request->query('email');

        return $this->jawab(fn () => DB::table('lab_users')
            ->select('id', 'name', 'email')
            ->where('email', $email)
            ->get());
    }

    // Langkah 6 - Eloquent
    public function eloquentSearch(Request $request): JsonResponse
    {
        $email = $request->query('email');

        return $this->jawab(fn () => LabUser::query()
            ->where('email', $email)
            ->get(['id', 'name', 'email']));
    }

    // Langkah 7 - raw expression yang tetap memakai binding
    public function whereRawSearch(Request $request): JsonResponse
    {
        $email = $request->query('email');

        return $this->jawab(fn () => DB::table('lab_users')
            ->whereRaw('email = ?', [$email])
            ->get(['id', 'name', 'email']));
    }

    /** Menjalankan kueri dan mencatat SQL + bindings yang dikirim ke DBMS. */
    private function jawab(callable $kueri): JsonResponse
    {
        $log = [];
        DB::listen(function ($q) use (&$log) {
            $log[] = ['sql' => preg_replace('/\s+/', ' ', trim($q->sql)), 'bindings' => $q->bindings];
        });

        try {
            $rows = collect($kueri())->values();
        } catch (\Illuminate\Database\QueryException $e) {
            // Galat dari DBMS dijadikan evidence, tidak disembunyikan (lab saja).
            return response()->json(['jumlah' => null, 'error' => $e->getPrevious()?->getMessage(), 'kueri' => $log], 500);
        }

        return response()->json(['jumlah' => $rows->count(), 'data' => $rows, 'kueri' => $log]);
    }
}
