<?php

namespace App\Http\Controllers;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    public function reset(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'qa' && app()->environment(['local', 'testing', 'lab']), 403);
        $request->validate(['confirm' => ['accepted']]);

        Schema::disableForeignKeyConstraints();
        foreach (['audit_logs', 'refunds', 'payments', 'invoices', 'registrations', 'course_results', 'prerequisites', 'course_sections', 'courses', 'terms', 'students', 'users'] as $table) {
            DB::table($table)->delete();
        }
        Schema::enableForeignKeyConstraints();
        (new DatabaseSeeder)->run();

        Auth::logout();
        $request->session()->invalidate();
        return redirect()->route('login')->with('success', 'Dữ liệu lab đã được khôi phục về seed reference-base.');
    }
}
